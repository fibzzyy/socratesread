<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use App\Services\OtpAttemptLimiter;
use App\Support\ClassroomJoinRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (! auth()->check()) {
            return response()
                ->view('auth.login')
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        return redirect()->route(auth()->user()->role === 'teacher' ? 'teacher.dashboard' : 'dashboard');
    }

    public function store(Request $request, OtpAttemptLimiter $otpAttemptLimiter): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        // Pesannya sama dengan kata sandi salah agar tidak menunjukkan akun mana yang dikunci.
        if ($user->isLockedSampleAccount($credentials['password'])) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        // Cek apakah email sudah diverifikasi dengan OTP
        if ($user->email_verified_at === null) {
            $otp = $user->issueOtp();
            $otpAttemptLimiter->clear("email_verify:{$user->id}");

            try {
                Mail::to($user->email)->send(new VerifyEmailOtpMail($user, $otp));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email OTP login: ' . $e->getMessage());
                $user->clearOtp();

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Gagal mengirim kode OTP verifikasi ke email Anda. Silakan coba beberapa saat lagi.']);
            }

            OtpVerificationController::markPending($request, $user);

            return redirect()->route('verification.otp')->with('notice', 'Email Anda belum diverifikasi. Silakan masukkan kode OTP yang telah dikirim ke ' . $user->email);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->to(ClassroomJoinRedirect::resolve($request, $user));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless(config('auth.demo_instant_login'), 403);

        $validated = $request->validate([
            'role' => ['required', 'in:student,teacher'],
        ]);

        $role = $validated['role'];
        $email = (string) config("auth.demo_accounts.{$role}", $role === 'teacher' ? 'guru.demo@socratesread.id' : 'siswa.demo@socratesread.id');

        $user = User::where('email', $email)->first();

        if (! $user) {
            $currentYear = User::academicYear();
            $attributes = $role === 'teacher'
                ? [
                    'name' => 'Budi Raharjo, M.Pd.',
                    'password' => Str::random(40),
                    'role' => 'teacher',
                    'school_origin' => 'SMA Negeri 1 Jakarta',
                    'nip_nuptk' => '198503152010011002',
                    'teacher_identifier_type' => 'nuptk',
                    'nisn' => null,
                    'email_verified_at' => now(),
                ]
                : [
                    'name' => 'Aulia Pratama',
                    'password' => Str::random(40),
                    'role' => 'student',
                    'school_origin' => 'SMA Negeri 1 Jakarta',
                    'nip_nuptk' => null,
                    'nisn' => '0081234567',
                    'entry_grade' => 10,
                    'enrollment_year' => $currentYear,
                    'graduation_year' => $currentYear + 2,
                    'email_verified_at' => now(),
                ];

            $user = User::firstOrCreate(
                ['email' => $email],
                $attributes
            );
        }

        if ($user->email_verified_at === null) {
            $user->update(['email_verified_at' => now()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(ClassroomJoinRedirect::resolve($request, $user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
