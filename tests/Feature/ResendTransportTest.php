<?php

namespace Tests\Feature;

use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ResendTransportTest extends TestCase
{
    use RefreshDatabase;

    public function test_resend_transport_sends_expected_json_payload_and_bearer_header(): void
    {
        config([
            'mail.default' => 'resend',
            'mail.from.address' => 'noreply@socratesread.id',
            'mail.from.name' => 'SocratesRead',
            'services.resend.key' => 're_test_dummy_key_123',
            'services.resend.endpoint' => 'https://api.resend.com/emails',
            'services.resend.timeout' => 10,
        ]);
        Mail::purge('resend');

        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 'email_123'], 200),
        ]);

        $user = User::factory()->make([
            'name' => 'Aulia Siswa',
            'email' => 'aulia@example.test',
            'role' => 'student',
        ]);

        Mail::to($user->email)->send(new VerifyEmailOtpMail($user, '654321'));

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer re_test_dummy_key_123')
                && ($data['from'] ?? null) === 'SocratesRead <noreply@socratesread.id>'
                && ($data['to'] ?? null) === ['aulia@example.test']
                && str_contains((string) ($data['subject'] ?? ''), 'Kode Verifikasi')
                && str_contains((string) ($data['html'] ?? ''), '654321');
        });
    }

    public function test_resend_transport_throws_when_api_key_is_missing(): void
    {
        config([
            'mail.default' => 'resend',
            'services.resend.key' => '',
        ]);
        Mail::purge('resend');

        $user = User::factory()->make([
            'email' => 'aulia@example.test',
        ]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('RESEND_API_KEY');

        Mail::to($user->email)->send(new VerifyEmailOtpMail($user, '654321'));
    }

    public function test_resend_transport_throws_and_redacts_api_key_on_api_error(): void
    {
        $secretKey = 're_secret_should_not_leak';

        config([
            'mail.default' => 'resend',
            'mail.from.address' => 'noreply@socratesread.id',
            'mail.from.name' => 'SocratesRead',
            'services.resend.key' => $secretKey,
            'services.resend.endpoint' => 'https://api.resend.com/emails',
        ]);
        Mail::purge('resend');

        Http::fake([
            'https://api.resend.com/emails' => Http::response([
                'statusCode' => 401,
                'name' => 'validation_error',
                'message' => 'API key invalid: ' . $secretKey,
            ], 401),
        ]);

        $user = User::factory()->make([
            'email' => 'aulia@example.test',
        ]);

        try {
            Mail::to($user->email)->send(new VerifyEmailOtpMail($user, '654321'));
            $this->fail('Expected TransportException to be thrown.');
        } catch (TransportException $e) {
            $this->assertStringContainsString('HTTP 401', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
            $this->assertStringContainsString('[REDACTED]', $e->getMessage());
        }
    }
}
