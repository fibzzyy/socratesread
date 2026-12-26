<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    /** Slide singkat yang penjelasannya ditulis AI, bukan guru. */
    public const NOTICE_AI_EXPANDED = 'ai_expanded';

    /** Bacaan terlalu singkat dan ditampilkan apa adanya. */
    public const NOTICE_TOO_SHORT = 'too_short';

    protected $fillable = [
        'title',
        'category',
        'target_grade',
        'excerpt',
        'body',
        'source_file_path',
        'uploaded_by',
        'estimated_minutes',
        'quiz_duration_minutes',
        'quiz_question_count',
        'is_published',
        'processing_status',
        'processing_progress',
        'processing_step',
        'processing_error',
        'processing_options',
        'ai_provider_used',
        'ai_processing_time_ms',
        'material_notice',
    ];

    public function targetGradeLabel(): string
    {
        return match ((string) $this->target_grade) {
            '10' => 'Kelas 10',
            '11' => 'Kelas 11',
            '12' => 'Kelas 12',
            default => 'Semua Kelas',
        };
    }

    /**
     * Menghitung batas maksimal jumlah soal kuis berbobot berdasarkan panjang & substansi materi teks.
     * Mencegah materi pendek (1-2 halaman) dipaksa membuat terlalu banyak soal yang repetitif.
     */
    public function maxRecommendedQuizQuestions(): int
    {
        $bodyLength = mb_strlen(trim((string) $this->body));
        if ($bodyLength < 5000) {
            return 15; // Materi ringkas (~1-2 halaman): maksimal 15 soal
        }
        if ($bodyLength < 12000) {
            return 25; // Materi sedang (~3-6 halaman): maksimal 25 soal
        }

        return 50; // Materi panjang / bab lengkap: maksimal 50 soal
    }

    /**
     * Menentukan jumlah soal yang paling ideal / rekomendasi utama AI untuk materi ini.
     */
    public function idealRecommendedQuizQuestions(): int
    {
        $max = $this->maxRecommendedQuizQuestions();

        return match ($max) {
            15 => 10,
            25 => 15,
            default => 20,
        };
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'quiz_duration_minutes' => 'integer',
            'quiz_question_count' => 'integer',
            'processing_progress' => 'integer',
            'processing_options' => 'array',
            'ai_processing_time_ms' => 'integer',
            'students_notified_at' => 'datetime',
        ];
    }

    public function isProcessing(): bool
    {
        return in_array($this->processing_status, ['pending', 'processing'], true);
    }

    public function isCompleted(): bool
    {
        return $this->processing_status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->processing_status === 'failed';
    }

    public function isReadyToPublish(): bool
    {
        return $this->processing_status === null || $this->isCompleted();
    }

    public function isAvailableForStudents(): bool
    {
        return (bool) $this->is_published && $this->isReadyToPublish();
    }

    /** Waktu baca terpendek sebelum bacaan boleh ditandai selesai: seperempat perkiraan, 20 sampai 120 detik. */
    public function minimumReadingSeconds(): int
    {
        return min(120, max(20, (int) $this->estimated_minutes * 15));
    }

    public function scopeAvailableForStudents($query)
    {
        return $query
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('processing_status')
                    ->orWhere('processing_status', 'completed');
            });
    }

    /**
     * Bacaan terbit dari kelas yang diikuti siswa. Satu-satunya aturan akses materi untuk siswa.
     */
    public function scopeAccessibleTo($query, User $student)
    {
        return $query->availableForStudents()->whereExists(fn ($sub) => $sub->selectRaw('1')
            ->from('teacher_classes')
            ->join('classroom_memberships', 'classroom_memberships.classroom_id', '=', 'teacher_classes.id')
            ->where('classroom_memberships.student_id', $student->id)
            ->whereColumn('teacher_classes.teacher_id', 'documents.uploaded_by')
            ->whereColumn('teacher_classes.name', 'documents.category')
            ->where(fn ($grade) => $grade->whereNull('teacher_classes.target_grade')
                ->orWhere('documents.target_grade', 'all')
                ->orWhereRaw('documents.target_grade = CAST(teacher_classes.target_grade AS VARCHAR(10))')));
    }

    public function isAccessibleTo(User $student): bool
    {
        return static::query()->accessibleTo($student)->whereKey($this->getKey())->exists();
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SocraticQuestion::class)->orderBy('sequence');
    }

    public function quizQuestions(): HasMany
    {
        return $this->hasMany(DocumentQuizQuestion::class)->orderBy('sequence');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(StudentQuizAttempt::class);
    }

    public function readingSessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function teacherChallenges(): HasMany
    {
        return $this->hasMany(TeacherChallenge::class)->orderBy('sequence');
    }

    public function teacherChallengeSubmissions(): HasMany
    {
        return $this->hasMany(StudentTeacherChallengeSubmission::class);
    }

    public function coachMessages(): HasMany
    {
        return $this->hasMany(ReadingCoachMessage::class);
    }

    public function getFormattedBodyHtmlAttribute(): string
    {
        return app(\App\Services\ReadingMaterialFormatter::class)->toHtml((string) $this->body);
    }
}
