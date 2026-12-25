<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use App\Services\OtpAttemptLimiter;
use App\Support\ClassroomJoinRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function __construct(
        private readonly OtpAttemptLimiter $otpAttemptLimiter,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.verify-otp', [
            'user' => $user,
        ]);
    }

    /**
     * Akun yang sedang menunggu OTP di sesi ini. Sesi tidak pernah membuktikan kepemilikan email:
     * akun yang sudah terverifikasi, atau yang kata sandinya diganti pendaftaran lain, ditolak.
     */
    private function pendingUser(Request $request): ?User
    {
        $session = $request->session();
        $user = User::find($session->get('pending_user_id'));
        $expected = $session->get('pending_user_fingerprint');

        if ($user
            && $user->email_verified_at === null
            && ($expected === null || hash_equals($expected, self::fingerprint($user)))) {
            return $user;
        }

        $session->forget(['pending_user_id', 'pending_user_fingerprint']);

        return null;
    }

    public static function markPending(Request $request, User $user): void
    {
        $request->session()->put([
            'pending_user_id' => $user->id,
            'pending_user_fingerprint' => self::fingerprint($user),
        ]);
    }

    private static function fingerprint(User $user): string
    {
        return hash('sha256', (string) $user->password);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.size' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi telah kedaluwarsa. Silakan masuk kembali.']);
        }

        if (! $user->otp_code || ! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid atau telah kedaluwarsa. Silakan minta kode baru.']);
        }

        $scope = "email_verify:{$user->id}";

        if (! hash_equals((string) $user->otp_code, (string) $request->otp)) {
            $attempts = $this->otpAttemptLimiter->recordFailure($scope);

            if ($attempts >= OtpAttemptLimiter::MAX_ATTEMPTS) {
                $user->update([
                    'otp_code' => null,
                    'otp_expires_at' => null,
                ]);
                $this->otpAttemptLimiter->clear($scope);

                return back()->withErrors([
                    'otp' => 'Terlalu banyak percobaan OTP yang salah (5 kali). Kode OTP dibatalkan, silakan minta kode baru.',
                ]);
            }

            return back()->withErrors([
                'otp' => 'Kode OTP yang Anda masukkan salah. Sisa percobaan: ' . (OtpAttemptLimiter::MAX_ATTEMPTS - $attempts) . '.',
            ]);
        }

        $this->otpAttemptLimiter->clear($scope);

        $user->update([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        $request->session()->forget(['pending_user_id', 'pending_user_fingerprint']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to(ClassroomJoinRedirect::resolve($request, $user))
            ->with('status', 'Email berhasil diverifikasi! Selamat datang di SocratesRead.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $this->otpAttemptLimiter->clear("email_verify:{$user->id}");

        $otp = sprintf('%06d', random_int(100000, 999999));
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        try {
            Mail::to($user->email)->send(new VerifyEmailOtpMail($user, $otp));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang OTP: ' . $e->getMessage());

            $user->update([
                'otp_code' => null,
                'otp_expires_at' => null,
            ]);

            return back()->withErrors(['otp' => 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi.']);
        }

        return back()->with('status', 'Kode OTP baru telah dikirimkan ke email Anda.');
    }
}
