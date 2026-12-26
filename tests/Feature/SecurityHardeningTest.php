<?php

namespace Tests\Feature;

use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $password): void
    {
        $this->post('/register', [
            'role' => 'student',
            'name' => 'Siswa',
            'email' => 'korban@example.test',
            'school_origin' => 'SMA 1',
            'nisn' => '1',
            'entry_grade' => 10,
            'password' => $password,
            'password_confirmation' => $password,
            'terms' => '1',
            'guardian_consent' => '1',
        ])->assertRedirect(route('verification.otp'));
    }

    private function lastOtp(): string
    {
        return Mail::sent(VerifyEmailOtpMail::class)->last()->otp;
    }

    /** Mengembalikan isi sesi lalu mengosongkannya, seolah browser berganti. */
    private function switchBrowser(): array
    {
        $data = session()->only(['pending_user_id', 'pending_user_fingerprint']);
        $this->flushSession();
        Auth::forgetGuards();

        return $data;
    }

    public function test_stale_pending_session_cannot_log_in_as_verified_user(): void
    {
        Mail::fake();
        $this->register('sandi-penyerang');
        $attacker = $this->switchBrowser();

        $this->register('sandi-korban');
        $this->get('/verify-otp')->assertOk();
        $this->post('/verify-otp', ['otp' => $this->lastOtp()])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->switchBrowser();

        $this->withSession($attacker)->get('/verify-otp')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->withSession($attacker)->post('/verify-otp/resend')->assertRedirect(route('login'));
        $this->assertNull(User::first()->otp_code);
    }

    public function test_otp_cannot_verify_account_whose_password_was_replaced_by_another_registration(): void
    {
        Mail::fake();
        $this->register('sandi-korban');
        $victim = $this->switchBrowser();
        $this->register('sandi-penyerang');
        $this->switchBrowser();

        $this->withSession($victim)->post('/verify-otp', ['otp' => $this->lastOtp()])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull(User::first()->email_verified_at);
    }

    public function test_avatar_must_be_a_real_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'student']);
        $html = 'data:image/png;base64,'.base64_encode('<!DOCTYPE html><script>alert(1)</script>');

        $this->actingAs($user)
            ->put(route('settings.profile.update'), ['name' => 'Siswa', 'avatar_base64' => $html])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar_path);

        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $this->put(route('settings.profile.update'), ['name' => 'Siswa', 'avatar_base64' => 'data:image/jpeg;base64,'.$png])
            ->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.png', $user->fresh()->avatar_path);
    }

    public function test_stored_html_is_never_served_as_html(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/lama.png', '<!DOCTYPE html><script>alert(1)</script>');
        Storage::disk('public')->put('covers/lama.html', '<!DOCTYPE html>');
        $user = User::factory()->create(['role' => 'student', 'avatar_path' => 'avatars/lama.png', 'cover_path' => 'covers/lama.html']);

        $this->get($user->avatarUrl())->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('avatar', $user))->assertForbidden();
        $this->get($user->avatarUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($user->coverUrl())->assertNotFound();
    }
}
