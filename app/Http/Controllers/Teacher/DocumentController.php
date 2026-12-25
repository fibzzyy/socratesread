<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Exceptions\PdfDocumentRejected;
use App\Http\Requests\StoreDocumentRequest;
use App\Jobs\ProcessDocumentAiJob;
use App\Models\Document;
use App\Models\DocumentQuizQuestion;
use App\Models\TeacherClass;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\AI\DocumentAiProcessor;
use App\Services\PdfTextExtractor;
use App\Services\ReadingMaterialFormatter;
use App\Services\TeacherChallengeScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $selectedGrade = $request->query('grade', 'all');
        $teacherId = auth()->id();

        $query = Document::query()
            ->where('uploaded_by', $teacherId)
            ->latest();

        if (in_array($selectedGrade, ['10', '11', '12'], true)) {
            $query->where('target_grade', $selectedGrade);
        }

        $documents = $query->with(['questions', 'quizQuestions', 'teacherChallenges'])
            ->withCount(['questions', 'quizQuestions', 'teacherChallenges'])
            ->limit(50)
            ->get([
                'id',
                'title',
                'category',
                'target_grade',
                'excerpt',
                'body',
                'quiz_duration_minutes',
                'quiz_question_count',
                'is_published',
                'processing_status',
                'processing_progress',
                'processing_step',
                'created_at',
            ]);

        $formatter = app(ReadingMaterialFormatter::class);
        $scoring = app(TeacherChallengeScoringService::class);
        $documents->each(function (Document $doc) use ($formatter, $scoring): void {
            $doc->setAttribute('formatted_body_html', $formatter->toHtml((string) $doc->body));
            $pointsMap = $scoring->distributePoints($doc->teacherChallenges);
            $doc->setAttribute('challenge_max_xp', $scoring->calculateMaxRewardXp($doc->teacherChallenges));
            $doc->teacherChallenges->each(function ($tc) use ($pointsMap): void {
                $tc->setAttribute('points_max', $pointsMap[$tc->id] ?? 0);
            });
        });

        $processingDocuments = Document::query()
            ->where('uploaded_by', $teacherId)
            ->whereIn('processing_status', ['pending', 'processing'])
            ->latest()
            ->get();

        $gradeCounts = [
            'all' => Document::query()->where('uploaded_by', $teacherId)->count(),
            '10' => Document::query()->where('uploaded_by', $teacherId)->where('target_grade', '10')->count(),
            '11' => Document::query()->where('uploaded_by', $teacherId)->where('target_grade', '11')->count(),
            '12' => Document::query()->where('uploaded_by', $teacherId)->where('target_grade', '12')->count(),
        ];

        $teacherClasses = TeacherClass::query()
            ->where('teacher_id', $teacherId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('teacher.documents', compact('documents', 'selectedGrade', 'gradeCounts', 'teacherClasses', 'processingDocuments'));
    }

    public function store(
        StoreDocumentRequest $request,
        PdfTextExtractor $extractor,
        DocumentAiProcessor $aiProcessor
    ): RedirectResponse|JsonResponse
    {
        $pageStart = null;
        $pageEnd = null;
        if ($request->input('page_scope') === 'range') {
            $pageStart = $request->filled('page_start') ? (int) $request->input('page_start') : null;
            $pageEnd = $request->filled('page_end') ? (int) $request->input('page_end') : null;
        }
        $startHeading = $request->filled('start_subtopic_heading') ? trim($request->string('start_subtopic_heading')->toString()) : null;
        $lastHeading = $request->filled('last_subtopic_heading') ? trim($request->string('last_subtopic_heading')->toString()) : null;
        $title = trim($request->string('title')->toString());
        $category = trim($request->string('category')->toString());

        $storageDisk = config('filesystems.default', 'local');
        $filePath = $request->file('file')->store('documents', $storageDisk);

        if (! is_string($filePath)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'PDF belum berhasil disimpan. Silakan coba lagi.'], 422);
            }
            return back()->withErrors(['file' => 'PDF belum berhasil disimpan. Silakan coba lagi.'])->withInput();
        }

        $preExtractedText = null;
        if (! $request->filled('curated_body')) {
            try {
                $extracted = $extractor->extract($request->file('file'), $pageStart, $pageEnd, $lastHeading, $startHeading, $title);
                $preExtractedText = $extracted['text'];
            } catch (Throwable $e) {
                Log::warning('Pre-extraction in store() skipped, will retry in job.', ['error' => $e->getMessage()]);
            }
        }

        $enableTeacherChallenges = $request->has('has_teacher_challenges_toggle')
            ? $request->boolean('enable_teacher_challenges')
            : ($request->has('enable_teacher_challenges') ? $request->boolean('enable_teacher_challenges') : true);

        $processingOptions = [
            'page_scope' => $request->input('page_scope'),
            'page_start' => $pageStart,
            'page_end' => $pageEnd,
            'start_subtopic_heading' => $startHeading,
            'last_subtopic_heading' => $lastHeading,
            'enable_teacher_challenges' => $enableTeacherChallenges,
            'curated_body' => $request->filled('curated_body') ? trim($request->string('curated_body')->toString()) : null,
            'extracted_text' => $preExtractedText,
        ];

        $quizMinutes = max(1, min(180, (int) ($request->input('quiz_duration_minutes') ?: 15)));
        $quizCount = max(5, min(50, (int) ($request->input('quiz_question_count') ?: 10)));

        $document = Document::query()->create([
            'title' => $title,
            'category' => $category,
            'target_grade' => $request->input('target_grade') ?: 'all',
            'excerpt' => 'Materi sedang dianalisis dan dirapikan oleh Athena AI...',
            'body' => "Materi pembelajaran \"{$title}\" sedang diproses oleh Athena AI.",
            'source_file_path' => $filePath,
            'uploaded_by' => $request->user()->id,
            'estimated_minutes' => 5,
            'quiz_duration_minutes' => $quizMinutes,
            'quiz_question_count' => $quizCount,
            'is_published' => false, // Tetap sebagai draf sampai guru meninjau dan menerbitkan
            'processing_status' => 'pending',
            'processing_progress' => 5,
            'processing_step' => 'Materi berhasil diunggah. Menyiapkan pemrosesan Athena AI... [5%]',
            'processing_options' => $processingOptions,
        ]);

        $isAsync = $request->expectsJson() || $request->ajax() || $request->boolean('async');

        if (config('queue.default') !== 'sync') {
            ProcessDocumentAiJob::dispatch($document->id, $processingOptions);
        } elseif (! $isAsync) {
            // Mode sync langsung dijalankan (misal pengujian fitur / CLI)
            ProcessDocumentAiJob::dispatchSync($document->id, $processingOptions);
            $document->refresh();
        }

        if ($isAsync) {
            return response()->json([
                'success' => true,
                'message' => 'Materi berhasil diunggah dan sedang diproses oleh Athena AI.',
                'document_id' => $document->id,
                'status_url' => route('teacher.documents.status', $document),
                'process_url' => route('teacher.documents.process', $document),
                'redirect' => route('teacher.documents'),
            ]);
        }

        $statusMsg = $enableTeacherChallenges
            ? 'PDF berhasil diproses dengan AI: materi pertemuan telah dirapikan, 10 butir Kuis Socrates serta 5 soal Tantangan Guru telah disiapkan.'
            : 'PDF berhasil diproses dengan AI: materi pertemuan telah dirapikan dan 10 butir Kuis Socrates telah disiapkan (Tantangan Guru dinonaktifkan).';

        return redirect()->route('teacher.documents')->with('status', $statusMsg);
    }

    public function status(Document $document): JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);

        return response()->json([
            'id' => $document->id,
            'title' => $document->title,
            'status' => $document->processing_status,
            'progress' => $document->processing_progress,
            'step' => $document->processing_step,
            'error' => $document->processing_error,
            'is_completed' => $document->isCompleted(),
            'is_published' => $document->is_published,
            'ai_provider' => $document->ai_provider_used,
            'processing_time_ms' => $document->ai_processing_time_ms,
            'quiz_count' => $document->quizQuestions()->count(),
        ]);
    }

    public function processingStatus(Request $request): JsonResponse
    {
        $activeDocs = Document::query()
            ->where('uploaded_by', $request->user()->id)
            ->whereIn('processing_status', ['pending', 'processing'])
            ->latest()
            ->get(['id', 'title', 'processing_status', 'processing_progress', 'processing_step', 'created_at']);

        return response()->json([
            'processing' => $activeDocs,
        ]);
    }

    public function processAsync(Request $request, Document $document): JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);

        if ($document->isCompleted()) {
            return response()->json([
                'success' => true,
                'message' => 'Dokumen sudah selesai diproses.',
                'status' => $document->processing_status,
            ]);
        }

        try {
            ProcessDocumentAiJob::dispatchSync($document->id, $document->processing_options ?? []);

            return response()->json([
                'success' => true,
                'message' => 'Materi berhasil diproses.',
                'status' => 'completed',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pemrosesan gagal: ' . $e->getMessage(),
                'status' => 'failed',
            ], 500);
        }
    }

    public function togglePublish(Request $request, Document $document): RedirectResponse|JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);

        $newStatus = ! $document->is_published;
        $document->update(['is_published' => $newStatus]);

        if ($newStatus) {
            $this->notifyStudents($document);
        }

        $msg = $newStatus
            ? "Materi \"{$document->title}\" berhasil diterbitkan! Siswa kini dapat membaca dan mengerjakan kuis."
            : "Akses materi \"{$document->title}\" ditarik kembali ke Draf.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_published' => $newStatus,
                'message' => $msg,
            ]);
        }

        return back()->with('status', $msg);
    }

    public function updateQuizQuestion(Request $request, Document $document, DocumentQuizQuestion $quizQuestion): JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);
        abort_unless($quizQuestion->document_id === $document->id, 404);

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:5'],
            'options' => ['required', 'array', 'min:2'],
            'options.*.key' => ['required', 'string'],
            'options.*.text' => ['required', 'string'],
            'correct_answer' => ['required', 'string', 'in:A,B,C,D,a,b,c,d'],
            'explanation' => ['nullable', 'string'],
        ]);

        $formatter = app(ReadingMaterialFormatter::class);
        $cleanedOptions = [];
        foreach ($validated['options'] as $opt) {
            $cleanedOptions[] = [
                'key' => strtoupper(trim((string) $opt['key'])),
                'text' => $formatter->restoreMissingSpaces(trim((string) $opt['text'])),
            ];
        }

        $quizQuestion->update([
            'question' => $formatter->restoreMissingSpaces(trim($validated['question'])),
            'options' => $cleanedOptions,
            'correct_answer' => strtoupper(trim($validated['correct_answer'])),
            'explanation' => $formatter->restoreMissingSpaces(trim($validated['explanation'] ?? '')),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Soal kuis berhasil diperbarui.',
            'question' => $quizQuestion->fresh(),
        ]);
    }

    public function regenerateQuizQuestion(
        Request $request,
        Document $document,
        DocumentQuizQuestion $quizQuestion,
        DocumentAiProcessor $aiProcessor
    ): JsonResponse {
        abort_unless($document->uploaded_by === auth()->id(), 403);
        abort_unless($quizQuestion->document_id === $document->id, 404);

        $updated = $aiProcessor->regenerateSingleQuizQuestion($document, $quizQuestion);

        return response()->json([
            'success' => true,
            'message' => 'Soal kuis berhasil diregenerasi secara cerdas oleh Athena AI.',
            'question' => $quizQuestion->fresh(),
        ]);
    }

    public function updateQuizDuration(Request $request, Document $document): RedirectResponse|JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);

        $validated = $request->validate([
            'quiz_duration_minutes' => ['nullable', 'integer', 'between:1,180'],
            'quiz_question_count' => ['nullable', 'integer', 'between:5,50'],
        ]);

        $updates = [];
        if (isset($validated['quiz_duration_minutes'])) {
            $updates['quiz_duration_minutes'] = $validated['quiz_duration_minutes'];
        }
        if (isset($validated['quiz_question_count'])) {
            $targetCount = (int) $validated['quiz_question_count'];
            $updates['quiz_question_count'] = $targetCount;

            app(DocumentAiProcessor::class)
                ->ensureQuizQuestionsForDocument($document, $targetCount);
        }

        if (! empty($updates)) {
            $document->update($updates);
        }

        if ($request->expectsJson() || $request->ajax()) {
            $count = (int) ($document->quiz_question_count ?? 10);
            return response()->json([
                'success' => true,
                'message' => "Pengaturan kuis berhasil disimpan.",
                'quiz_duration_minutes' => $document->quiz_duration_minutes,
                'quiz_question_count' => $count,
                'quiz_questions' => $document->quizQuestions()->orderBy('sequence')->take($count)->get(),
            ]);
        }

        return back()->with('status', "Pengaturan kuis Socrates untuk bacaan \"{$document->title}\" berhasil diperbarui.");
    }

    public function updateBody(Request $request, Document $document): RedirectResponse|JsonResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:30'],
        ]);

        $formatter = app(ReadingMaterialFormatter::class);
        $cleanedBody = $formatter->format($validated['body'], $document->title);

        $document->update([
            'body' => $cleanedBody,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Teks bacaan berhasil diperbarui.',
                'body' => $cleanedBody,
                'formatted_body_html' => $formatter->toHtml($cleanedBody),
                'chars' => mb_strlen($cleanedBody),
            ]);
        }

        return back()->with('status', "Teks bacaan \"{$document->title}\" berhasil diperbarui.");
    }

    public function destroy(Document $document): RedirectResponse
    {
        abort_unless($document->uploaded_by === auth()->id(), 404);

        $filePath = $document->source_file_path;
        $storageDisk = config('filesystems.default', 'local');

        DB::transaction(function () use ($document): void {
            $document->readingSessions()->delete();
            $document->questions()->delete();
            $document->quizQuestions()->delete();
            $document->teacherChallenges()->delete();
            $document->delete();
        });

        if ($filePath && ! Storage::disk($storageDisk)->delete($filePath)) {
            Log::warning('Deleted document PDF could not be removed from storage.', [
                'document_id' => $document->id,
            ]);
        }

        return redirect()->route('teacher.documents')->with('status', 'Bacaan beserta sesi baca, jawaban, dan XP terkait berhasil dihapus.');
    }

    protected function notifyStudents(Document $document): void
    {
        try {
            $studentIds = DB::table('classroom_memberships')
                ->join('teacher_classes', 'teacher_classes.id', '=', 'classroom_memberships.classroom_id')
                ->join('users', 'users.id', '=', 'classroom_memberships.student_id')
                ->where('teacher_classes.teacher_id', $document->uploaded_by)
                ->where('teacher_classes.is_active', true)
                ->where('teacher_classes.name', $document->category)
                ->where('users.role', 'student')
                ->when($document->target_grade !== 'all', fn ($query) => $query->where(function ($gradeQuery) use ($document) {
                    $gradeQuery->whereNull('teacher_classes.target_grade')
                        ->orWhere('teacher_classes.target_grade', $document->target_grade);
                }))
                ->distinct()
                ->pluck('classroom_memberships.student_id');

            User::query()->whereIn('id', $studentIds)->get()->each(function (User $student) use ($document): void {
                $student->notify(new InAppNotification(
                    'Bacaan baru',
                    'Guru mengunggah bacaan "'.$document->title.'".',
                    route('reading', ['document' => $document->id], false),
                ));
            });
        } catch (Throwable $exception) {
            Log::warning('Document notifications could not be created.', [
                'exception' => class_basename($exception),
                'document_id' => $document->id,
            ]);
        }
    }
}
