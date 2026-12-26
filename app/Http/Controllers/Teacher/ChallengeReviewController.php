<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\StudentTeacherChallengeSubmission;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\TeacherChallengeScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Guru meninjau dan mengubah nilai esai Tantangan Guru yang sebelumnya dinilai AI atau rumus cadangan. */
class ChallengeReviewController extends Controller
{
    public function show(Document $document, User $student): View
    {
        $submission = $this->submissionFor($document, $student);

        return view('teacher.challenge-review', compact('document', 'student', 'submission'));
    }

    public function update(
        Request $request,
        Document $document,
        User $student,
        TeacherChallengeScoringService $scoring
    ): RedirectResponse {
        $submissionId = $this->submissionFor($document, $student)->id;

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['required', 'integer', 'between:0,100'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ], [
            'scores.*.required' => 'Isi nilai untuk setiap esai.',
            'scores.*.integer' => 'Nilai harus berupa angka bulat.',
            'scores.*.between' => 'Nilai harus di antara 0 dan 100.',
        ]);

        $score = DB::transaction(function () use ($submissionId, $data, $document, $student, $scoring): int {
            $submission = StudentTeacherChallengeSubmission::query()->lockForUpdate()->findOrFail($submissionId);
            $answers = $submission->answers ?? [];

            foreach ($answers as $id => $entry) {
                if (($entry['type'] ?? null) === 'essay' && isset($data['scores'][$id])) {
                    $answers[$id] = $this->applyReview($entry, (int) $data['scores'][$id], trim((string) ($data['notes'][$id] ?? '')));
                }
            }

            $score = (int) round(min(100, array_sum(array_column($answers, 'points_earned'))));
            $xp = $scoring->calculateEarnedXp($scoring->calculateMaxRewardXp($answers), $score);
            $submission->update(['answers' => $answers, 'score' => $score, 'xp_awarded' => $xp]);

            DB::table('learning_activities')
                ->where('user_id', $student->id)
                ->where('document_id', $document->id)
                ->where('event_type', 'teacher_challenge')
                ->update([
                    'xp_awarded' => $xp,
                    'summary' => Str::limit("Menyelesaikan Tantangan Guru (Skor {$score}/100): {$document->title}", 175),
                    'updated_at' => now(),
                ]);

            return $score;
        });

        $student->notify(new InAppNotification(
            'Nilai ditinjau guru',
            "Tantangan Guru \"{$document->title}\" kini bernilai {$score}/100.",
            route('student.teacher-challenges.show', ['document' => $document->id], false),
        ));

        return redirect()
            ->route('teacher.challenge_review.show', [$document, $student])
            ->with('status', "Nilai tersimpan. Skor {$student->name} sekarang {$score}/100.");
    }

    private function submissionFor(Document $document, User $student): StudentTeacherChallengeSubmission
    {
        abort_unless($document->uploaded_by === auth()->id(), 404);
        abort_unless(
            auth()->user()->teacherClasses()->whereHas('students', fn ($students) => $students->whereKey($student->id))->exists(),
            404
        );

        return StudentTeacherChallengeSubmission::query()
            ->where('document_id', $document->id)
            ->where('user_id', $student->id)
            ->where('status', 'completed')
            ->firstOrFail();
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    private function applyReview(array $entry, int $quality, string $note): array
    {
        // Nilai yang dibiarkan sama berarti disetujui; poin dan umpan baliknya tidak diubah.
        if ($quality === (int) ($entry['quality_percent'] ?? 0) && $note === ($entry['teacher_note'] ?? '')) {
            return array_merge($entry, ['teacher_reviewed' => true, 'needs_review' => false]);
        }

        $status = match (true) {
            $quality >= 70 => 'benar',
            $quality >= 40 => 'hampir_benar',
            default => 'salah',
        };

        return array_merge($entry, [
            'quality_percent' => $quality,
            'points_earned' => $quality < 40 ? 0.0 : round($quality / 100 * (float) ($entry['points_max'] ?? 0), 2),
            'evaluation_status' => $status,
            'understanding_level' => ['benar' => 'Tepat & Sesuai', 'hampir_benar' => 'Hampir Benar (Sebagian Benar)', 'salah' => 'Salah / Belum Tepat'][$status],
            'feedback' => 'Nilai ini sudah ditinjau gurumu.'.($note !== '' ? ' Catatan guru: '.$note : ''),
            'teacher_note' => $note,
            'teacher_reviewed' => true,
            'needs_review' => false,
        ]);
    }
}
