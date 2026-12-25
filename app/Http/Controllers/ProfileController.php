<?php

namespace App\Http\Controllers;

use App\Mail\ChangeEmailOtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const EMAIL_CHANGE_MAX_ATTEMPTS = 5;
    private const EMAIL_CHANGE_TTL_MINUTES = 15;

    public function edit(Request $request): View
    {
        $user = $request->user();
        $isTeacher = $user->role === 'teacher';
        $view = $isTeacher
            ? 'teacher.settings.profile'
            : 'settings.profile';

        $pending = Cache::get($this->emailChangeCacheKey($user));
        $pendingEmailChange = is_array($pending)
            && isset($pending['email'], $pending['expires_at'])
            && $pending['expires_at'] >= now()->timestamp
                ? ['email' => $pending['email'], 'expires_at' => $pending['expires_at']]
                : null;

        return view($view, [
            'user' => $user,
            'isDemoAccount' => $this->isDemoAccount($user),
            'pendingEmailChange' => $pendingEmailChange,
        ]);
    }

    public function show(Request $request): View
    {
        $user = $request->user();

        if ($user->role !== 'teacher') {
            return view('student.profile', ['user' => $user]);
        }

        return view('teacher.profile', [
            'user' => $user,
            'teacherStats' => $this->teacherStats($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'avatar_base64' => ['nullable', 'string', 'max:14000000'], // ±10 MB setelah didekode
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];

        if ($user->role === 'teacher') {
            $rules += [
                'school_origin' => ['nullable', 'string', 'max:160'],
                'nip_nuptk' => ['nullable', 'string', 'max:50'],
                'subject_area' => ['nullable', 'string', 'max:120'],
                'bio' => ['nullable', 'string', 'max:1000'],
            ];
        } else {
            $rules += [
                'nisn' => ['nullable', 'string', 'max:50'],
                'bio' => ['nullable', 'string', 'max:1000'],
            ];
        }

        $validated = $request->validate($rules);

        if (! empty($validated['avatar_base64'])) {
            $decoded = base64_decode(Str::after($validated['avatar_base64'], ','), true);
            // Tipe ditentukan dari isi berkas, bukan dari klaim data URI.
            $imageType = $decoded ? (@getimagesizefromstring($decoded)[2] ?? null) : null;
            $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$imageType ?? 0] ?? null;
            if ($ext === null) {
                throw ValidationException::withMessages(['avatar' => 'Foto profil harus berupa gambar JPG, PNG, atau WebP.']);
            }

            $filename = 'avatars/'.Str::random(40).'.'.$ext;
            Storage::disk('public')->put($filename, $decoded);

            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $validated['avatar_path'] = $filename;
        } elseif ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'public');
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $validated['avatar_path'] = $newAvatarPath;
        }

        if ($request->hasFile('cover')) {
            $newCoverPath = $request->file('cover')->store('covers', 'public');
            if ($user->cover_path && Storage::disk('public')->exists($user->cover_path)) {
                Storage::disk('public')->delete($user->cover_path);
            }
            $validated['cover_path'] = $newCoverPath;
        }

        unset($validated['avatar'], $validated['avatar_base64'], $validated['cover']);
        if ($user->role === 'teacher') {
            $validated['teacher_identifier_type'] = 'nuptk';
        }
        $user->update($validated);

        return redirect()->route('settings.profile')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->isDemoAccount($user)) {
            return redirect()->route('settings.profile')
                ->withErrors(['email' => 'Alamat email akun demo tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'email_current_password' => ['required', 'current_password'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan.',
            'email_current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'email_current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $newEmail = strtolower(trim($validated['email']));
        if ($newEmail === strtolower((string) $user->email)) {
            return back()->withErrors(['email' => 'Alamat email baru harus berbeda dari email saat ini.']);
        }

        $otp = sprintf('%06d', random_int(100000, 999999));

        try {
            Mail::to($newEmail)->send(new ChangeEmailOtpMail($user, $newEmail, $otp));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP perubahan email: ' . $e->getMessage());

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Gagal mengirim kode OTP ke alamat email baru. Silakan coba beberapa saat lagi.']);
        }

        $this->storePendingEmailChange($user, $newEmail, $otp);

        return redirect()->route('settings.profile')->with(
            'status',
            'Kode OTP 6 digit telah dikirim ke ' . $newEmail . '. Masukkan kode untuk menyelesaikan perubahan email.'
        );
    }

    public function verifyEmailOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->isDemoAccount($user)) {
            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Alamat email akun demo tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'email_otp' => ['required', 'string', 'size:6'],
        ], [
            'email_otp.required' => 'Kode OTP wajib diisi.',
            'email_otp.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $cacheKey = $this->emailChangeCacheKey($user);
        $pending = Cache::get($cacheKey);

        if (
            ! is_array($pending)
            || ! isset($pending['email'], $pending['otp_hash'], $pending['expires_at'])
            || $pending['expires_at'] < now()->timestamp
        ) {
            Cache::forget($cacheKey);

            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Permintaan perubahan email telah kedaluwarsa. Silakan kirim ulang permintaan.']);
        }

        if (! Hash::check($validated['email_otp'], $pending['otp_hash'])) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;

            if ($pending['attempts'] >= self::EMAIL_CHANGE_MAX_ATTEMPTS) {
                Cache::forget($cacheKey);

                return redirect()->route('settings.profile')->withErrors([
                    'email_otp' => 'Terlalu banyak percobaan OTP yang salah (5 kali). Permintaan perubahan email dibatalkan.',
                ]);
            }

            Cache::put($cacheKey, $pending, max(1, $pending['expires_at'] - now()->timestamp));

            return redirect()->route('settings.profile')->withErrors([
                'email_otp' => 'Kode OTP salah. Sisa percobaan: ' . (self::EMAIL_CHANGE_MAX_ATTEMPTS - $pending['attempts']) . '.',
            ]);
        }

        $emailTaken = User::where('email', $pending['email'])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailTaken) {
            Cache::forget($cacheKey);

            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Alamat email ini sudah digunakan oleh akun lain.']);
        }

        $user->update([
            'email' => $pending['email'],
            'email_verified_at' => now(),
        ]);
        Cache::forget($cacheKey);

        return redirect()->route('settings.profile')->with('status', 'Alamat email berhasil diperbarui.');
    }

    public function resendEmailOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->isDemoAccount($user)) {
            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Alamat email akun demo tidak dapat diubah.']);
        }

        $cacheKey = $this->emailChangeCacheKey($user);
        $pending = Cache::get($cacheKey);

        if (
            ! is_array($pending)
            || ! isset($pending['email'], $pending['expires_at'])
            || $pending['expires_at'] < now()->timestamp
        ) {
            Cache::forget($cacheKey);

            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Permintaan perubahan email telah kedaluwarsa. Silakan kirim ulang permintaan.']);
        }

        $otp = sprintf('%06d', random_int(100000, 999999));

        try {
            Mail::to($pending['email'])->send(new ChangeEmailOtpMail($user, $pending['email'], $otp));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email OTP perubahan email: ' . $e->getMessage());

            return redirect()->route('settings.profile')
                ->withErrors(['email_otp' => 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi.']);
        }

        $this->storePendingEmailChange($user, $pending['email'], $otp);

        return redirect()->route('settings.profile')
            ->with('status', 'Kode OTP baru telah dikirimkan ke ' . $pending['email'] . '.');
    }

    public function cancelEmailOtp(Request $request): RedirectResponse
    {
        Cache::forget($this->emailChangeCacheKey($request->user()));

        return redirect()->route('settings.profile')
            ->with('status', 'Permintaan perubahan alamat email dibatalkan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->isDemoAccount($user)) {
            return redirect()->route('settings.profile')
                ->withErrors(['current_password' => 'Kata sandi akun demo tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update(['password' => $validated['new_password']]);

        return redirect()->route('settings.profile')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function isDemoAccount(User $user): bool
    {
        return method_exists($user, 'isDemoAccount')
            ? $user->isDemoAccount()
            : in_array(
                strtolower((string) $user->email),
                config('auth.demo_accounts', ['guru.demo@socratesread.id', 'siswa.demo@socratesread.id']),
                true
            );
    }

    private function emailChangeCacheKey(User $user): string
    {
        return "email_change_otp:{$user->id}";
    }

    private function storePendingEmailChange(User $user, string $newEmail, string $otp): void
    {
        Cache::put(
            $this->emailChangeCacheKey($user),
            [
                'email' => $newEmail,
                'otp_hash' => Hash::make($otp),
                'expires_at' => now()->addMinutes(self::EMAIL_CHANGE_TTL_MINUTES)->timestamp,
                'attempts' => 0,
            ],
            now()->addMinutes(self::EMAIL_CHANGE_TTL_MINUTES)
        );
    }

    private function teacherStats(User $user): array
    {
        return [
            'classes' => $user->teacherClasses()->count(),
            'students' => DB::table('classroom_memberships')
                ->join('teacher_classes', 'teacher_classes.id', '=', 'classroom_memberships.classroom_id')
                ->where('teacher_classes.teacher_id', $user->id)
                ->distinct()
                ->count('classroom_memberships.student_id'),
            'materials' => $user->uploadedDocuments()->count(),
        ];
    }
}
