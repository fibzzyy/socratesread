<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentQuizQuestion;
use App\Models\LearningActivity;
use App\Models\ReadingSession;
use App\Models\SocraticQuestion;
use App\Models\StudentAnswer;
use App\Models\StudentQuizAttempt;
use App\Models\TeacherChallenge;
use App\Models\TeacherClass;
use App\Models\User;
use App\Services\AI\Contracts\LanguageModel;
use App\Services\AI\DocumentAiProcessor;
use App\Services\ReadingMaterialFormatter;
use Database\Seeders\ClassroomDummyStudentsSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ChallengeLockTest extends TestCase
{
    use RefreshDatabase;

    protected function createDocumentWithQuestions(): array
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $document = Document::query()->create([
            'uploaded_by' => $teacher->id,
            'title' => 'Etika Digital dan Literasi',
            'category' => 'Literasi',
            'target_grade' => 'all',
            'body' => "Paragraf satu mengenai etika digital.\n\nParagraf dua mengenai pentingnya verifikasi sumber.",
            'excerpt' => 'Pelajari pentingnya etika berliterasi di ruang digital.',
            'estimated_minutes' => 5,
            'is_published' => true,
        ]);

        $q1 = SocraticQuestion::query()->create([
            'document_id' => $document->id,
            'sequence' => 1,
            'skill' => 'Memahami gagasan',
            'prompt' => 'Apa gagasan pokok teks ini?',
            'context' => 'Konteks pertanyaan 1',
            'hint' => 'Petunjuk 1',
        ]);

        $q2 = SocraticQuestion::query()->create([
            'document_id' => $document->id,
            'sequence' => 2,
            'skill' => 'Menemukan bukti',
            'prompt' => 'Mana kalimat pendukungnya?',
            'context' => 'Konteks pertanyaan 2',
            'hint' => 'Petunjuk 2',
        ]);

        return [$document, [$q1, $q2]];
    }

    public function test_student_can_answer_and_complete_in_progress_challenge(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document, $questions] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'in_progress',
            'progress_percent' => 50,
            'started_at' => now(),
        ]);

        // Student answers Q1
        $this->enroll($student, $document);
        $res1 = $this->actingAs($student)->postJson(route('challenge.answer'), [
            'session_id' => $session->id,
            'question_id' => $questions[0]->id,
            'answer' => 'Gagasan pokoknya adalah pentingnya beretika di dunia digital.',
        ]);
        $res1->assertOk()->assertJson(['saved' => true]);

        // Student answers Q2
        $res2 = $this->actingAs($student)->postJson(route('challenge.answer'), [
            'session_id' => $session->id,
            'question_id' => $questions[1]->id,
            'answer' => 'Bukti terdapat pada paragraf kedua tentang verifikasi sumber.',
        ]);
        $res2->assertOk()->assertJson(['saved' => true]);

        // Complete challenge
        $finishRes = $this->actingAs($student)->postJson(route('challenge.complete'), [
            'session_id' => $session->id,
        ]);
        $finishRes->assertOk()->assertJson(['completed' => true]);

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertSame(100, $session->progress_percent);
        $this->assertNotNull($session->completed_at);
        $this->assertTrue($session->isCompleted());
    }

    public function test_student_cannot_save_answer_to_completed_locked_challenge(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document, $questions] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(30),
        ]);

        StudentAnswer::query()->create([
            'reading_session_id' => $session->id,
            'socratic_question_id' => $questions[0]->id,
            'answer_text' => 'Jawaban asli yang sudah dikumpulkan.',
            'answered_at' => now()->subMinutes(35),
        ]);

        // Attempt to modify answer on locked session
        $this->enroll($student, $document);
        $response = $this->actingAs($student)->postJson(route('challenge.answer'), [
            'session_id' => $session->id,
            'question_id' => $questions[0]->id,
            'answer' => 'Jawaban baru yang ingin disusupkan.',
        ]);

        $response->assertStatus(403);
        $response->assertJsonFragment([
            'message' => 'Tugas ini sudah selesai dikumpulkan dan terkunci. Jawaban tidak dapat diubah lagi.',
        ]);

        // Verify DB value was not altered
        $answer = StudentAnswer::query()->where('reading_session_id', $session->id)->first();
        $this->assertSame('Jawaban asli yang sudah dikumpulkan.', $answer->answer_text);
    }

    public function test_student_cannot_recomplete_already_completed_challenge(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document, $questions] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(30),
        ]);

        $response = $this->actingAs($student)->postJson(route('challenge.complete'), [
            'session_id' => $session->id,
        ]);

        $response->assertStatus(403);
        $response->assertJsonFragment([
            'message' => 'Tugas ini sudah selesai dikumpulkan sebelumnya.',
        ]);
    }

    public function test_completed_challenge_view_renders_in_locked_review_mode(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document, $questions] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(20),
        ]);

        StudentAnswer::query()->create([
            'reading_session_id' => $session->id,
            'socratic_question_id' => $questions[0]->id,
            'answer_text' => 'Pemikiran mendalam siswa.',
            'answered_at' => now()->subMinutes(25),
        ]);

        $this->enroll($student, $document);
        $response = $this->actingAs($student)->get(route('challenge', ['session' => $session->id]));

        $response->assertOk();
        $response->assertViewHas('isLocked', true);
        $response->assertSee('Tugas Telah Dikumpulkan');
        $response->assertSee('Terkunci');
        $response->assertSee('readonly disabled', false);
        $response->assertSee('Pemikiran mendalam siswa.');
    }

    public function test_revisiting_reading_page_for_completed_document_does_not_spawn_new_in_progress_session(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document] = $this->createDocumentWithQuestions();

        ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subDay(),
            'completed_at' => now()->subDay(),
        ]);

        // Student opens reading page
        $this->enroll($student, $document);
        $response = $this->actingAs($student)->get(route('reading', ['document' => $document->id]));

        $response->assertOk();
        $response->assertSee('Tugas Selesai');
        $response->assertSee('Terkunci');
        $response->assertSee('Lihat hasil jawaban');

        // Total sessions for this student on this document must strictly remain 1
        $count = ReadingSession::query()
            ->where('user_id', $student->id)
            ->where('document_id', $document->id)
            ->count();
        $this->assertSame(1, $count);
    }

    public function test_student_cannot_earn_duplicate_xp_on_completed_reading(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subDay(),
            'completed_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($student)->postJson(route('reading.progress'), [
            'session_id' => $session->id,
            'progress' => 100,
        ]);

        $response->assertOk();
        $response->assertJson([
            'progress' => 100,
            'xp_awarded' => 0,
            'is_locked' => true,
        ]);
    }

    public function test_demo_student_can_retry_completed_socratic_challenge_without_duplicate_xp(): void
    {
        $demoStudent = User::factory()->create([
            'role' => 'student',
            'email' => config('auth.demo_accounts.student', 'siswa.demo@socratesread.id'),
        ]);
        [$document, $questions] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $demoStudent->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(15),
        ]);

        foreach ($questions as $question) {
            StudentAnswer::query()->create([
                'reading_session_id' => $session->id,
                'socratic_question_id' => $question->id,
                'answer_text' => 'Jawaban demo sebelumnya.',
                'answered_at' => now()->subMinutes(20),
            ]);
        }

        LearningActivity::query()->create([
            'user_id' => $demoStudent->id,
            'reading_session_id' => $session->id,
            'document_id' => $document->id,
            'event_type' => 'reading_completed',
            'xp_awarded' => 10,
            'summary' => 'Menyelesaikan bacaan',
            'activity_date' => now()->toDateString(),
        ]);

        LearningActivity::query()->create([
            'user_id' => $demoStudent->id,
            'reading_session_id' => $session->id,
            'document_id' => $document->id,
            'event_type' => 'challenge_completed',
            'xp_awarded' => 20,
            'summary' => 'Menyelesaikan Socratic Challenge',
            'activity_date' => now()->toDateString(),
        ]);

        $this->enroll($demoStudent, $document);
        $this->actingAs($demoStudent)
            ->get(route('challenge', ['session' => $session->id]))
            ->assertOk()
            ->assertViewHas('canRetryDemo', true)
            ->assertSee('Ulangi Tantangan');

        $this->actingAs($demoStudent)
            ->post(route('challenge.retry'), ['session_id' => $session->id])
            ->assertRedirect(route('challenge', ['session' => $session->id]));

        $session->refresh();
        $this->assertSame('in_progress', $session->status);
        $this->assertNull($session->completed_at);
        $this->assertSame(0, StudentAnswer::query()->where('reading_session_id', $session->id)->count());

        foreach ($document->questions()->orderBy('sequence')->get() as $index => $question) {
            $this->actingAs($demoStudent)->postJson(route('challenge.answer'), [
                'session_id' => $session->id,
                'question_id' => $question->id,
                'answer' => "Jawaban ulang yang lebih mendalam untuk soal {$index}.",
            ])->assertOk()->assertJson(['saved' => true]);
        }

        $this->actingAs($demoStudent)
            ->postJson(route('challenge.complete'), ['session_id' => $session->id])
            ->assertOk()
            ->assertJson([
                'completed' => true,
                'xp_awarded' => 0,
            ]);
    }

    public function test_regular_student_cannot_retry_completed_socratic_challenge(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document] = $this->createDocumentWithQuestions();

        $session = ReadingSession::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(15),
        ]);

        $this->enroll($student, $document);
        $this->actingAs($student)
            ->get(route('challenge', ['session' => $session->id]))
            ->assertOk()
            ->assertViewHas('canRetryDemo', false)
            ->assertDontSee('Ulangi Tantangan');

        $this->actingAs($student)
            ->post(route('challenge.retry'), ['session_id' => $session->id])
            ->assertForbidden();
    }

    public function test_classroom_dummy_students_seeder_populates_five_classes_and_eight_documents(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(ClassroomDummyStudentsSeeder::class);

        $teacher = User::query()->where('email', 'guru.demo@socratesread.id')->firstOrFail();
        $student = User::query()->where('email', 'siswa.demo@socratesread.id')->firstOrFail();

        $classes = TeacherClass::query()->where('teacher_id', $teacher->id)->where('is_active', true)->get();
        $documents = Document::query()->where('uploaded_by', $teacher->id)->where('is_published', true)->get();

        $this->assertCount(5, $classes);
        $this->assertCount(8, $documents);

        $formatter = app(ReadingMaterialFormatter::class);

        foreach ($documents as $doc) {
            $wordCount = str_word_count(strip_tags((string) $doc->body));
            $this->assertGreaterThanOrEqual(400, $wordCount, "Doc {$doc->title} must be at least 400 words (got {$wordCount}).");
            $this->assertGreaterThanOrEqual(3, substr_count((string) $doc->body, '## '), "Doc {$doc->title} must have at least 3 Markdown subheadings.");
            $this->assertStringNotContainsString("\u{00B7}", (string) $doc->body, "Doc {$doc->title} must not contain middle-dot characters.");

            $formatted = $formatter->format((string) $doc->body, (string) $doc->title);
            $bookPages = $formatter->splitIntoPages($formatted);
            $this->assertGreaterThanOrEqual(2, count($bookPages), "Doc {$doc->title} must split into at least 2 book pages.");

            $this->assertGreaterThanOrEqual(3, TeacherChallenge::query()->where('document_id', $doc->id)->count());

            $socraticQuestions = SocraticQuestion::query()->where('document_id', $doc->id)->orderBy('sequence')->get();
            $quizQuestions = DocumentQuizQuestion::query()->where('document_id', $doc->id)->orderBy('sequence')->get();

            $this->assertCount(5, $socraticQuestions, "Doc {$doc->title} must have 5 Socratic questions.");
            $this->assertCount(10, $quizQuestions, "Doc {$doc->title} must have 10 quiz questions.");

            foreach ($socraticQuestions as $sq) {
                $this->assertDoesNotMatchRegularExpression('/paragraf\s+ke-?\d+|kalimat\s+(?:pertama|kedua|ketiga|keempat)/iu', $sq->prompt);
            }

            foreach ($quizQuestions as $qq) {
                $this->assertCount(4, $qq->options);
                $this->assertContains($qq->correct_answer, ['A', 'B', 'C', 'D']);
                $this->assertDoesNotMatchRegularExpression('/paragraf\s+ke-?\d+|bunyi\s+kalimat|kutipan\s+literal/iu', $qq->question);
            }
        }

        $this->assertSame(5, $student->classrooms()->count());

        $completedDoc = $documents->firstWhere('title', 'Critical Reading and Author Bias');
        $this->assertNotNull($completedDoc);
        $this->assertDatabaseHas('reading_sessions', [
            'user_id' => $student->id,
            'document_id' => $completedDoc->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('student_quiz_attempts', [
            'user_id' => $student->id,
            'document_id' => $completedDoc->id,
            'mode' => 'timed_quiz',
            'status' => 'completed',
        ]);
    }

    public function test_demo_student_can_retry_completed_quiz_challenge(): void
    {
        $demoStudent = User::factory()->create([
            'role' => 'student',
            'email' => config('auth.demo_accounts.student', 'siswa.demo@socratesread.id'),
        ]);
        [$document] = $this->createDocumentWithQuestions();

        $attempt = StudentQuizAttempt::query()->create([
            'user_id' => $demoStudent->id,
            'document_id' => $document->id,
            'mode' => 'timed_quiz',
            'score' => 80,
            'xp_awarded' => 25,
            'correct_count' => 8,
            'total_questions' => 10,
            'answers' => ['1' => 'A'],
            'status' => 'completed',
            'time_spent_seconds' => 120,
            'started_at' => now()->subMinutes(10),
            'completed_at' => now()->subMinutes(5),
        ]);

        $this->enroll($demoStudent, $document);
        $this->actingAs($demoStudent)
            ->get(route('quiz.index'))
            ->assertOk()
            ->assertSee('Ulangi Tantangan')
            ->assertSee(route('quiz.retry'), false);

        $this->actingAs($demoStudent)
            ->get(route('quiz.timed', ['document' => $document->id]))
            ->assertOk()
            ->assertViewHas('isLocked', true)
            ->assertViewHas('canRetryDemo', true)
            ->assertSee('Ulangi Tantangan');

        $this->actingAs($demoStudent)
            ->post(route('quiz.retry'), [
                'document_id' => $document->id,
                'mode' => 'timed_quiz',
            ])
            ->assertRedirect(route('quiz.timed', ['document' => $document->id]));

        $this->assertDatabaseMissing('student_quiz_attempts', ['id' => $attempt->id]);

        $this->actingAs($demoStudent)
            ->get(route('quiz.timed', ['document' => $document->id]))
            ->assertOk()
            ->assertViewHas('isLocked', false)
            ->assertViewHas('canRetryDemo', false);
    }

    public function test_regular_student_cannot_retry_completed_quiz_challenge(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [$document] = $this->createDocumentWithQuestions();

        StudentQuizAttempt::query()->create([
            'user_id' => $student->id,
            'document_id' => $document->id,
            'mode' => 'timed_quiz',
            'score' => 80,
            'xp_awarded' => 25,
            'correct_count' => 8,
            'total_questions' => 10,
            'answers' => ['1' => 'A'],
            'status' => 'completed',
            'time_spent_seconds' => 120,
            'started_at' => now()->subMinutes(10),
            'completed_at' => now()->subMinutes(5),
        ]);

        $this->enroll($student, $document);
        $this->actingAs($student)
            ->get(route('quiz.index'))
            ->assertOk()
            ->assertDontSee('Ulangi Tantangan');

        $this->actingAs($student)
            ->get(route('quiz.timed', ['document' => $document->id]))
            ->assertOk()
            ->assertViewHas('canRetryDemo', false)
            ->assertDontSee('Ulangi Tantangan');

        $this->actingAs($student)
            ->post(route('quiz.retry'), [
                'document_id' => $document->id,
                'mode' => 'timed_quiz',
            ])
            ->assertForbidden();
    }

    public function test_document_ai_processor_prompts_focus_on_subject_concepts_rather_than_sentence_trivia(): void
    {
        $capturedInstructions = [];
        $mockModel = Mockery::mock(LanguageModel::class);
        $mockModel->shouldReceive('isConfigured')->andReturn(true);
        $mockModel->shouldReceive('respond')
            ->twice()
            ->withArgs(function ($messages, $instructions) use (&$capturedInstructions) {
                $capturedInstructions[] = $instructions;

                return true;
            })
            ->andReturn(
                json_encode([
                    'excerpt' => 'Ringkasan konsep inti materi ekosistem.',
                    'questions' => [
                        ['s' => 'C2', 'd' => 'easy', 'q' => 'Apa peran produsen dalam ekosistem?', 'c' => 'Konsep aliran energi', 'h' => 'Produsen mengubah energi matahari menjadi energi kimia.', 'r' => 'Produsen autotrof melakukan fotosintesis.'],
                    ],
                    'quiz_questions' => [
                        ['q' => 'Mengapa energi berkurang di tiap tingkat trofik?', 'a' => 'Dipakai metabolisme dan lepas sebagai panas', 'b' => 'Tidak ada produsen', 'c' => 'Dekomposer memakan matahari', 'd' => 'Energi hilang sebelum fotosintesis', 'k' => 'A', 'e' => 'Energi dipakai metabolisme.'],
                    ],
                ]),
                json_encode([
                    ['bloom' => 'C2', 'q' => 'Apa fungsi dekomposer?', 'a' => 'Mendaur ulang nutrien tanah', 'b' => 'Menghasilkan cahaya', 'c' => 'Menghentikan fotosintesis', 'd' => 'Menghapus unsur hara', 'k' => 'A', 'e' => 'Dekomposer mengurai sisa organik.'],
                ])
            );

        $processor = new DocumentAiProcessor($mockModel);
        $body = str_repeat('Ekosistem tersusun dari komponen biotik dan abiotik yang saling berinteraksi menjaga keseimbangan alam. ', 6);

        $processor->process($body, 'Ekosistem Seimbang', 'IPA');
        $processor->generateQuizQuestionsWithAi($body, 'Ekosistem Seimbang', 'IPA', 10);

        $this->assertCount(2, $capturedInstructions);
        foreach ($capturedInstructions as $instruction) {
            $this->assertStringContainsString('FOKUS SUBSTANSI & KONSEP MATERI', $instruction);
            $this->assertStringContainsString('DILARANG KERAS membuat soal yang terlalu rinci', $instruction);
        }
    }
}
