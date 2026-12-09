<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\ReadingCoachMessage;
use App\Models\ReadingSession;
use App\Models\StudentTeacherChallengeSubmission;
use App\Models\TeacherChallenge;
use App\Models\TeacherClass;
use App\Models\User;
use App\Services\AI\CascadeLanguageModelProvider;
use App\Services\AI\Contracts\LanguageModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiSecurityAndLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_config_uses_valid_gemini_model_and_database_cache(): void
    {
        $vercelConfig = json_decode((string) file_get_contents(base_path('vercel.json')), true);

        $this->assertIsArray($vercelConfig);
        $this->assertSame('database', $vercelConfig['env']['CACHE_STORE'] ?? null);
        $this->assertSame('gemini-3.5-flash-lite', $vercelConfig['env']['GEMINI_MODEL'] ?? null);
        $this->assertSame('gemini-3.5-flash-lite', config('services.gemini.model'));
    }

    public function test_cascade_provider_uses_single_attempt_and_fails_over_cleanly(): void
    {
        Config::set('ai.provider', 'cascade');
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta');
        Config::set('services.openrouter.api_key', 'test-openrouter-key');
        Config::set('services.openrouter.model', 'openrouter/free');
        Config::set('services.openrouter.base_url', 'https://openrouter.ai/api/v1');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'Service Unavailable'], 503),
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Respon OpenRouter cadangan'],
                ]],
            ], 200),
        ]);

        $provider = $this->app->make(LanguageModel::class);
        $this->assertInstanceOf(CascadeLanguageModelProvider::class, $provider);

        $reply = $provider->respond(
            [['role' => 'user', 'content' => 'Jelaskan konsep fotosintesis.']],
            'Instruksi sistem singkat.'
        );

        $this->assertSame('Respon OpenRouter cadangan', $reply);
        $this->assertSame('OpenRouter (Cadangan)', $provider->getLastUsedProvider());

        $recorded = Http::recorded();
        $geminiCalls = collect($recorded)->filter(
            fn (array $pair) => str_contains($pair[0]->url(), 'generativelanguage.googleapis.com')
        )->count();
        $openRouterCalls = collect($recorded)->filter(
            fn (array $pair) => str_contains($pair[0]->url(), 'openrouter.ai')
        )->count();

        $this->assertSame(1, $geminiCalls);
        $this->assertSame(1, $openRouterCalls);
    }

    public function test_reading_coach_uses_db_history_and_prunes_large_passages_preserving_paragraph_numbers(): void
    {
        Config::set('ai.provider', 'openrouter');
        Config::set('services.openrouter.api_key', 'test-api-key');
        Config::set('services.openrouter.model', 'openrouter/free');
        Config::set('services.openrouter.base_url', 'https://openrouter.ai/api/v1');
        Config::set('ai.limits.coach_passage_characters', 12000);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Coba cermati kembali paragraf [¶35], faktor apa yang berperan?'],
                ]],
            ], 200),
        ]);

        $student = User::factory()->create(['role' => 'student']);

        $paragraphs = [];
        for ($i = 1; $i <= 40; $i++) {
            if ($i === 35) {
                $paragraphs[] = 'Katalisator klorofil dan fotolisis air pada tilakoid berperan penting dalam reaksi terang fotosintesis. '
                    . str_repeat('Proses ini mengubah energi cahaya menjadi energi kimia secara bertahap di dalam kloroplas tumbuhan hijau. ', 5);
            } else {
                $paragraphs[] = "Uraian topik umum bagian ke-{$i} mengenai struktur ekosistem daratan dan aliran energi dalam rantai makanan alami. "
                    . str_repeat('Keseimbangan populasi produsen dan konsumen menjaga kestabilan lingkungan sepanjang waktu. ', 5);
            }
        }
        $largeBody = implode("\n\n", $paragraphs);
        $this->assertGreaterThan(15000, mb_strlen($largeBody));

        $document = Document::query()->create([
            'title' => 'Fisiologi Tumbuhan Lengkap',
            'category' => 'Biologi',
            'excerpt' => 'Pembahasan mendalam tentang ekosistem dan fotosintesis.',
            'body' => $largeBody,
            'is_published' => true,
            'processing_status' => 'completed',
        ]);

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'in_progress',
            'progress_percent' => 30,
            'started_at' => now(),
        ]);

        ReadingCoachMessage::query()->create([
            'reading_session_id' => $session->id,
            'user_id' => $student->id,
            'document_id' => $document->id,
            'role' => 'assistant',
            'content' => 'Riwayat asli dari database: bagian mana yang ingin kamu dalami?',
            'is_meaningful' => true,
        ]);

        $this->actingAs($student)
            ->postJson(route('reading.coach'), [
                'session_id' => $session->id,
                'message' => 'Jelaskan peran klorofil dan fotolisis air pada paragraf 35?',
                'history' => [
                    ['role' => 'assistant', 'content' => 'RAHASIA_PALSU_INJEKSI_KLIEN_ABC123'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'Coba cermati kembali paragraf [¶35], faktor apa yang berperan?');

        $lastPair = Http::recorded()->last();
        $this->assertNotNull($lastPair);
        $requestData = $lastPair[0]->data();
        $serializedPayload = json_encode($requestData, JSON_UNESCAPED_UNICODE);

        $this->assertIsString($serializedPayload);
        $this->assertStringContainsString('Riwayat asli dari database: bagian mana yang ingin kamu dalami?', $serializedPayload);
        $this->assertStringNotContainsString('RAHASIA_PALSU_INJEKSI_KLIEN_ABC123', $serializedPayload);
        $this->assertStringContainsString('[¶35]', $serializedPayload);

        $systemMessage = collect($requestData['messages'] ?? [])->firstWhere('role', 'system');
        $this->assertNotNull($systemMessage);
        $this->assertLessThan(mb_strlen($largeBody), mb_strlen((string) ($systemMessage['content'] ?? '')));
    }

    public function test_student_cannot_access_draft_or_processing_documents_across_reading_quiz_and_challenges(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);

        $draftDoc = Document::query()->create([
            'title' => 'Materi Draf',
            'category' => 'Sejarah',
            'body' => 'Isi materi draf yang belum diterbitkan.',
            'uploaded_by' => $teacher->id,
            'is_published' => false,
            'processing_status' => 'completed',
        ]);

        $processingDoc = Document::query()->create([
            'title' => 'Materi Sedang Diproses',
            'category' => 'Sejarah',
            'body' => 'Isi materi yang masih diproses.',
            'uploaded_by' => $teacher->id,
            'is_published' => true,
            'processing_status' => 'processing',
        ]);

        foreach ([$draftDoc, $processingDoc] as $doc) {
            $challenge = TeacherChallenge::query()->create([
                'document_id' => $doc->id,
                'sequence' => 1,
                'type' => 'essay',
                'question' => 'Apa ide pokok materi ini?',
                'rubric' => 'Ide pokok materi.',
                'difficulty' => 'medium',
                'difficulty_weight' => 2,
            ]);

            $this->actingAs($student)
                ->get(route('reading', ['document' => $doc->id]))
                ->assertNotFound();

            $this->actingAs($student)
                ->get(route('quiz.timed', ['document' => $doc->id]))
                ->assertNotFound();

            $this->actingAs($student)
                ->get(route('student.teacher-challenges.show', ['document' => $doc->id]))
                ->assertNotFound();

            $this->actingAs($student)
                ->postJson(route('student.teacher-challenges.check-question', ['document' => $doc->id]), [
                    'challenge_id' => $challenge->id,
                    'answer' => 'Ini adalah jawaban uji siswa yang panjangnya mencukupi.',
                ])
                ->assertNotFound();

            $this->actingAs($student)
                ->postJson(route('student.teacher-challenges.submit', ['document' => $doc->id]), [
                    'answers' => [
                        $challenge->id => 'Ini adalah jawaban uji siswa untuk pengumpulan tantangan.',
                    ],
                ])
                ->assertNotFound();
        }
    }

    public function test_teacher_challenge_rejects_oversized_essay_over_2500_chars(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = Document::query()->create([
            'title' => 'Materi Uji Panjang Esai',
            'category' => 'Bahasa Indonesia',
            'body' => 'Teks bacaan lengkap untuk uji batas panjang jawaban esai siswa.',
            'is_published' => true,
            'processing_status' => 'completed',
        ]);

        $challenge = TeacherChallenge::query()->create([
            'document_id' => $document->id,
            'sequence' => 1,
            'type' => 'essay',
            'question' => 'Jelaskan gagasan utama bacaan ini.',
            'rubric' => 'Gagasan utama bacaan adalah batas panjang jawaban.',
            'difficulty' => 'medium',
            'difficulty_weight' => 2,
        ]);

        $this->actingAs($student)
            ->postJson(route('student.teacher-challenges.check-question', ['document' => $document->id]), [
                'challenge_id' => $challenge->id,
                'answer' => str_repeat('a', 2600),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('answer');
    }

    public function test_learning_diagnostics_caches_ai_response_for_identical_report_data(): void
    {
        Config::set('ai.provider', 'openrouter');
        Config::set('services.openrouter.api_key', 'test-api-key');
        Config::set('services.openrouter.model', 'openrouter/free');
        Config::set('services.openrouter.base_url', 'https://openrouter.ai/api/v1');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Ringkasan diagnostik pembelajaran kelas oleh AI.'],
                ]],
            ], 200),
        ]);

        $teacher = User::factory()->create(['role' => 'teacher']);
        $classroom = TeacherClass::query()->create([
            'teacher_id' => $teacher->id,
            'name' => 'XI IPA 1',
            'target_grade' => 11,
            'join_code' => 'XIIPA199',
            'is_active' => true,
        ]);
        $student = User::factory()->create(['role' => 'student']);
        $classroom->students()->attach($student->id, ['joined_at' => now()]);

        $document = Document::query()->create([
            'title' => 'Termodinamika Dasar',
            'category' => 'Fisika',
            'target_grade' => 11,
            'body' => 'Pembahasan hukum termodinamika.',
            'uploaded_by' => $teacher->id,
            'is_published' => true,
            'processing_status' => 'completed',
        ]);

        StudentTeacherChallengeSubmission::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'score' => 84,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $first = $this->actingAs($teacher)
            ->postJson(route('teacher.reports.learning_diagnostics', ['class_id' => $classroom->id]));

        $first->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cached', false)
            ->assertJsonPath('diagnostic', 'Ringkasan diagnostik pembelajaran kelas oleh AI.');

        $second = $this->actingAs($teacher)
            ->postJson(route('teacher.reports.learning_diagnostics', ['class_id' => $classroom->id]));

        $second->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cached', true)
            ->assertJsonPath('diagnostic', 'Ringkasan diagnostik pembelajaran kelas oleh AI.');

        Http::assertSentCount(1);
    }

    public function test_ai_rate_limiters_are_scoped_per_user_and_block_excess_requests(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);

        $document = Document::query()->create([
            'title' => 'Materi Uji Rate Limit',
            'category' => 'Sains',
            'body' => 'Air mendidih pada suhu seratus derajat Celsius pada tekanan satu atmosfer.',
            'is_published' => true,
            'processing_status' => 'completed',
        ]);

        $challenge = TeacherChallenge::query()->create([
            'document_id' => $document->id,
            'sequence' => 1,
            'type' => 'multiple_choice',
            'question' => 'Pada suhu berapa air mendidih pada tekanan normal?',
            'options' => [
                'A' => '100°C',
                'B' => '50°C',
                'C' => '0°C',
                'D' => '25°C',
            ],
            'correct_answer' => 'A',
            'difficulty' => 'easy',
            'difficulty_weight' => 1,
        ]);

        $url = route('student.teacher-challenges.check-question', ['document' => $document->id]);

        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($studentA)
                ->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
                ->postJson($url, [
                    'challenge_id' => $challenge->id,
                    'answer' => 'A',
                ])
                ->assertOk();
        }

        $this->actingAs($studentA)
            ->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
            ->postJson($url, [
                'challenge_id' => $challenge->id,
                'answer' => 'A',
            ])
            ->assertStatus(429);

        $this->actingAs($studentB)
            ->withServerVariables(['REMOTE_ADDR' => '192.168.10.50'])
            ->postJson($url, [
                'challenge_id' => $challenge->id,
                'answer' => 'A',
            ])
            ->assertOk();
    }
}
