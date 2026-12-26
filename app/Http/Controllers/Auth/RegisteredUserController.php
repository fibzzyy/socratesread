<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailOtpMail;
use App\Models\User;
use App\Services\OtpAttemptLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly OtpAttemptLimiter $otpAttemptLimiter,
    ) {}

    public function create(): View|RedirectResponse
    {
        if (! auth()->check()) {
            return view('auth.register');
        }

        return redirect()->route(auth()->user()->role === 'teacher' ? 'teacher.dashboard' : 'dashboard');
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            // Akun guru hanya dibuat pengelola lewat `php artisan teacher:create`.
            'role' => ['required', 'in:student'],
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users')->whereNotNull('email_verified_at'),
            ],
            'school_origin' => ['required', 'string', 'max:160'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'nisn' => ['required', 'string', 'max:50'],
            'entry_grade' => ['required', 'integer', 'in:10,11,12'],
            'terms' => ['accepted'],
            'guardian_consent' => ['accepted'],
        ];

        $messages = [
            'role.required' => 'Jenis akun wajib diisi.',
            'role.in' => 'Pendaftaran akun guru sedang ditutup. Hubungi pengelola SocratesRead.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar dan aktif. Silakan masuk dengan kata sandi Anda.',
            'school_origin.required' => 'Asal sekolah wajib diisi.',
            'nisn.required' => 'NISN wajib diisi untuk akun siswa.',
            'entry_grade.required' => 'Pilih tingkat kelas Anda saat ini.',
            'entry_grade.in' => 'Tingkat kelas harus Kelas 10, 11, atau 12.',
            'terms.accepted' => 'Setujui ketentuan dan kebijakan privasi untuk mendaftar.',
            'guardian_consent.accepted' => 'Izin orang tua atau wali wajib ada sebelum mendaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];

        $validated = $request->validate($rules, $messages);

        $enrollmentYear = User::academicYear();
        $entryGrade = (int) $validated['entry_grade'];
        $graduationYear = User::calculateGraduationYear($enrollmentYear, $entryGrade);

        $user = User::updateOrCreate(
            ['email' => trim($validated['email'])],
            [
                'name' => trim($validated['name']),
                'role' => 'student',
                'school_origin' => trim($validated['school_origin']),
                'nip_nuptk' => null,
                'teacher_identifier_type' => null,
                'nisn' => trim($validated['nisn']),
                'entry_grade' => $entryGrade,
                'enrollment_year' => $enrollmentYear,
                'graduation_year' => $graduationYear,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => null,
                'privacy_consent_at' => now(),
            ]
        );
        $otp = $user->issueOtp();

        $this->otpAttemptLimiter->clear("email_verify:{$user->id}");

        try {
            Mail::to($user->email)->send(new VerifyEmailOtpMail($user, $otp));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP pendaftaran: ' . $e->getMessage());

            $user->clearOtp();
            $request->session()->forget(['pending_user_id', 'pending_user_fingerprint']);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Gagal mengirim kode OTP ke email Anda. Pastikan alamat email valid atau coba beberapa saat lagi.']);
        }

        OtpVerificationController::markPending($request, $user);

        return redirect()->route('verification.otp')->with('status', 'Kode OTP telah dikirimkan ke email Anda (' . $user->email . ').');
    }
}
