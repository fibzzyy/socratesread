<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DemoInstantLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_is_hidden_and_forbidden_when_disabled(): void
    {
        config(['auth.demo_instant_login' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('login.demo'), false)
            ->assertDontSee('Siswa Demo')
            ->assertDontSee('Guru Demo');

        $this->post(route('login.demo'), ['role' => 'student'])
            ->assertForbidden();

        $this->post(route('login.demo'), ['role' => 'teacher'])
            ->assertForbidden();

        $this->assertGuest();
    }

    public function test_login_page_shows_demo_login_buttons_when_enabled(): void
    {
        config(['auth.demo_instant_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('login.demo'), false)
            ->assertSee('atau masuk instan (mode demo)')
            ->assertSee('Siswa Demo')
            ->assertSee('Aulia Pratama')
            ->assertSee('Guru Demo')
            ->assertSee('Budi Raharjo, M.Pd.');
    }

    public function test_demo_login_auto_creates_and_authenticates_student(): void
    {
        config(['auth.demo_instant_login' => true]);

        $response = $this->post(route('login.demo'), ['role' => 'student']);

        $response->assertRedirect(route('dashboard'));

        $student = User::where('email', 'siswa.demo@socratesread.id')->first();

        $this->assertNotNull($student);
        $this->assertNotNull($student->email_verified_at);
        $this->assertSame('student', $student->role);
        $this->assertSame('Aulia Pratama', $student->name);
        $this->assertSame('0081234567', $student->nisn);
        $this->assertSame(10, $student->entry_grade);
        $this->assertTrue($student->isDemoAccount());
        $this->assertAuthenticatedAs($student);
    }

    public function test_demo_login_auto_creates_and_authenticates_teacher(): void
    {
        config(['auth.demo_instant_login' => true]);

        $response = $this->post(route('login.demo'), ['role' => 'teacher']);

        $response->assertRedirect(route('teacher.dashboard'));

        $teacher = User::where('email', 'guru.demo@socratesread.id')->first();

        $this->assertNotNull($teacher);
        $this->assertNotNull($teacher->email_verified_at);
        $this->assertSame('teacher', $teacher->role);
        $this->assertSame('Budi Raharjo, M.Pd.', $teacher->name);
        $this->assertSame('198503152010011002', $teacher->nip_nuptk);
        $this->assertSame('nuptk', $teacher->teacher_identifier_type);
        $this->assertTrue($teacher->isDemoAccount());
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_demo_login_reuses_existing_account_without_overwriting_profile_and_verifies_if_needed(): void
    {
        config(['auth.demo_instant_login' => true]);

        $existing = User::factory()->create([
            'email' => 'siswa.demo@socratesread.id',
            'name' => 'Siswa Custom',
            'school_origin' => 'SMA Negeri 99 Bandung',
            'role' => 'student',
            'email_verified_at' => null,
        ]);

        $this->post(route('login.demo'), ['role' => 'student'])
            ->assertRedirect(route('dashboard'));

        $fresh = $existing->fresh();
        $this->assertSame('Siswa Custom', $fresh->name);
        $this->assertSame('SMA Negeri 99 Bandung', $fresh->school_origin);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertSame(1, User::where('email', 'siswa.demo@socratesread.id')->count());
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_demo_login_rejects_invalid_role(): void
    {
        config(['auth.demo_instant_login' => true]);

        $this->from(route('login'))
            ->post(route('login.demo'), ['role' => 'admin'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_unverified_login_returns_error_and_clears_otp_when_mail_throws(): void
    {
        $user = User::factory()->create([
            'email' => 'unverified.mailfail@example.test',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'email_verified_at' => null,
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        Cache::put("otp:attempts:email_verify:{$user->id}", 3, now()->addMinutes(15));

        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andThrow(new \RuntimeException('SMTP connection failed'));

        $response = $this->from(route('login'))->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $fresh = $user->fresh();
        $this->assertNull($fresh->otp_code);
        $this->assertNull($fresh->otp_expires_at);
        $this->assertNull(Cache::get("otp:attempts:email_verify:{$user->id}"));
        $this->assertNull(session('pending_user_id'));
        $this->assertGuest();
    }

    public function test_user_demo_email_check_is_case_insensitive(): void
    {
        $this->assertTrue(User::isDemoEmail('GURU.DEMO@SOCRATESREAD.ID'));
        $this->assertTrue(User::isDemoEmail('siswa.demo@socratesread.id'));
        $this->assertFalse(User::isDemoEmail('regular@socratesread.id'));
        $this->assertFalse(User::isDemoEmail(null));
    }

    public function test_login_page_sends_no_store_cache_headers(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
    }

    public function test_demo_login_rate_limit_redirects_gracefully_to_login(): void
    {
        config(['auth.demo_instant_login' => true]);

        $key = md5('demo-login'.'demo-login:127.0.0.1');
        RateLimiter::clear($key);
        for ($i = 0; $i < 60; $i++) {
            RateLimiter::hit($key, 60);
        }

        $response = $this->post(route('login.demo'), ['role' => 'student']);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        RateLimiter::clear($key);
    }

    public function test_csrf_token_mismatch_on_demo_login_recovers_gracefully(): void
    {
        config(['auth.demo_instant_login' => true]);

        $this->get(route('login'))->assertOk();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'local';

        try {
            $response = $this->post(route('login.demo'), [
                '_token' => 'invalid-stale-csrf-token',
                'role' => 'student',
            ]);
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $response->assertRedirect(route('login'))
            ->assertSessionHas('notice');
    }
}
