<?php

namespace Tests\Feature;

use App\Mail\Transport\BrevoTransport;
use App\Models\User;
use App\Services\OtpAttemptLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class BrevoAndOtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_brevo_transport_sends_expected_json_payload_and_api_key_header(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<msg-123@brevo.test>'], 201),
        ]);

        config([
            'services.brevo.api_key' => 'xkeysib-secret-test-key',
            'services.brevo.endpoint' => 'https://api.brevo.com/v3/smtp/email',
            'services.brevo.timeout' => 10,
            'mail.from.address' => 'noreply@socratesread.id',
            'mail.from.name' => 'SocratesRead',
        ]);

        $transport = new BrevoTransport('xkeysib-secret-test-key');
        $this->assertSame('brevo', (string) $transport);

        $email = (new Email())
            ->from(new Address('noreply@socratesread.id', 'SocratesRead'))
            ->to(new Address('siswa@example.test', 'Siswa Uji'))
            ->cc(new Address('cc@example.test'))
            ->bcc(new Address('bcc@example.test', 'Arsip'))
            ->replyTo(new Address('support@socratesread.id', 'Tim Support'))
            ->subject('Kode Verifikasi OTP')
            ->html('<p>Kode OTP: <strong>123456</strong></p>')
            ->text('Kode OTP: 123456');

        $transport->send($email);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $data = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-secret-test-key')
                && $request->hasHeader('accept', 'application/json')
                && ($data['sender'] ?? null) === ['email' => 'noreply@socratesread.id', 'name' => 'SocratesRead']
                && ($data['to'] ?? null) === [['email' => 'siswa@example.test', 'name' => 'Siswa Uji']]
                && ($data['cc'] ?? null) === [['email' => 'cc@example.test']]
                && ($data['bcc'] ?? null) === [['email' => 'bcc@example.test', 'name' => 'Arsip']]
                && ($data['replyTo'] ?? null) === ['email' => 'support@socratesread.id', 'name' => 'Tim Support']
                && ($data['subject'] ?? null) === 'Kode Verifikasi OTP'
                && ($data['htmlContent'] ?? null) === '<p>Kode OTP: <strong>123456</strong></p>'
                && ($data['textContent'] ?? null) === 'Kode OTP: 123456';
        });
    }

    public function test_brevo_mailer_is_registered_in_mail_manager(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<msg-456@brevo.test>'], 201),
        ]);

        config([
            'services.brevo.api_key' => 'xkeysib-registered-key',
            'services.brevo.endpoint' => 'https://api.brevo.com/v3/smtp/email',
            'services.brevo.timeout' => 10,
            'mail.from.address' => 'noreply@socratesread.id',
            'mail.from.name' => 'SocratesRead',
        ]);

        Mail::mailer('brevo')->raw('Isi pesan uji', function ($message): void {
            $message->to('penerima@example.test')->subject('Uji Mailer Brevo');
        });

        Http::assertSent(fn (HttpClientRequest $request): bool => $request->hasHeader('api-key', 'xkeysib-registered-key'));
    }

    public function test_brevo_transport_throws_on_missing_api_key(): void
    {
        Http::fake();

        $transport = new BrevoTransport('   ');
        $email = (new Email())
            ->from('noreply@socratesread.id')
            ->to('siswa@example.test')
            ->subject('Test')
            ->text('Body');

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('BREVO_API_KEY belum dikonfigurasi.');

        $transport->send($email);
    }

    public function test_brevo_transport_throws_without_leaking_api_key_on_401_and_500_errors(): void
    {
        $secretKey = 'xkeysib-never-leak-this-secret';

        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::sequence()
                ->push(['code' => 'unauthorized', 'message' => 'Key not found'], 401)
                ->push(['code' => 'internal_error', 'message' => 'Upstream failure'], 500),
        ]);

        $transport = new BrevoTransport($secretKey);

        $email = (new Email())
            ->from('noreply@socratesread.id')
            ->to('siswa@example.test')
            ->subject('Test')
            ->text('Body');

        try {
            $transport->send($email);
            $this->fail('Expected TransportException for 401 response.');
        } catch (TransportException $e) {
            $this->assertStringContainsString('401', $e->getMessage());
            $this->assertStringContainsString('unauthorized', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
        }

        try {
            $transport->send($email);
            $this->fail('Expected TransportException for 500 response.');
        } catch (TransportException $e) {
            $this->assertStringContainsString('500', $e->getMessage());
            $this->assertStringContainsString('Upstream failure', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
        }
    }

    public function test_registration_returns_validation_error_and_does_not_redirect_to_otp_when_mail_throws(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('gagal-daftar@example.test')
            ->andReturnSelf();
        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('SMTP connection refused'));

        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'Siswa Gagal',
            'email' => 'gagal-daftar@example.test',
            'role' => 'student',
            'school_origin' => 'SMA Nusantara',
            'nisn' => '1234567890',
            'entry_grade' => 10,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $response->assertSessionMissing('pending_user_id');

        $user = User::where('email', 'gagal-daftar@example.test')->firstOrFail();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
    }

    public function test_password_reset_returns_validation_error_and_does_not_redirect_to_otp_when_mail_throws(): void
    {
        $user = User::factory()->create([
            'email' => 'reset-gagal@example.test',
            'role' => 'student',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with('reset-gagal@example.test')
            ->andReturnSelf();
        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Brevo API timeout'));

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'reset-gagal@example.test',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHasErrors('email');
        $response->assertSessionMissing('password_reset_user_id');

        $user->refresh();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
    }

    public function test_five_consecutive_wrong_otp_attempts_invalidate_otp_on_email_verification(): void
    {
        $user = User::factory()->create([
            'email' => 'bruteforce-verify@example.test',
            'role' => 'student',
            'email_verified_at' => null,
            'otp_code' => '123456',
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $response = $this->withSession(['pending_user_id' => $user->id])
                ->post(route('verification.otp.submit'), ['otp' => '000000']);

            $response->assertSessionHasErrors('otp');
            $this->assertNotNull($user->fresh()->otp_code);
            $this->assertSame($attempt, app(OtpAttemptLimiter::class)->attempts("email_verify:{$user->id}"));
        }

        $fifthResponse = $this->withSession(['pending_user_id' => $user->id])
            ->post(route('verification.otp.submit'), ['otp' => '000000']);

        $fifthResponse->assertSessionHasErrors('otp');
        $user->refresh();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(0, app(OtpAttemptLimiter::class)->attempts("email_verify:{$user->id}"));

        // Previously valid OTP can no longer be used once invalidated.
        $this->withSession(['pending_user_id' => $user->id])
            ->post(route('verification.otp.submit'), ['otp' => '123456'])
            ->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_five_consecutive_wrong_otp_attempts_invalidate_otp_on_password_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'bruteforce-reset@example.test',
            'role' => 'student',
            'otp_code' => '654321',
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $response = $this->withSession(['password_reset_user_id' => $user->id])
                ->post(route('password.otp.verify'), ['otp' => '000000']);

            $response->assertSessionHasErrors('otp');
            $this->assertNotNull($user->fresh()->otp_code);
            $this->assertSame($attempt, app(OtpAttemptLimiter::class)->attempts("password_reset:{$user->id}"));
        }

        $fifthResponse = $this->withSession(['password_reset_user_id' => $user->id])
            ->post(route('password.otp.verify'), ['otp' => '000000']);

        $fifthResponse->assertSessionHasErrors('otp');
        $user->refresh();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
        $this->assertSame(0, app(OtpAttemptLimiter::class)->attempts("password_reset:{$user->id}"));

        // Previously valid OTP can no longer be used once invalidated.
        $this->withSession(['password_reset_user_id' => $user->id])
            ->post(route('password.otp.verify'), ['otp' => '654321'])
            ->assertSessionHasErrors('otp')
            ->assertSessionMissing('password_reset_otp_verified');
    }

    public function test_demo_accounts_are_blocked_on_forgot_password(): void
    {
        Mail::fake();

        foreach (['guru.demo@socratesread.id', 'siswa.demo@socratesread.id'] as $demoEmail) {
            $user = User::factory()->create([
                'email' => $demoEmail,
                'role' => str_starts_with($demoEmail, 'guru') ? 'teacher' : 'student',
                'otp_code' => null,
            ]);

            $response = $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $demoEmail]);

            $response->assertRedirect(route('password.request'));
            $response->assertSessionHasErrors('email');
            $response->assertSessionMissing('password_reset_user_id');
            $this->assertNull($user->fresh()->otp_code);
        }

        Mail::assertNothingSent();
    }

    public function test_resend_otp_clears_otp_and_returns_error_when_mail_throws(): void
    {
        $user = User::factory()->create([
            'email' => 'resend-gagal@example.test',
            'role' => 'student',
            'email_verified_at' => null,
            'otp_code' => '111111',
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        app(OtpAttemptLimiter::class)->recordFailure("email_verify:{$user->id}");

        Mail::shouldReceive('to')
            ->once()
            ->with('resend-gagal@example.test')
            ->andReturnSelf();
        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Brevo API unavailable'));

        $this->from(route('verification.otp'))
            ->withSession(['pending_user_id' => $user->id])
            ->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp'))
            ->assertSessionHasErrors('otp');

        $user->refresh();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
        $this->assertSame(0, app(OtpAttemptLimiter::class)->attempts("email_verify:{$user->id}"));
    }

    public function test_password_reset_resend_otp_clears_otp_and_returns_error_when_mail_throws(): void
    {
        $user = User::factory()->create([
            'email' => 'reset-resend-gagal@example.test',
            'role' => 'student',
            'otp_code' => '222222',
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        app(OtpAttemptLimiter::class)->recordFailure("password_reset:{$user->id}");

        Mail::shouldReceive('to')
            ->once()
            ->with('reset-resend-gagal@example.test')
            ->andReturnSelf();
        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Brevo API unavailable'));

        $this->withSession(['password_reset_user_id' => $user->id])
            ->post(route('password.resend'))
            ->assertRedirect(route('password.otp'))
            ->assertSessionHasErrors('otp');

        $user->refresh();
        $this->assertNull($user->otp_code);
        $this->assertNull($user->otp_expires_at);
        $this->assertSame(0, app(OtpAttemptLimiter::class)->attempts("password_reset:{$user->id}"));
    }
}
