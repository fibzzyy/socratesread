<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\StudentQuizAttempt;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $selectedCategory = $request->query('category', 'all');
        $selectedStatus = $request->query('status', 'all');

        $query = Document::query()
            ->accessibleTo($user)
            ->with('uploader:id,name')
            ->withCount(['quizQuestions', 'teacherChallenges'])
            ->latest('id');

        if ($selectedCategory !== 'all') {
            $query->where('category', $selectedCategory);
        }

        $documents = $query->get();

        $userAttempts = StudentQuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('mode', 'timed_quiz')
            ->get()
            ->groupBy('document_id');

        $userTeacherSubmissions = \App\Models\StudentTeacherChallengeSubmission::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('document_id');

        $categories = Document::query()
            ->accessibleTo($user)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        $quizItems = $documents->map(function ($doc) use ($userAttempts, $userTeacherSubmissions) {
            $attempts = $userAttempts->get($doc->id, collect());
            $completedAttempt = $attempts->where('status', 'completed')->sortByDesc('completed_at')->first();
            $inProgressAttempt = $attempts->where('status', 'in_progress')->sortByDesc('started_at')->first();

            $questionCount = (int) ($doc->quiz_question_count ?: min(20, max(5, $doc->quiz_questions_count ?: 10)));
            $durationMinutes = (int) ($doc->quiz_duration_minutes ?: 15);

            $status = $completedAttempt ? 'completed' : ($inProgressAttempt ? 'in_progress' : 'not_started');

            $teacherSub = $userTeacherSubmissions->get($doc->id);
            $teacherChallengesCount = (int) ($doc->teacher_challenges_count ?? $doc->teacherChallenges()->count());

            return [
                'document' => $doc,
                'question_count' => $questionCount,
                'duration_minutes' => $durationMinutes,
                'status' => $status,
                'attempt' => $completedAttempt ?: $inProgressAttempt,
                'score' => $completedAttempt?->score,
                'correct_count' => $completedAttempt?->correct_count,
                'xp_awarded' => $completedAttempt?->xp_awarded,
                'completed_at' => $completedAttempt?->completed_at,
                'teacher_challenges_count' => $teacherChallengesCount,
                'teacher_submission' => $teacherSub,
                'teacher_is_completed' => (bool) ($teacherSub && $teacherSub->isCompleted()),
                'teacher_score' => $teacherSub?->score,
                'teacher_xp' => $teacherSub?->xp_awarded,
            ];
        });

        // Global statistics before status filter
        $totalQuizzes = $quizItems->count();
        $completedCount = $quizItems->where('status', 'completed')->count();
        $inProgressCount = $quizItems->where('status', 'in_progress')->count();
        $notStartedCount = $quizItems->where('status', 'not_started')->count();
        $averageScore = $completedCount > 0 ? round($quizItems->where('status', 'completed')->avg('score'), 1) : 0;
        $totalXpEarned = $quizItems->where('status', 'completed')->sum('xp_awarded');

        if ($selectedStatus !== 'all') {
            $quizItems = $quizItems->where('status', $selectedStatus)->values();
        }

        $isDemoStudent = $this->isDemoStudent($user);

        return view('student.quizzes', compact(
            'quizItems',
            'categories',
            'selectedCategory',
            'selectedStatus',
            'totalQuizzes',
            'completedCount',
            'inProgressCount',
            'notStartedCount',
            'averageScore',
            'totalXpEarned',
            'isDemoStudent'
        ));
    }

    public function timed(Request $request, Document|int|string|null $document = null): View|RedirectResponse
    {
        if (! $document) {
            return redirect()->route('quiz.index');
        }

        return $this->renderQuiz($request, $document, 'timed_quiz');
    }

    public function practice(Request $request, Document|int|string|null $document = null): View|RedirectResponse
    {
        if (! $document) {
            return redirect()->route('quiz.index');
        }

        return $this->renderQuiz($request, $document, 'practice');
    }

    protected function renderQuiz(Request $request, Document|int|string|null $document, string $mode): View|RedirectResponse
    {
        if (! $document instanceof Document) {
            $document = $document ? Document::query()->find($document) : null;
        }

        if (! $document) {
            $latestSession = \App\Models\ReadingSession::query()
                ->where('user_id', auth()->id())
                ->latest('started_at')
                ->first();
            if ($latestSession && $latestSession->document) {
                $document = $latestSession->document;
            }
        }

        $document ??= Document::query()->accessibleTo($request->user())->latest('id')->first();

        if (! $document) {
            return redirect()->route('dashboard')->with('notice', 'Belum ada bacaan atau kuis yang diterbitkan.');
        }

        abort_unless($document->isAccessibleTo($request->user()), 404);

        // Latihan memakai soal yang sama dan membuka kunci, jadi baru tersedia setelah kuis bertimer dikumpulkan.
        if ($mode === 'practice' && ! $this->hasCompletedTimedQuiz($request->user()->id, $document->id)) {
            return redirect()->route('quiz.index')->with('notice', 'Mode Latihan terbuka setelah Anda mengumpulkan kuis bertimer untuk materi ini.');
        }

        $targetCount = min(50, max(5, (int) ($document->quiz_question_count ?: 10)));

        $userId = auth()->id();

        // 1. Check if a completed attempt exists
        $attempt = StudentQuizAttempt::query()
            ->where('user_id', $userId)
            ->where('document_id', $document->id)
            ->where('mode', $mode)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        $isLocked = false;

        if ($attempt) {
            $isLocked = true;
            $effectiveCount = $attempt->total_questions ?: $targetCount;
            $quizQuestions = $document->quizQuestions()->orderBy('sequence')->take($effectiveCount)->get();
        } else {
            // Halaman siswa tidak pernah memanggil AI; soal cadangan hanya dibuat bila bacaan belum punya soal sama sekali.
            if ($document->quizQuestions()->doesntExist()) {
                app(\App\Services\AI\DocumentAiProcessor::class)
                    ->ensureQuizQuestionsForDocument($document, $targetCount, allowAi: false);
            }
            $quizQuestions = $document->quizQuestions()->orderBy('sequence')->take($targetCount)->get();
            if ($quizQuestions->isEmpty()) {
                return redirect()->route('quiz.index')->with('notice', 'Kuis untuk materi ini belum siap. Beri tahu gurumu.');
            }

            // Find or create in-progress attempt
            $attempt = StudentQuizAttempt::query()->firstOrCreate([
                'user_id' => $userId,
                'document_id' => $document->id,
                'mode' => $mode,
                'status' => 'in_progress',
            ], [
                'total_questions' => $quizQuestions->count(),
                'started_at' => now(),
            ]);

            if ($attempt->total_questions !== $quizQuestions->count()) {
                $attempt->update(['total_questions' => $quizQuestions->count()]);
            }
        }

        // Map questions: hide correct answer in active test mode to prevent inspection
        $questionsPayload = $quizQuestions->map(function ($q) use ($isLocked) {
            $data = [
                'id' => $q->id,
                'sequence' => $q->sequence,
                'question' => $q->question,
                'options' => $q->options,
            ];

            if ($isLocked) {
                $data['correct_answer'] = $q->correct_answer;
                $data['explanation'] = $q->explanation;
            }

            return $data;
        })->values();

        $savedAnswers = $attempt->answers ?? [];
        $quizDurationMinutes = (int) ($document->quiz_duration_minutes ?: 15);
        $quizDurationSeconds = $quizDurationMinutes * 60;
        $quizSecondsLeft = $attempt->secondsLeft($document);

        if ($attempt->isCompleted() && ($attempt->xp_awarded ?? 0) === 0) {
            $gamification = app(GamificationService::class);
            $backfilledXp = $gamification->awardQuiz($attempt, $attempt->score);
            $attempt->update(['xp_awarded' => $backfilledXp]);
        }

        $isDemoStudent = $this->isDemoStudent(auth()->user());
        $canRetryDemo = $isLocked && $isDemoStudent;

        return view('student.quiz', compact('document', 'attempt', 'quizQuestions', 'questionsPayload', 'savedAnswers', 'mode', 'isLocked', 'quizDurationMinutes', 'quizDurationSeconds', 'quizSecondsLeft', 'isDemoStudent', 'canRetryDemo'));
    }

    /** Menyimpan jawaban sementara agar pengumpulan yang terlambat tetap dinilai dari jawaban sebelum waktu habis. */
    public function saveDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer'],
            'answers' => ['present', 'array', 'max:50'],
            'answers.*' => ['nullable', 'string', 'max:5'],
        ]);

        $attempt = StudentQuizAttempt::query()
            ->with('document')
            ->whereKey($data['attempt_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        abort_if($attempt->isCompleted() || $attempt->isPastDeadline(), 409, 'Waktu kuis sudah berakhir.');

        // Pembaruan bersyarat supaya draf yang datang terlambat tidak menimpa kuis yang baru dikumpulkan.
        StudentQuizAttempt::query()
            ->whereKey($attempt->id)
            ->where('status', 'in_progress')
            ->update(['answers' => json_encode((object) $data['answers'])]);

        return response()->json(['saved' => true]);
    }

    public function submit(Request $request, GamificationService $gamification): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer'],
            'answers' => ['present', 'array', 'max:50'],
            'answers.*' => ['nullable', 'string', 'max:5'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $attempt = StudentQuizAttempt::query()
            ->with('document.quizQuestions')
            ->whereKey($data['attempt_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($attempt->isCompleted()) {
            return response()->json([
                'message' => 'Kuis ini sudah selesai dikumpulkan dan terkunci.',
            ], 403);
        }

        abort_unless($attempt->document && $attempt->document->isAccessibleTo($request->user()), 404);
        abort_if(
            $attempt->mode === 'practice' && ! $this->hasCompletedTimedQuiz($attempt->user_id, $attempt->document_id),
            403,
            'Kumpulkan kuis bertimer lebih dulu sebelum mengerjakan latihan.'
        );

        $isLate = $attempt->isPastDeadline();

        // Jumlah soal mengikuti yang dilihat siswa, walau guru mengubah pengaturan di tengah pengerjaan.
        $questionCount = $attempt->total_questions ?: min(50, max(5, (int) ($attempt->document->quiz_question_count ?: 10)));
        $quizQuestions = $attempt->document->quizQuestions()->orderBy('sequence')->take($questionCount)->get();
        $total = $quizQuestions->count();
        $submittedAnswers = $isLate ? ($attempt->answers ?? []) : $data['answers'];

        $correctCount = 0;
        $feedback = [];

        foreach ($quizQuestions as $q) {
            $chosen = strtoupper(trim((string) ($submittedAnswers[$q->id] ?? '')));
            $isCorrect = ($chosen !== '' && $chosen === strtoupper(trim($q->correct_answer)));

            if ($isCorrect) {
                $correctCount++;
            }

            $feedback[$q->id] = [
                'chosen' => $chosen,
                'correct_answer' => $q->correct_answer,
                'is_correct' => $isCorrect,
                'explanation' => $q->explanation,
            ];
        }

        $score = $total > 0 ? (int) round(($correctCount / $total) * 100) : 0;
        $timeSpent = (int) ($data['time_spent_seconds'] ?? 0);

        // Award XP via GamificationService
        $xpAwarded = $gamification->awardQuiz($attempt, $score);

        DB::transaction(function () use ($attempt, $score, $correctCount, $total, $submittedAnswers, $timeSpent, $xpAwarded): void {
            $attempt->update([
                'score' => $score,
                'xp_awarded' => $xpAwarded,
                'correct_count' => $correctCount,
                'total_questions' => $total,
                'answers' => $submittedAnswers,
                'status' => 'completed',
                'time_spent_seconds' => $timeSpent,
                'completed_at' => now(),
            ]);
        });

        return response()->json([
            'completed' => true,
            'late' => $isLate,
            'score' => $score,
            'correct_count' => $correctCount,
            'total_questions' => $total,
            'xp_awarded' => $xpAwarded,
            'feedback' => $feedback,
        ]);
    }

    public function retry(Request $request): RedirectResponse
    {
        abort_unless($this->isDemoStudent($request->user()), 403, 'Fitur ulangi tantangan hanya tersedia untuk akun demo.');

        $data = $request->validate([
            'document_id' => ['required', 'integer'],
            'mode' => ['nullable', 'in:timed_quiz,practice'],
        ]);

        $document = Document::query()->findOrFail($data['document_id']);
        abort_unless($document->isAccessibleTo($request->user()), 404);

        $mode = $data['mode'] ?? 'timed_quiz';

        DB::transaction(function () use ($request, $document, $mode): void {
            StudentQuizAttempt::query()
                ->where('user_id', $request->user()->id)
                ->where('document_id', $document->id)
                ->where('mode', $mode)
                ->delete();
        });

        $routeName = $mode === 'practice' ? 'quiz.practice' : 'quiz.timed';

        return redirect()
            ->route($routeName, ['document' => $document->id])
            ->with('notice', 'Tantangan Socrates direset. Silakan coba kerjakan ulang!');
    }

    private function hasCompletedTimedQuiz(int $userId, int $documentId): bool
    {
        return StudentQuizAttempt::query()
            ->where('user_id', $userId)
            ->where('document_id', $documentId)
            ->where('mode', 'timed_quiz')
            ->where('status', 'completed')
            ->exists();
    }

    private function isDemoStudent(?User $user): bool
    {
        return $user !== null && $user->role === 'student' && $user->isDemoAccount();
    }
}
