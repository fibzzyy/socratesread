<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\URL;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEMO_EMAILS = ['guru.demo@socratesread.id', 'siswa.demo@socratesread.id'];

    /** Kata sandi akun contoh yang pernah tertulis di repo publik, jadi siapa pun bisa mengetahuinya. */
    public const PUBLISHED_PASSWORD = 'password123';

    public static function isDemoEmail(?string $email): bool
    {
        if (! is_string($email) || trim($email) === '') {
            return false;
        }

        $demoEmails = array_map(
            static fn ($item): string => strtolower(trim((string) $item)),
            array_values((array) config('auth.demo_accounts', self::DEMO_EMAILS))
        );

        return in_array(strtolower(trim($email)), $demoEmails, true);
    }

    public function isDemoAccount(): bool
    {
        return self::isDemoEmail($this->email);
    }

    /** Saat mode demo mati, akun demo dan akun contoh dengan kata sandi publik tidak boleh dipakai masuk. */
    public function isLockedSampleAccount(string $password): bool
    {
        if (config('auth.demo_instant_login')) {
            return false;
        }

        return $this->isDemoAccount()
            || ($password === self::PUBLISHED_PASSWORD && str_ends_with(strtolower((string) $this->email), '@socratesread.id'));
    }

    /** Membuat kode OTP baru. Hanya sidiknya yang disimpan, sehingga isi basis data tidak bisa dipakai masuk. */
    public function issueOtp(int $ttlMinutes = 15): string
    {
        $otp = (string) random_int(100000, 999999);
        $this->update([
            'otp_code' => $this->hashOtp($otp),
            'otp_expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        return $otp;
    }

    public function hasActiveOtp(): bool
    {
        return $this->otp_code && $this->otp_expires_at?->isFuture();
    }

    public function otpMatches(string $otp): bool
    {
        return $this->hasActiveOtp() && hash_equals((string) $this->otp_code, $this->hashOtp($otp));
    }

    public function clearOtp(): void
    {
        $this->update(['otp_code' => null, 'otp_expires_at' => null]);
    }

    private function hashOtp(string $otp): string
    {
        return hash_hmac('sha256', $this->id.'|'.$otp, (string) config('app.key'));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar_path',
        'cover_path',
        'school_origin',
        'nip_nuptk',
        'teacher_identifier_type',
        'subject_area',
        'bio',
        'nisn',
        'entry_grade',
        'enrollment_year',
        'graduation_year',
        'otp_code',
        'otp_expires_at',
        'email_verified_at',
        'privacy_consent_at',
    ];

    public function readingSessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class);
    }

    public function learningActivities(): HasMany
    {
        return $this->hasMany(LearningActivity::class);
    }

    public function teacherChallengeSubmissions(): HasMany
    {
        return $this->hasMany(StudentTeacherChallengeSubmission::class);
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    public function teacherClasses(): HasMany
    {
        return $this->hasMany(TeacherClass::class, 'teacher_id');
    }

    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(TeacherClass::class, 'classroom_memberships', 'student_id', 'classroom_id')
            ->withPivot('joined_at')
            ->withTimestamps();
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return $this->signedImageUrl('avatar');
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        return $this->signedImageUrl('cover');
    }

    /** Ditandatangani agar foto tidak bisa dibuka dengan menebak nomor akun. */
    private function signedImageUrl(string $route): string
    {
        return URL::signedRoute($route, ['user' => $this->id, 'v' => $this->updated_at?->timestamp], absolute: false);
    }

    public function initials(): string
    {
        return mb_strtoupper(
            collect(explode(' ', (string) $this->name))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_substr($part, 0, 1))
                ->implode('')
        ) ?: 'U';
    }

    /**
     * Hitung tahun kelulusan otomatis berdasarkan tahun masuk dan jenjang kelas saat mendaftar.
     * Contoh:
     * - Masuk Kelas 10 tahun 2025: 2025 + (12 - 10) = 2027 (Akses 3 tahun: 2025, 2026, 2027)
     * - Masuk Kelas 11 tahun 2026: 2026 + (12 - 11) = 2027 (Akses 2 tahun: 2026, 2027)
     * - Masuk Kelas 12 tahun 2027: 2027 + (12 - 12) = 2027 (Akses 1 tahun: 2027)
     */
    public static function calculateGraduationYear(int $enrollmentYear, int $entryGrade): int
    {
        $clampedGrade = max(10, min(12, $entryGrade));
        return $enrollmentYear + (12 - $clampedGrade);
    }

    /**
     * Tahun awal tahun ajaran berjalan. Tahun ajaran berganti setiap 1 Juli:
     * Juli 2026 sampai Juni 2027 = 2026. enrollment_year dan graduation_year memakai satuan ini.
     */
    public static function academicYear(): int
    {
        $now = now();

        return $now->month >= 7 ? $now->year : $now->year - 1;
    }

    public static function gradeFor(?int $entryGrade, ?int $enrollmentYear): ?int
    {
        if (! $entryGrade) {
            return null;
        }

        $academicYear = self::academicYear();

        return min(12, $entryGrade + max(0, $academicYear - ($enrollmentYear ?? $academicYear)));
    }

    /**
     * Menghitung tingkat kelas berjalan (current grade) secara dinamis mengikuti tahun ajaran.
     */
    public function currentGrade(): ?int
    {
        return self::gradeFor($this->entry_grade, $this->enrollment_year);
    }

    /**
     * Mengecek apakah jenjang kelas yang diminta adalah jenjang sebelum siswa terdaftar.
     * Contoh: Siswa pindahan mendaftar di Kelas 11 -> isPriorGrade(10) bernilai true.
     */
    public function isPriorGrade(?int $grade): bool
    {
        if ($grade === null || $this->entry_grade === null) {
            return false;
        }

        return $grade < (int) $this->entry_grade;
    }

    /**
     * Daftar tahun ajaran yang sah diakses siswa selama masa sekolahnya.
     * @return array<int>
     */
    public function accessibleYears(): array
    {
        if (! $this->enrollment_year || ! $this->graduation_year) {
            return [];
        }

        return range((int) $this->enrollment_year, (int) $this->graduation_year);
    }

    /**
     * Mengecek apakah siswa masih aktif bersekolah (belum melewati tahun kelulusan).
     */
    public function isActiveStudent(): bool
    {
        if ($this->role !== 'student') {
            return false;
        }

        if (! $this->graduation_year) {
            return true;
        }

        return self::academicYear() <= (int) $this->graduation_year;
    }

    /**
     * Mengecek apakah siswa sudah lulus (Alumni).
     */
    public function isAlumni(): bool
    {
        return $this->role === 'student' && ! $this->isActiveStudent();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
        'otp_expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'password' => 'hashed',
            'entry_grade' => 'integer',
            'enrollment_year' => 'integer',
            'graduation_year' => 'integer',
        ];
    }
}
