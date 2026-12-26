<?php

namespace App\Jobs;

use App\Exceptions\PdfDocumentRejected;
use App\Models\Document;
use App\Models\TeacherChallenge;
use App\Services\AI\CascadeLanguageModelProvider;
use App\Services\AI\Contracts\LanguageModel;
use App\Services\AI\DocumentAiProcessor;
use App\Services\NewReadingNotifier;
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
use Illuminate\Support\Str;
use Throwable;

class ProcessDocumentAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Lebih lama dari ini berarti proses sebelumnya mati di tengah jalan dan boleh diulang. */
    private const STALE_AFTER_MINUTES = 6;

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

        // Klaim atomik: dua proses bersamaan akan saling menghapus soal dan memakai kuota AI dua kali.
        $claimed = Document::query()
            ->whereKey($document->id)
            ->where(fn ($query) => $query
                ->whereNull('processing_status')
                ->orWhere('processing_status', '!=', 'processing')
                ->orWhere('updated_at', '<', now()->subMinutes(self::STALE_AFTER_MINUTES)))
            ->update([
                'processing_status' => 'processing',
                'processing_progress' => 10,
                'processing_step' => 'Ekstraksi teks slide & pembersihan halaman... [10%]',
                'processing_error' => null,
                'updated_at' => now(),
            ]);

        if ($claimed === 0) {
            Log::info("ProcessDocumentAiJob: Dokumen #{$document->id} sedang diproses oleh permintaan lain.");
            return;
        }

        $document->refresh();
        $startTime = microtime(true);

        try {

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
            $cleanedBody = $formatter->format($cleanedBody);
            $materialNotice = match (true) {
                ! empty($processed['is_ai_expanded']) => Document::NOTICE_AI_EXPANDED,
                $isSparse => Document::NOTICE_TOO_SHORT,
                default => null,
            };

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
            $teacherChallengeItems = match (true) {
                ! $enableTeacherChallenges => [],
                ! empty($processed['teacher_challenges']) && is_array($processed['teacher_challenges']) => $processed['teacher_challenges'],
                default => $aiProcessor->generateTeacherChallengeSuggestions($cleanedBody, $title, (string) $document->category),
            };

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
                $teacherChallengeItems,
                $materialNotice,
                $formatter
            ): void {
                $wordCount = preg_match_all('/[\p{L}\p{N}]+/u', $cleanedBody, $words) ? count($words[0]) : 1;
                $estimatedMinutes = min(60, max(1, (int) ceil($wordCount / 200)));

                $document->update([
                    'excerpt' => $excerpt,
                    'body' => $cleanedBody,
                    'estimated_minutes' => $estimatedMinutes,
                    'material_notice' => $materialNotice,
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
                        'skill' => ! empty($q['skill']) ? Str::limit((string) $q['skill'], 80, '') : 'Pemahaman Konsep',
                        'prompt' => $prompt,
                        'context' => $context,
                        'hint' => $hint,
                    ]);
                }

                foreach ($teacherChallengeItems as $tcIdx => $tc) {
                    $difficulty = in_array($tc['difficulty'] ?? null, ['easy', 'medium', 'hard'], true) ? $tc['difficulty'] : 'medium';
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

                $quizSequence = 0;
                foreach ($quizQuestions as $qq) {
                    $cleanedOptions = [];
                    foreach (is_array($qq['options'] ?? null) ? $qq['options'] : [] as $opt) {
                        $cleanedOptions[] = [
                            'key' => strtoupper(trim((string) ($opt['key'] ?? ''))),
                            'text' => $formatter->restoreMissingSpaces((string) ($opt['text'] ?? '')),
                        ];
                    }
                    $correctAnswer = strtoupper(trim((string) ($qq['correct_answer'] ?? '')));

                    // Butir tanpa soal, opsi, atau kunci yang cocok dibuang; menebak kunci akan merugikan siswa.
                    if (empty($qq['question']) || count($cleanedOptions) < 2 || ! in_array($correctAnswer, array_column($cleanedOptions, 'key'), true)) {
                        continue;
                    }

                    $document->quizQuestions()->create([
                        'sequence' => ++$quizSequence,
                        'question' => $formatter->restoreMissingSpaces((string) $qq['question']),
                        'options' => $cleanedOptions,
                        'correct_answer' => $correctAnswer,
                        'explanation' => ! empty($qq['explanation']) ? $formatter->restoreMissingSpaces((string) $qq['explanation']) : 'Pembahasan berdasarkan fakta dan konsep utama materi bacaan.',
                    ]);
                }
            });

            // AI biasanya hanya memberi 10 butir; lengkapi di sini supaya halaman siswa tidak perlu memanggil AI.
            $aiProcessor->ensureQuizQuestionsForDocument($document, $quizTargetCount);

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $usedProvider = $aiProcessor->getLastUsedProvider();

            $document->update([
                'processing_status' => 'completed',
                'processing_progress' => 100,
                'processing_step' => 'Siap dipelajari siswa! [Selesai]',
                'processing_error' => null,
                'ai_provider_used' => $usedProvider !== null ? Str::limit($usedProvider, 64, '') : null,
                'ai_processing_time_ms' => $durationMs,
            ]);

            // Jika dokumen sudah dalam status published, beri tahu siswa
            if ($document->is_published) {
                app(NewReadingNotifier::class)->send($document);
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

            // Pesan teknis hanya masuk log; guru cukup melihat alasan yang bisa ditindaklanjuti.
            $reason = $e instanceof PdfDocumentRejected
                ? $e->getMessage()
                : 'Terjadi gangguan saat memproses materi. Silakan coba lagi.';

            $document->update([
                'processing_status' => 'failed',
                'processing_progress' => 0,
                'processing_step' => Str::limit('Gagal memproses materi: '.$reason, 250),
                'processing_error' => $reason,
                'ai_processing_time_ms' => $durationMs,
            ]);

            throw $e;
        }
    }
}
