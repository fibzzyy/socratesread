<?php

namespace Tests\Feature;

use App\Mail\ChangeEmailOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_update_profile_details(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => 'Nama Baru',
        ])->assertRedirect(route('settings.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => $user->email,
        ]);
    }

    public function test_student_profile_and_edit_profile_are_separate_and_include_student_details(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'nisn' => '0012345678',
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'entry_grade' => 11,
            'enrollment_year' => (int) now()->year,
            'bio' => 'Suka membaca dan berdiskusi.',
        ]);

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('student-profile-overview')
            ->assertSee('SMA Negeri 1 Jakarta')
            ->assertSee('0012345678')
            ->assertSee('Suka membaca dan berdiskusi.')
            ->assertSee(route('settings.profile'))
            ->assertDontSee('Edit Profil Siswa');

        $this->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('Edit Profil Siswa')
            ->assertSee('name="nisn"', false)
            ->assertSee('name="bio"', false)
            ->assertSee(route('profile'))
            ->assertDontSee('student-profile-overview');
    }

    public function test_student_can_update_nisn_and_bio_from_edit_profile(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => $user->name,
            'nisn' => '0098765432',
            'bio' => 'Senang belajar melalui bacaan.',
        ])->assertRedirect(route('settings.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nisn' => '0098765432',
            'bio' => 'Senang belajar melalui bacaan.',
        ]);
    }

    public function test_teacher_can_update_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'teacher']);

        $file = UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg');

        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $file,
        ])->assertRedirect(route('settings.profile'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }

    public function test_teacher_profile_and_edit_profile_are_separate_full_width_pages(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'subject_area' => 'Bahasa Indonesia',
        ]);

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee(route('settings.profile'))
            ->assertSee('SMA Negeri 1 Jakarta')
            ->assertDontSee('Perbarui Data Guru');

        $this->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('Edit Profil Guru')
            ->assertSee(route('profile'))
            ->assertSee('Perbarui Data Guru');
    }

    public function test_teacher_can_update_professional_profile_details(): void
    {
        $user = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'nip_nuptk' => '198001012005011001',
            'subject_area' => 'Bahasa Indonesia',
            'bio' => 'Mengajar dengan pendekatan diskusi dan membaca kritis.',
        ])->assertRedirect(route('settings.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'teacher_identifier_type' => 'nuptk',
            'nip_nuptk' => '198001012005011001',
            'subject_area' => 'Bahasa Indonesia',
            'bio' => 'Mengajar dengan pendekatan diskusi dan membaca kritis.',
        ]);
    }

    public function test_teacher_profile_displays_nuptk_as_the_only_identifier(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'teacher_identifier_type' => 'nip',
            'nip_nuptk' => '198001012005011001',
        ]);

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('NUPTK')
            ->assertDontSee('NIP');

        $this->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('for="nip_nuptk">NUPTK</label>', false)
            ->assertDontSee('Jenis Identitas Guru');

        $this->put(route('settings.profile.update'), [
            'name' => $user->name,
        ])->assertRedirect(route('settings.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'teacher_identifier_type' => 'nuptk',
        ]);
    }

    public function test_teacher_profile_shows_professional_details_and_activity_counts(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'subject_area' => 'Bahasa Indonesia',
        ]);

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('SMA Negeri 1 Jakarta')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('Informasi mengajar');
    }

    public function test_student_profile_shows_password_change_form(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi')
            ->assertSee(route('settings.password.update'));

        $this->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('Edit Profil Siswa')
            ->assertSee('Alamat Email')
            ->assertSee(route('settings.email.update'));
    }

    public function test_teacher_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'OldPassword123',
            'new_password' => 'NewPassword456',
            'new_password_confirmation' => 'NewPassword456',
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('NewPassword456', $user->fresh()->password));
    }

    public function test_teacher_can_update_email_after_confirming_current_password(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'teacher',
            'password' => 'OldPassword123',
            'email_verified_at' => now()->subDay(),
        ]);
        $originalEmail = $user->email;

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'guru.baru@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Kode OTP 6 digit telah dikirim ke guru.baru@example.test. Masukkan kode untuk menyelesaikan perubahan email.');

        $this->assertSame($originalEmail, $user->fresh()->email);

        $capturedOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use ($user, &$capturedOtp) {
            $capturedOtp = $mail->otp;

            $mail->assertHasSubject('Kode OTP Konfirmasi Perubahan Email — SocratesRead');
            $mail->assertSeeInHtml($user->name);
            $mail->assertSeeInHtml('guru.baru@example.test');
            $mail->assertSeeInHtml($mail->otp);
            $mail->assertSeeInHtml('15 menit');

            return $mail->hasTo('guru.baru@example.test')
                && $mail->user->is($user)
                && $mail->newEmail === 'guru.baru@example.test'
                && preg_match('/^\d{6}$/', $mail->otp) === 1;
        });

        $this->assertNotNull($capturedOtp);

        $this->actingAs($user)->get(route('settings.profile'))
            ->assertOk()
            ->assertSee('guru.baru@example.test')
            ->assertSee(route('settings.email.verify'))
            ->assertDontSee($capturedOtp);

        $this->actingAs($user)->post(route('settings.email.verify'), [
            'email_otp' => $capturedOtp,
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Alamat email berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'guru.baru@example.test',
        ]);
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => 'guru.baru@example.test',
            'password' => 'OldPassword123',
        ])->assertRedirect(route('teacher.dashboard'));
    }

    public function test_email_update_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'guru.baru@example.test',
            'email_current_password' => 'WrongPassword123',
        ])->assertSessionHasErrors('email_current_password');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_email_update_rejects_an_email_used_by_another_account(): void
    {
        $user = User::factory()->create(['role' => 'teacher', 'password' => 'OldPassword123']);
        User::factory()->create(['email' => 'used@example.test']);

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'used@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_student_can_update_email_after_confirming_current_password(): void
    {
        Mail::fake();

        $student = User::factory()->create([
            'role' => 'student',
            'password' => 'OldPassword123',
            'email_verified_at' => now()->subDay(),
        ]);
        $originalEmail = $student->email;

        $this->actingAs($student)->put(route('settings.email.update'), [
            'email' => 'student.new@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Kode OTP 6 digit telah dikirim ke student.new@example.test. Masukkan kode untuk menyelesaikan perubahan email.');

        $this->assertSame($originalEmail, $student->fresh()->email);

        $capturedOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use ($student, &$capturedOtp) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo('student.new@example.test')
                && $mail->user->is($student)
                && $mail->newEmail === 'student.new@example.test';
        });

        $this->assertNotNull($capturedOtp);

        $this->actingAs($student)->post(route('settings.email.verify'), [
            'email_otp' => $capturedOtp,
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Alamat email berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'email' => 'student.new@example.test',
        ]);
        $this->assertNotNull($student->fresh()->email_verified_at);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => 'student.new@example.test',
            'password' => 'OldPassword123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_student_email_update_rejects_an_incorrect_current_password(): void
    {
        $student = User::factory()->create(['role' => 'student', 'password' => 'OldPassword123']);

        $this->actingAs($student)->put(route('settings.email.update'), [
            'email' => 'student.new@example.test',
            'email_current_password' => 'WrongPassword123',
        ])->assertSessionHasErrors('email_current_password');

        $this->assertSame($student->email, $student->fresh()->email);
    }

    public function test_student_email_update_rejects_an_email_used_by_another_account(): void
    {
        $student = User::factory()->create(['role' => 'student', 'password' => 'OldPassword123']);
        User::factory()->create(['email' => 'used@example.test']);

        $this->actingAs($student)->put(route('settings.email.update'), [
            'email' => 'used@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertSame($student->email, $student->fresh()->email);
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['role' => 'student', 'password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'WrongPassword123',
            'new_password' => 'NewPassword456',
            'new_password_confirmation' => 'NewPassword456',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPassword123', $user->fresh()->password));
    }

    public function test_password_change_requires_matching_confirmation_and_minimum_length(): void
    {
        $user = User::factory()->create(['role' => 'student', 'password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'OldPassword123',
            'new_password' => 'short',
            'new_password_confirmation' => 'different',
        ])->assertSessionHasErrors(['new_password']);

        $this->assertTrue(Hash::check('OldPassword123', $user->fresh()->password));
    }

    public function test_profile_update_rejects_duplicate_email(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        User::factory()->create(['email' => 'used@example.test']);

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'used@example.test',
            'email_current_password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_email_otp_verification_rejects_wrong_otp_and_tracks_remaining_attempts(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'OldPassword123',
        ]);
        $originalEmail = $user->email;

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'student.otp@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'));

        $capturedOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return true;
        });

        $wrongOtp = $capturedOtp === '000000' ? '111111' : '000000';

        $this->actingAs($user)->post(route('settings.email.verify'), [
            'email_otp' => $wrongOtp,
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHasErrors([
                'email_otp' => 'Kode OTP salah. Sisa percobaan: 4.',
            ]);

        $this->assertSame($originalEmail, $user->fresh()->email);
        $this->assertTrue(Cache::has("email_change_otp:{$user->id}"));
    }

    public function test_five_wrong_otp_attempts_cancels_pending_email_change(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'teacher',
            'password' => 'OldPassword123',
        ]);
        $originalEmail = $user->email;

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'guru.locked@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'));

        $capturedOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otp;

            return true;
        });

        $wrongOtp = $capturedOtp === '000000' ? '111111' : '000000';

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->actingAs($user)->post(route('settings.email.verify'), [
                'email_otp' => $wrongOtp,
            ])->assertSessionHasErrors('email_otp');
        }

        $this->actingAs($user)->post(route('settings.email.verify'), [
            'email_otp' => $wrongOtp,
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHasErrors([
                'email_otp' => 'Terlalu banyak percobaan OTP yang salah (5 kali). Permintaan perubahan email dibatalkan.',
            ]);

        $this->assertFalse(Cache::has("email_change_otp:{$user->id}"));
        $this->assertSame($originalEmail, $user->fresh()->email);

        $this->actingAs($user)->post(route('settings.email.verify'), [
            'email_otp' => $capturedOtp,
        ])->assertSessionHasErrors('email_otp');
        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_resend_email_otp_sends_fresh_otp_and_completes_verification(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'OldPassword123',
        ]);

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'student.resend@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'));

        $firstOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use (&$firstOtp) {
            $firstOtp = $mail->otp;

            return true;
        });

        Mail::fake();

        $this->actingAs($user)->post(route('settings.email.resend'))
            ->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Kode OTP baru telah dikirimkan ke student.resend@example.test.');

        $secondOtp = null;
        Mail::assertSent(ChangeEmailOtpMail::class, function (ChangeEmailOtpMail $mail) use ($user, &$secondOtp) {
            $secondOtp = $mail->otp;

            return $mail->hasTo('student.resend@example.test')
                && $mail->user->is($user)
                && $mail->newEmail === 'student.resend@example.test';
        });

        $this->assertNotNull($secondOtp);

        $this->actingAs($user)->post(route('settings.email.verify'), [
            'email_otp' => $secondOtp,
        ])->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Alamat email berhasil diperbarui.');

        $this->assertSame('student.resend@example.test', $user->fresh()->email);
    }

    public function test_cancel_email_otp_clears_pending_change(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'OldPassword123',
        ]);
        $originalEmail = $user->email;

        $this->actingAs($user)->put(route('settings.email.update'), [
            'email' => 'student.cancel@example.test',
            'email_current_password' => 'OldPassword123',
        ])->assertRedirect(route('settings.profile'));

        $this->assertTrue(Cache::has("email_change_otp:{$user->id}"));

        $this->actingAs($user)->post(route('settings.email.cancel'))
            ->assertRedirect(route('settings.profile'))
            ->assertSessionHas('status', 'Permintaan perubahan alamat email dibatalkan.');

        $this->assertFalse(Cache::has("email_change_otp:{$user->id}"));
        $this->assertSame($originalEmail, $user->fresh()->email);

        $this->actingAs($user)->get(route('settings.profile'))
            ->assertOk()
            ->assertDontSee('student.cancel@example.test')
            ->assertDontSee(route('settings.email.verify'));
    }

    public function test_email_change_surfaces_error_when_mail_delivery_fails(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'password' => 'OldPassword123',
        ]);
        $originalEmail = $user->email;

        Mail::shouldReceive('to')
            ->once()
            ->with('guru.fail@example.test')
            ->andThrow(new \RuntimeException('SMTP connection failed'));

        $this->actingAs($user)->from(route('settings.profile'))
            ->put(route('settings.email.update'), [
                'email' => 'guru.fail@example.test',
                'email_current_password' => 'OldPassword123',
            ])->assertRedirect(route('settings.profile'))
            ->assertSessionHasErrors([
                'email' => 'Gagal mengirim kode OTP ke alamat email baru. Silakan coba beberapa saat lagi.',
            ]);

        $this->assertSame($originalEmail, $user->fresh()->email);
        $this->assertFalse(Cache::has("email_change_otp:{$user->id}"));
    }

    public function test_demo_accounts_cannot_change_email_or_password(): void
    {
        Mail::fake();

        $demoAccounts = [
            ['email' => 'guru.demo@socratesread.id', 'role' => 'teacher'],
            ['email' => 'siswa.demo@socratesread.id', 'role' => 'student'],
        ];

        foreach ($demoAccounts as $account) {
            $user = User::factory()->create([
                'email' => $account['email'],
                'role' => $account['role'],
                'password' => 'DemoPassword123',
            ]);

            $this->flushSession();
            $this->actingAs($user)->get(route('settings.profile'))
                ->assertOk()
                ->assertSee('Alamat Email')
                ->assertSee('Ubah Kata Sandi')
                ->assertSee('Mode Akun Demo');

            $this->actingAs($user)->put(route('settings.email.update'), [
                'email' => 'changed.' . $account['role'] . '@example.test',
                'email_current_password' => 'DemoPassword123',
            ])->assertRedirect(route('settings.profile'))
                ->assertSessionHasErrors([
                    'email' => 'Alamat email akun demo tidak dapat diubah.',
                ]);

            $this->actingAs($user)->post(route('settings.email.verify'), [
                'email_otp' => '123456',
            ])->assertRedirect(route('settings.profile'))
                ->assertSessionHasErrors([
                    'email_otp' => 'Alamat email akun demo tidak dapat diubah.',
                ]);

            $this->actingAs($user)->post(route('settings.email.resend'))
                ->assertRedirect(route('settings.profile'))
                ->assertSessionHasErrors([
                    'email_otp' => 'Alamat email akun demo tidak dapat diubah.',
                ]);

            $this->actingAs($user)->put(route('settings.password.update'), [
                'current_password' => 'DemoPassword123',
                'new_password' => 'NewPassword456',
                'new_password_confirmation' => 'NewPassword456',
            ])->assertRedirect(route('settings.profile'))
                ->assertSessionHasErrors([
                    'current_password' => 'Kata sandi akun demo tidak dapat diubah.',
                ]);

            $this->assertSame($account['email'], $user->fresh()->email);
            $this->assertTrue(Hash::check('DemoPassword123', $user->fresh()->password));
        }

        Mail::assertNothingSent();
    }
}
