<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\TeacherChallenge;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\AI\CascadeLanguageModelProvider;
use App\Services\AI\Contracts\LanguageModel;
use App\Services\AI\DocumentAiProcessor;
use App\Services\PdfTextExtractor;
use App\Services\ReadingMaterialFormatter;
use App\Services\TeacherChallengeScoringService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocumentAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 2;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        public int $documentId,
        public array $options = []
    ) {}

    public function handle(
        PdfTextExtractor $extractor,
        DocumentAiProcessor $aiProcessor,
        ReadingMaterialFormatter $formatter,
        TeacherChallengeScoringService $scoring
    ): void {
        $document = Document::query()->find($this->documentId);

        if (! $document instanceof Document) {
            Log::warning("ProcessDocumentAiJob: Dokumen ID #{$this->documentId} tidak ditemukan.");
            return;
        }

        if ($document->isCompleted() && ! empty($document->body) && mb_strlen($document->body) > 200) {
            Log::info("ProcessDocumentAiJob: Dokumen #{$document->id} sudah berstatus selesai.");
            return;
        }

        $startTime = microtime(true);

        try {
            $document->update([
                'processing_status' => 'processing',
                'processing_progress' => 10,
                'processing_step' => 'Ekstraksi teks slide & pembersihan halaman... [10%]',
                'processing_error' => null,
            ]);

            $pageStart = isset($this->options['page_start']) ? (int) $this->options['page_start'] : null;
            $pageEnd = isset($this->options['page_end']) ? (int) $this->options['page_end'] : null;
            $startHeading = isset($this->options['start_subtopic_heading']) ? trim((string) $this->options['start_subtopic_heading']) : null;
            $lastHeading = isset($this->options['last_subtopic_heading']) ? trim((string) $this->options['last_subtopic_heading']) : null;
            $title = trim($document->title);
            $category = trim((string) $document->category);

            $curatedBody = trim((string) ($this->options['curated_body'] ?? ''));
            $preExtractedText = trim((string) ($this->options['extracted_text'] ?? ''));

            if ($curatedBody !== '') {
                $sourceText = $curatedBody;
            } elseif ($preExtractedText !== '') {
                $sourceText = $preExtractedText;
            } else {
                $filePath = $document->source_file_path;
                if (! is_string($filePath) || $filePath === '') {
                    throw new \RuntimeException('Lokasi berkas PDF tidak ditemukan.');
                }

                $extracted = $extractor->extract(
                    $filePath,
                    $pageStart,
                    $pageEnd,
                    $lastHeading,
                    $startHeading,
                    $title
                );
                $sourceText = $extracted['text'];
            }

            $document->update([
                'processing_progress' => 35,
                'processing_step' => 'Analisis konsep kunci Taksonomi Bloom (C1–C5)... [35%]',
            ]);

            $isSparse = $aiProcessor->isSparseOutline($sourceText);
            $processed = $aiProcessor->process($sourceText, $title, $category);

            $document->update([
                'processing_progress' => 65,
                'processing_step' => 'Menyusun kuis Socrates & tantangan kritis... [65%]',
            ]);

            $cleanedBody = ! empty($processed['cleaned_body']) ? (string) $processed['cleaned_body'] : $sourceText;
            if ($isSparse && $aiProcessor->isSparseOutline($cleanedBody)) {
                $cleanedBody = $formatter->expandSparseSlideOutline($cleanedBody, $title, $category);
            }
            $cleanedBody = $formatter->format($cleanedBody);

            $excerpt = ! empty($processed['excerpt']) ? trim((string) $processed['excerpt']) : '';
            if ($excerpt === '' || str_ends_with($excerpt, '?') || preg_match('/^(?:apa|kapan|bagaimana|mengapa|apakah|siapakah)\b/iu', $excerpt)) {
                $excerpt = $aiProcessor->generateHeuristicExcerpt($cleanedBody, $title);
            }

            $questions = ! empty($processed['questions']) && is_array($processed['questions'])
                ? $processed['questions']
                : $aiProcessor->generateHeuristicSocraticQuestions($cleanedBody, $title, $category);

            $quizTargetCount = max(5, min(50, (int) ($document->quiz_question_count ?: 10)));
            $quizQuestions = ! empty($processed['quiz_questions']) && is_array($processed['quiz_questions'])
                ? $processed['quiz_questions']
                : $aiProcessor->generateHeuristicQuizQuestions($cleanedBody, $title, $category, $quizTargetCount);

            $enableTeacherChallenges = isset($this->options['enable_teacher_challenges'])
                ? (bool) $this->options['enable_teacher_challenges']
                : true;

            $document->update([
                'processing_progress' => 85,
                'processing_step' => 'Menyiapkan instrumen & kunci jawaban... [85%]',
            ]);

            DB::transaction(function () use (
                $document,
                $title,
                $cleanedBody,
                $excerpt,
                $questions,
                $quizQuestions,
                $enableTeacherChallenges,
                $processed,
                $aiProcessor,
                $formatter
            ): void {
                $wordCount = preg_match_all('/[\p{L}\p{N}]+/u', $cleanedBody, $words) ? count($words[0]) : 1;
                $estimatedMinutes = min(60, max(1, (int) ceil($wordCount / 200)));

                $document->update([
                    'excerpt' => $excerpt,
                    'body' => $cleanedBody,
                    'estimated_minutes' => $estimatedMinutes,
                ]);

                // Hapus pertanyaan lama jika ada percobaan ulang
                $document->questions()->delete();
                $document->quizQuestions()->delete();
                $document->teacherChallenges()->delete();

                foreach ($questions as $idx => $q) {
                    $prompt = $formatter->restoreMissingSpaces(! empty($q['prompt']) ? (string) $q['prompt'] : "Jelaskan konsep utama materi \"{$title}\"!");
                    $hint = $formatter->restoreMissingSpaces(! empty($q['hint']) ? (string) $q['hint'] : 'Uraikan jawaban berdasarkan teks materi bacaan.');
                    $context = ! empty($q['context']) ? $formatter->restoreMissingSpaces((string) $q['context']) : null;
                    $document->questions()->create([
                        'sequence' => $q['sequence'] ?? ($idx + 1),
                        'skill' => ! empty($q['skill']) ? (string) $q['skill'] : 'Pemahaman Konsep',
                        'prompt' => $prompt,
                        'context' => $context,
                        'hint' => $hint,
                    ]);
                }

                if ($enableTeacherChallenges) {
                    $teacherChallengeItems = ! empty($processed['teacher_challenges']) && is_array($processed['teacher_challenges'])
                        ? $processed['teacher_challenges']
                        : $aiProcessor->generateTeacherChallengeSuggestions($cleanedBody, $title, (string) $document->category);

                    foreach ($teacherChallengeItems as $tcIdx => $tc) {
                        $difficulty = $tc['difficulty'] ?? 'medium';
                        $questionText = $formatter->restoreMissingSpaces(! empty($tc['question']) ? (string) $tc['question'] : "Analisis gagasan kritis pada materi \"{$title}\"!");
                        $rubric = $formatter->restoreMissingSpaces(! empty($tc['rubric']) ? (string) $tc['rubric'] : 'Analisis pemahaman mendalam, bukti dari teks, dan penalaran logis.');
                        $refExcerpt = ! empty($tc['reference_excerpt']) ? $formatter->restoreMissingSpaces((string) $tc['reference_excerpt']) : null;
                        $document->teacherChallenges()->create([
                            'sequence' => $tcIdx + 1,
                            'type' => $tc['type'] ?? 'essay',
                            'question' => $questionText,
                            'context' => null,
                            'rubric' => $rubric,
                            'reference_excerpt' => $refExcerpt,
                            'difficulty' => $difficulty,
                            'difficulty_weight' => $tc['difficulty_weight'] ?? TeacherChallenge::weightForDifficulty($difficulty),
                        ]);
                    }
                }

                foreach ($quizQuestions as $idx => $qq) {
                    $questionText = $formatter->restoreMissingSpaces(! empty($qq['question']) ? (string) $qq['question'] : "Pertanyaan pemahaman konsep materi \"{$title}\"");
                    $rawOptions = is_array($qq['options'] ?? null) && count($qq['options']) >= 2 ? $qq['options'] : [
                        ['key' => 'A', 'text' => 'Pernyataan benar sesuai konsep materi'],
                        ['key' => 'B', 'text' => 'Pernyataan pelengkap konteks pembahasan'],
                        ['key' => 'C', 'text' => 'Pernyataan kontras dari simpulan materi'],
                        ['key' => 'D', 'text' => 'Pernyataan yang bertentangan dengan materi'],
                    ];
                    $cleanedOptions = [];
                    foreach ($rawOptions as $opt) {
                        $cleanedOptions[] = [
                            'key' => (string) ($opt['key'] ?? 'A'),
                            'text' => $formatter->restoreMissingSpaces((string) ($opt['text'] ?? '')),
                        ];
                    }
                    $explanation = ! empty($qq['explanation']) ? $formatter->restoreMissingSpaces((string) $qq['explanation']) : 'Pembahasan berdasarkan fakta dan konsep utama materi bacaan.';
                    $document->quizQuestions()->create([
                        'sequence' => $qq['sequence'] ?? ($idx + 1),
                        'question' => $questionText,
                        'options' => $cleanedOptions,
                        'correct_answer' => ! empty($qq['correct_answer']) ? (string) $qq['correct_answer'] : 'A',
                        'explanation' => $explanation,
                    ]);
                }
            });

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $usedProvider = $aiProcessor->getLastUsedProvider();

            $document->update([
                'processing_status' => 'completed',
                'processing_progress' => 100,
                'processing_step' => 'Siap dipelajari siswa! [Selesai]',
                'processing_error' => null,
                'ai_provider_used' => $usedProvider,
                'ai_processing_time_ms' => $durationMs,
            ]);

            // Jika dokumen sudah dalam status published, beri tahu siswa
            if ($document->is_published) {
                $this->notifyStudents($document);
            }

            Log::info("ProcessDocumentAiJob: Berhasil memproses dokumen #{$document->id} ({$durationMs}ms)", [
                'document_id' => $document->id,
                'title' => $document->title,
                'provider' => $usedProvider,
            ]);
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::error("ProcessDocumentAiJob: Gagal memproses dokumen #{$document->id}", [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $document->update([
                'processing_status' => 'failed',
                'processing_progress' => 0,
                'processing_step' => 'Gagal memproses materi: ' . $e->getMessage(),
                'processing_error' => $e->getMessage(),
                'ai_processing_time_ms' => $durationMs,
            ]);

            throw $e;
        }
    }

    protected function notifyStudents(Document $document): void
    {
        try {
            $studentIds = DB::table('classroom_memberships')
                ->join('teacher_classes', 'teacher_classes.id', '=', 'classroom_memberships.classroom_id')
                ->join('users', 'users.id', '=', 'classroom_memberships.student_id')
                ->where('teacher_classes.teacher_id', $document->uploaded_by)
                ->where('teacher_classes.is_active', true)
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
