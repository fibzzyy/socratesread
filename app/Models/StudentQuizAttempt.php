<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentQuizAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'document_id',
        'mode',
        'score',
        'xp_awarded',
        'correct_count',
        'total_questions',
        'answers',
        'status',
        'time_spent_seconds',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'xp_awarded' => 'integer',
            'correct_count' => 'integer',
            'total_questions' => 'integer',
            'answers' => 'array',
            'time_spent_seconds' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /** Sisa waktu kuis bertimer menurut server, sehingga memuat ulang halaman tidak mengulang waktu. */
    public function secondsLeft(?Document $document = null): int
    {
        $document ??= $this->document;
        $limit = (int) ($document?->quiz_duration_minutes ?: 15) * 60;

        return $this->started_at
            ? max(0, min($limit, $this->started_at->getTimestamp() + $limit - now()->getTimestamp()))
            : $limit;
    }

    /** Toleransi 60 detik untuk jeda jaringan saat pengumpulan otomatis. */
    public function isPastDeadline(): bool
    {
        if ($this->mode !== 'timed_quiz' || ! $this->started_at) {
            return false;
        }

        $limit = (int) ($this->document?->quiz_duration_minutes ?: 15) * 60;

        return now()->getTimestamp() > $this->started_at->getTimestamp() + $limit + 60;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
