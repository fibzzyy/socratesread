<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use App\Services\OtpAttemptLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Email yang tidak terdaftar melewati alur dan pesan yang sama dengan email terdaftar,
 * supaya halaman ini tidak bisa dipakai memeriksa siapa saja yang punya akun.
 */
class PasswordResetController extends Controller
{
    private const SESSION_KEYS = [
        'password_reset_user_id',
        'password_reset_unknown_email',
        'password_reset_unknown_active',
        'password_reset_otp_verified',
    ];

    public function __construct(
        private readonly OtpAttemptLimiter $otpAttemptLimiter,
    ) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        if (User::isDemoEmail($validated['email'])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun demo tidak dapat melakukan reset kata sandi.']);
        }

        $email = trim($validated['email']);
        $user = User::where('email', $email)->first();
        $request->session()->forget(self::SESSION_KEYS);

        if (! $user) {
            $request->session()->put([
                'password_reset_unknown_email' => $email,
                'password_reset_unknown_active' => true,
            ]);
            $this->otpAttemptLimiter->clear($this->scope(new User(['email' => $email])));
        } elseif (! $this->sendCode($user)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Gagal mengirim kode OTP pemulihan ke email Anda. Silakan coba beberapa saat lagi.']);
        } else {
            $request->session()->put('password_reset_user_id', $user->id);
        }

        return redirect()->route('password.otp')
            ->with('status', 'Jika '.$email.' terdaftar, kode OTP 6 digit sudah dikirim ke sana.');
    }

    public function showVerifyOtpForm(Request $request): View|RedirectResponse
    {
        $user = $this->requestedUser($request);

        if (! $user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Silakan masukkan email Anda terlebih dahulu untuk meminta kode OTP.',
            ]);
        }

        if ($request->session()->get('password_reset_otp_verified') === true) {
            return redirect()->route('password.reset');
        }

        return view('auth.forgot-password-otp', [
            'user' => $user,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $user = $this->requestedUser($request);

        if (! $user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Sesi pemulihan kata sandi telah berakhir. Silakan minta kode OTP baru.',
            ]);
        }

        $validated = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $scope = $this->scope($user);

        if ($this->otpAttemptLimiter->blocked($scope)) {
            return back()->withErrors(['otp' => OtpAttemptLimiter::BLOCKED_MESSAGE])->withInput();
        }

        $hasActiveCode = $user->exists
            ? $user->hasActiveOtp()
            : $request->session()->get('password_reset_unknown_active') === true;

        if (! $hasActiveCode) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau telah kedaluwarsa. Silakan minta kode baru.'])->withInput();
        }

        if (! $user->otpMatches($validated['otp'])) {
            $attempts = $this->otpAttemptLimiter->recordFailure($scope);

            if ($attempts >= OtpAttemptLimiter::MAX_ATTEMPTS) {
                $user->exists
                    ? $user->clearOtp()
                    : $request->session()->forget('password_reset_unknown_active');
                $this->otpAttemptLimiter->clear($scope);

                return back()->withErrors([
                    'otp' => 'Terlalu banyak percobaan OTP yang salah (5 kali). Kode OTP dibatalkan, silakan minta kode baru.',
                ])->withInput();
            }

            return back()->withErrors([
                'otp' => 'Kode OTP yang Anda masukkan salah. Sisa percobaan: ' . (OtpAttemptLimiter::MAX_ATTEMPTS - $attempts) . '.',
            ])->withInput();
        }

        $this->otpAttemptLimiter->clearAfterSuccess($scope);
        $user->clearOtp();
        $request->session()->put('password_reset_otp_verified', true);

        return redirect()->route('password.reset')->with('status', 'Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru Anda.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $user = $this->requestedUser($request);

        if (! $user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Silakan masukkan email Anda terlebih dahulu untuk meminta kode OTP.',
            ]);
        }

        if ($request->session()->get('password_reset_otp_verified') !== true) {
            return redirect()->route('password.otp')->withErrors([
                'otp' => 'Silakan verifikasi kode OTP terlebih dahulu sebelum memperbarui kata sandi.',
            ]);
        }

        return view('auth.reset-password', [
            'user' => $user,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $user = $this->requestedUser($request);

        if (! $user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Sesi pemulihan kata sandi telah berakhir. Silakan minta kode OTP baru.',
            ]);
        }

        if (! $user->exists || $request->session()->get('password_reset_otp_verified') !== true) {
            return redirect()->route('password.otp')->withErrors([
                'otp' => 'Silakan verifikasi kode OTP terlebih dahulu sebelum memperbarui kata sandi.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        $request->session()->forget(self::SESSION_KEYS);

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->requestedUser($request);

        if (! $user) {
            return redirect()->route('password.request');
        }

        if ($user->isDemoAccount()) {
            $request->session()->forget(self::SESSION_KEYS);

            return redirect()->route('password.request')->withErrors([
                'email' => 'Akun demo tidak dapat melakukan reset kata sandi.',
            ]);
        }

        $request->session()->forget('password_reset_otp_verified');

        if (! $user->exists) {
            $this->otpAttemptLimiter->clear($this->scope($user));
            $request->session()->put('password_reset_unknown_active', true);
        } elseif (! $this->sendCode($user)) {
            return redirect()->route('password.otp')->withErrors([
                'otp' => 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi.',
            ]);
        }

        return redirect()->route('password.otp')->with('status', 'Kode OTP baru telah dikirimkan ke email Anda.');
    }

    /** Akun yang meminta reset di sesi ini, atau model kosong bila emailnya tidak terdaftar. */
    private function requestedUser(Request $request): ?User
    {
        $session = $request->session();

        if ($userId = $session->get('password_reset_user_id')) {
            return User::find($userId);
        }

        $email = $session->get('password_reset_unknown_email');

        return $email ? new User(['email' => $email]) : null;
    }

    private function sendCode(User $user): bool
    {
        $this->otpAttemptLimiter->clear($this->scope($user));
        $otp = $user->issueOtp();

        try {
            Mail::to($user->email)->send(new ResetPasswordOtpMail($user, $otp));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset password: ' . $e->getMessage());
            $user->clearOtp();

            return false;
        }

        return true;
    }

    private function scope(User $user): string
    {
        return 'password_reset:'.($user->id ?? sha1((string) $user->email));
    }
}
