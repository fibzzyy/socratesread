<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocumentAiJob;
use App\Models\Document;
use App\Models\DocumentQuizQuestion;
use App\Models\LearningActivity;
use App\Models\ReadingSession;
use App\Models\StudentQuizAttempt;
use App\Models\StudentTeacherChallengeSubmission;
use App\Models\TeacherChallenge;
use App\Models\TeacherClass;
use App\Models\User;
use App\Services\AI\CascadeLanguageModelProvider;
use App\Services\AI\Contracts\LanguageModel;
use App\Services\AI\DocumentAiProcessor;
use App\Services\AI\GeminiLanguageModelProvider;
use App\Support\SpreadsheetCell;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class BackendHardeningTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Document} */
    private function studentWithDocument(array $document = []): array
    {
        $student = User::factory()->create(['role' => 'student']);
        $doc = $this->publishedDocument();
        $doc->update($document);
        $this->enroll($student, $doc);

        return [$student, $doc];
    }

    private function essay(Document $document, array $attributes = []): TeacherChallenge
    {
        return TeacherChallenge::query()->create($attributes + [
            'document_id' => $document->id, 'sequence' => 1, 'type' => 'essay', 'question' => 'Apa itu fotosintesis?',
            'rubric' => 'Mengubah cahaya menjadi energi kimia.', 'difficulty' => 'medium', 'difficulty_weight' => 2,
        ]);
    }

    private function gradedSubmission(User $student, Document $document, TeacherChallenge $challenge): StudentTeacherChallengeSubmission
    {
        $session = ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $document->id, 'status' => 'in_progress', 'started_at' => now()]);
        LearningActivity::query()->create([
            'user_id' => $student->id, 'reading_session_id' => $session->id, 'document_id' => $document->id,
            'event_type' => 'teacher_challenge', 'xp_awarded' => 8, 'summary' => 'Lama', 'activity_date' => now()->toDateString(),
        ]);

        return StudentTeacherChallengeSubmission::query()->create([
            'user_id' => $student->id, 'document_id' => $document->id, 'score' => 40, 'xp_awarded' => 8, 'status' => 'completed', 'completed_at' => now(),
            'answers' => [$challenge->id => [
                'type' => 'essay', 'difficulty' => 'medium', 'question' => $challenge->question, 'student_answer' => 'Cahaya jadi energi kimia di daun.',
                'points_earned' => 40, 'points_max' => 100, 'quality_percent' => 40, 'evaluation_status' => 'hampir_benar', 'needs_review' => true, 'feedback' => 'Sementara.',
            ]],
        ]);
    }

    public function test_sample_accounts_cannot_log_in_with_the_published_password_when_demo_is_off(): void
    {
        config(['app.demo_instant_login' => false, 'demo.instant_login_enabled' => false]);
        foreach (['siswa.demo@socratesread.id', 'andi@socratesread.id'] as $email) {
            User::factory()->create(['email' => $email, 'role' => 'student', 'password' => Hash::make(User::PUBLISHED_PASSWORD)]);
            $this->post(route('login'), ['email' => $email, 'password' => User::PUBLISHED_PASSWORD])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_password_reset_does_not_reveal_whether_an_email_exists(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'ada@example.com']);

        $known = $this->post(route('password.email'), ['email' => 'ada@example.com']);
        $this->flushSession();
        $unknown = $this->post(route('password.email'), ['email' => 'tidakada@example.com']);

        $unknown->assertStatus($known->getStatusCode())->assertRedirect($known->headers->get('Location'))->assertSessionHasNoErrors();
        Mail::assertSentCount(1);
    }

    public function test_otp_is_stored_hashed(): void
    {
        $user = User::factory()->create();
        $otp = $user->issueOtp();

        $this->assertStringNotContainsString($otp, (string) $user->fresh()->otp_code);
        $this->assertTrue($user->fresh()->otpMatches($otp));
        $this->assertArrayNotHasKey('otp_code', $user->toArray());
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->get(route('privacy'))->assertOk();
    }

    public function test_array_query_parameters_do_not_crash_pages(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $teacher = $document->uploader;

        foreach (['teacher.reports', 'teacher.classrooms', 'teacher.documents'] as $route) {
            $this->actingAs($teacher)->get(route($route).'?category[]=a&type[]=b&class_id[]=1&status[]=x&q[]=y&grade[]=10')->assertOk();
        }
        $this->flushSession();
        foreach (['quiz.index', 'reading', 'progress'] as $route) {
            $this->actingAs($student)->get(route($route).'?category[]=a&status[]=b&classroom[]=1&teacher[]=2&grade[]=10')->assertOk();
        }
    }

    public function test_nested_challenge_answers_are_rejected_instead_of_crashing(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $challenge = $this->essay($document);

        $this->actingAs($student)
            ->postJson(route('student.teacher-challenges.submit', $document), ['answers' => [$challenge->id => ['x' => 'y']]])
            ->assertUnprocessable();
    }

    public function test_challenge_page_skips_sessions_of_inaccessible_materials(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $other = $this->publishedDocument();
        ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $document->id, 'status' => 'in_progress', 'started_at' => now()->subHour()]);
        ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $other->id, 'status' => 'in_progress', 'started_at' => now()]);

        $this->actingAs($student)->get(route('challenge'))->assertOk()->assertSee($document->title);
    }

    public function test_reading_cannot_be_completed_instantly(): void
    {
        [$student, $document] = $this->studentWithDocument(['estimated_minutes' => 4]);
        $session = ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $document->id, 'status' => 'in_progress', 'started_at' => now()]);
        $payload = ['session_id' => $session->id, 'progress' => 100];

        $this->actingAs($student)->postJson(route('reading.progress'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('learning_activities', 0);

        $this->travel(61)->seconds();
        $this->postJson(route('reading.progress'), $payload)->assertOk()->assertJson(['progress' => 100, 'xp_awarded' => 10]);
    }

    public function test_student_quiz_page_never_calls_ai(): void
    {
        [$student, $document] = $this->studentWithDocument(['quiz_question_count' => 10]);
        $model = Mockery::mock(LanguageModel::class);
        $model->shouldReceive('isConfigured')->andReturn(true);
        $model->shouldNotReceive('respond');
        $this->app->instance(LanguageModel::class, $model);

        // Tanpa soal: cadangan dibuat tanpa AI.
        $this->actingAs($student)->get(route('quiz.timed', ['document' => $document->id]));
        $created = $document->quizQuestions()->count();

        // Jumlah target dinaikkan guru: halaman siswa tidak menambah soal.
        $document->update(['quiz_question_count' => 30]);
        $this->get(route('quiz.timed', ['document' => $document->id]));
        $this->assertSame($created, $document->quizQuestions()->count());
    }

    public function test_quiz_is_graded_on_the_questions_the_student_saw(): void
    {
        [$student, $document] = $this->studentWithDocument(['quiz_question_count' => 5]);
        for ($i = 1; $i <= 10; $i++) {
            DocumentQuizQuestion::query()->create([
                'document_id' => $document->id, 'sequence' => $i, 'question' => "Soal {$i}?", 'correct_answer' => 'A',
                'options' => [['key' => 'A', 'text' => 'Ya'], ['key' => 'B', 'text' => 'Tidak']],
            ]);
        }
        $this->actingAs($student)->get(route('quiz.timed', ['document' => $document->id]))->assertOk();
        $attempt = StudentQuizAttempt::query()->sole();
        $document->update(['quiz_question_count' => 10]);

        $answers = $document->quizQuestions()->take(5)->pluck('id')->mapWithKeys(fn ($id) => [$id => 'A'])->all();
        $this->postJson(route('quiz.submit'), ['attempt_id' => $attempt->id, 'answers' => $answers])->assertOk()->assertJson(['score' => 100]);
    }

    public function test_publishing_notifies_only_the_matching_class_and_only_once(): void
    {
        [$student, $document] = $this->studentWithDocument(['is_published' => false]);
        $outsider = User::factory()->create(['role' => 'student']);
        $otherClass = TeacherClass::query()->create(['teacher_id' => $document->uploaded_by, 'name' => 'Sejarah', 'join_code' => 'SEJARAH1', 'is_active' => true]);
        $otherClass->students()->attach($outsider->id, ['joined_at' => now()]);

        $this->actingAs($document->uploader);
        foreach (range(1, 3) as $ignored) {
            $this->patchJson(route('teacher.documents.toggle_publish', $document))->assertOk();
        }

        $this->assertTrue($document->fresh()->is_published);
        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(0, $outsider->notifications()->count());
    }

    public function test_unfinished_materials_cannot_be_published(): void
    {
        $document = $this->publishedDocument();
        foreach (['processing', 'pending', 'failed'] as $status) {
            $document->update(['is_published' => false, 'processing_status' => $status]);
            $this->actingAs($document->uploader)->patchJson(route('teacher.documents.toggle_publish', $document))->assertUnprocessable();
            $this->assertFalse($document->fresh()->is_published);
        }
    }

    public function test_material_being_processed_is_not_processed_twice(): void
    {
        $document = $this->publishedDocument();
        $document->update(['processing_status' => 'processing', 'processing_step' => 'Proses pertama']);

        ProcessDocumentAiJob::dispatchSync($document->id, ['curated_body' => str_repeat('Kalimat pengganti. ', 40)]);
        $this->assertSame('Proses pertama', $document->fresh()->processing_step);

        $this->travel(7)->minutes();
        ProcessDocumentAiJob::dispatchSync($document->id, ['curated_body' => str_repeat('Tumbuhan hijau memakai cahaya matahari untuk membuat makanan. ', 30)]);
        $this->assertSame('completed', $document->fresh()->processing_status);
    }

    public function test_short_slides_keep_the_teachers_text_and_warn_the_teacher(): void
    {
        config(['services.gemini.api_key' => '', 'services.openrouter.api_key' => '']);
        $document = $this->publishedDocument();
        $document->update(['processing_status' => 'pending', 'is_published' => false, 'title' => 'Proposal Usaha']);

        ProcessDocumentAiJob::dispatchSync($document->id, ['curated_body' => 'Hutan hujan tropis menyimpan banyak jenis tumbuhan dan hewan yang saling bergantung.']);
        $document->refresh();

        $this->assertSame(Document::NOTICE_TOO_SHORT, $document->material_notice);
        $this->assertStringContainsString('Hutan hujan tropis', $document->body);
        $this->actingAs($document->uploader)->get(route('teacher.documents'))->assertOk()->assertSee('ditampilkan apa adanya');
    }

    public function test_canned_questions_are_not_used_when_only_the_title_matches(): void
    {
        $processor = app(DocumentAiProcessor::class);
        $body = str_repeat('Hutan hujan tropis menyimpan banyak jenis tumbuhan. Hewan bergantung pada tumbuhan sebagai sumber makanan. ', 5);

        $this->assertNull($processor->generateStructuredTeacherChallenges($body, 'Proposal Kegiatan', 'Biologi'));
    }

    public function test_deleting_a_material_keeps_student_xp_and_sessions(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $this->gradedSubmission($student, $document, $this->essay($document));

        $this->actingAs($document->uploader)->delete(route('teacher.documents.destroy', $document))->assertRedirect();

        $this->assertSoftDeleted($document);
        $this->assertDatabaseCount('reading_sessions', 1);
        $this->assertSame(8, (int) $student->learningActivities()->sum('xp_awarded'));
        $this->get(route('teacher.dashboard'))->assertOk();
        $this->getJson(route('teacher.students.show', $student))->assertOk()->assertJsonPath('sessions.0.title', $document->title);
        $this->flushSession();
        $this->actingAs($student);
        foreach (['dashboard', 'progress', 'reading', 'quiz.index', 'challenge'] as $route) {
            $this->assertLessThan(400, $this->get(route($route))->getStatusCode(), $route);
        }
    }

    public function test_saving_challenges_keeps_ids_of_unchanged_questions(): void
    {
        $document = $this->publishedDocument();
        $kept = $this->essay($document);
        $this->essay($document, ['sequence' => 2, 'question' => 'Soal yang dihapus?']);

        $this->actingAs($document->uploader)->postJson(route('teacher.documents.challenges.store', $document), ['challenges' => [
            ['type' => 'essay', 'question' => 'Soal baru di urutan pertama?', 'rubric' => 'Kunci.', 'difficulty' => 'easy'],
            ['type' => 'essay', 'question' => $kept->question, 'rubric' => 'Kunci diperbaiki.', 'difficulty' => 'medium'],
        ]])->assertOk();

        $this->assertSame(2, $document->teacherChallenges()->count());
        $this->assertSame([2, 'Kunci diperbaiki.'], [$kept->fresh()->sequence, $kept->fresh()->rubric]);
    }

    public function test_saving_challenges_removes_identical_duplicates(): void
    {
        $document = $this->publishedDocument();
        $question = $this->essay($document);
        $this->essay($document, ['sequence' => 2]);

        $this->actingAs($document->uploader)->postJson(route('teacher.documents.challenges.store', $document), ['challenges' => [
            ['type' => 'essay', 'question' => $question->question, 'rubric' => 'Kunci.', 'difficulty' => 'easy'],
        ]])->assertOk();

        $this->assertSame(1, $document->teacherChallenges()->count());
    }

    public function test_graded_drafts_follow_the_current_question_weight(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $challenge = $this->essay($document);
        StudentTeacherChallengeSubmission::query()->create([
            'user_id' => $student->id, 'document_id' => $document->id, 'status' => 'in_progress', 'score' => 0, 'xp_awarded' => 0,
            'answers' => [$challenge->id => [
                'type' => 'essay', 'question' => $challenge->question, 'student_answer' => 'Jawaban lama.',
                'points_earned' => 16, 'points_max' => 20, 'quality_percent' => 80, 'evaluation_status' => 'benar',
            ]],
        ]);

        $this->actingAs($student)->post(route('student.teacher-challenges.submit', $document))->assertRedirect();
        $this->assertSame(80, StudentTeacherChallengeSubmission::query()->sole()->score);
    }

    public function test_answer_keys_must_point_to_a_filled_option(): void
    {
        $document = $this->publishedDocument();
        $this->actingAs($document->uploader);
        $this->postJson(route('teacher.documents.challenges.store', $document), ['challenges' => [
            ['type' => 'multiple_choice', 'question' => 'Pilih?', 'options' => ['A' => 'Ya', 'B' => 'Tidak'], 'correct_answer' => 'D'],
        ]])->assertUnprocessable();

        $question = DocumentQuizQuestion::query()->create([
            'document_id' => $document->id, 'sequence' => 1, 'question' => 'Soal satu?', 'correct_answer' => 'A',
            'options' => [['key' => 'A', 'text' => 'Ya'], ['key' => 'B', 'text' => 'Tidak']],
        ]);
        $this->patchJson(route('teacher.documents.quiz_questions.update', [$document, $question]), [
            'question' => 'Soal satu?', 'options' => [['key' => 'A', 'text' => 'Ya'], ['key' => 'B', 'text' => 'Tidak']], 'correct_answer' => 'D',
        ])->assertUnprocessable();
    }

    public function test_teacher_can_override_an_essay_score(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $challenge = $this->essay($document);
        $submission = $this->gradedSubmission($student, $document, $challenge);
        $url = route('teacher.challenge_review.update', [$document, $student]);
        $payload = ['scores' => [$challenge->id => 90], 'notes' => [$challenge->id => 'Bagus <b>sekali</b>']];

        $this->actingAs(User::factory()->create(['role' => 'teacher']))->patch($url, $payload)->assertNotFound();
        $this->flushSession();

        $this->actingAs($document->uploader);
        $this->get(route('teacher.reports'))->assertOk()->assertSee('Perlu ditinjau');
        $this->get(route('teacher.challenge_review.show', [$document, $student]))->assertOk()->assertSee('Cahaya jadi energi kimia');
        $this->patch($url, ['scores' => [$challenge->id => 101]])->assertSessionHasErrors();
        $this->patch($url, ['scores' => [$challenge->id => 40]])->assertRedirect();
        $submission->refresh();
        $this->assertSame([40, false], [$submission->score, $submission->needsReview()]);

        $this->patch($url, $payload)->assertRedirect()->assertSessionHasNoErrors();

        $submission->refresh();
        $this->assertSame(90, $submission->score);
        $this->assertFalse($submission->needsReview());
        $this->assertSame($submission->xp_awarded, (int) $student->learningActivities()->value('xp_awarded'));
        $this->assertGreaterThan(8, $submission->xp_awarded);

        $this->flushSession();
        $this->actingAs($student)->get(route('student.teacher-challenges.show', $document))
            ->assertOk()->assertSee('sudah ditinjau gurumu')->assertSee('Bagus <b>sekali</b>');
    }

    public function test_removed_student_cannot_rejoin_with_the_old_code(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $classroom = TeacherClass::query()->where('teacher_id', $document->uploaded_by)->sole();
        $oldCode = $classroom->join_code;

        $this->actingAs($document->uploader)->delete(route('teacher.classrooms.members.remove', [$classroom, $student]))->assertRedirect();
        $this->assertNotSame($oldCode, $classroom->fresh()->join_code);
    }

    public function test_spreadsheet_cells_cannot_start_a_formula(): void
    {
        foreach (['=1+1', '+62', '-1', '@SUM(A1)', "\t=1", ' =1'] as $value) {
            $this->assertSame("'".$value, SpreadsheetCell::text($value));
        }
        $this->assertSame('Ani = Budi', SpreadsheetCell::text('Ani = Budi'));

        [$student, $document] = $this->studentWithDocument();
        $student->update(['name' => '=HYPERLINK("http://x")']);
        $csv = $this->actingAs($document->uploader)->get(route('teacher.export.progress'))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_ai_calls_stop_when_the_request_budget_is_used_up(): void
    {
        $provider = Mockery::mock(LanguageModel::class);
        $provider->shouldReceive('isConfigured')->andReturn(true);
        $provider->shouldReceive('respond')->once()->withArgs(fn ($m, $i, $options) => $options['timeout'] <= 5)->andReturn('ok');
        $entry = [['name' => 'uji', 'provider' => $provider]];

        $this->assertSame('ok', (new CascadeLanguageModelProvider($entry, microtime(true) + 10))->respond([], '', ['timeout' => 30]));

        $this->expectException(\RuntimeException::class);
        (new CascadeLanguageModelProvider($entry, microtime(true) + 1))->respond([], '');
    }

    public function test_gemini_uses_safety_settings_and_rejects_blocked_answers(): void
    {
        config(['services.gemini.api_key' => 'uji']);
        Http::fake(['*' => Http::response(['candidates' => [['finishReason' => 'SAFETY', 'content' => ['parts' => [['text' => 'potongan']]]]]])]);

        try {
            (new GeminiLanguageModelProvider())->respond([['role' => 'user', 'content' => 'halo']], 'tes', ['max_attempts' => 1]);
            $this->fail('Jawaban yang diblokir harus ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('SAFETY', $e->getMessage());
        }
        Http::assertSent(fn ($request) => count($request['safetySettings']) === 4);
    }

    public function test_coach_quota_is_returned_when_ai_fails_and_kept_when_it_answers(): void
    {
        [$student, $document] = $this->studentWithDocument();
        $session = ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $document->id, 'status' => 'in_progress', 'started_at' => now()]);
        $model = Mockery::mock(LanguageModel::class);
        $model->shouldReceive('isConfigured')->andReturn(true);
        $model->shouldReceive('respond')->once()->andThrow(new \RuntimeException('mati'));
        $model->shouldReceive('respond')->once()->withArgs(fn ($m, $i, $options) => $options['max_output_tokens'] > 0)->andReturn('Apa buktinya di [¶1]?');
        $this->app->instance(LanguageModel::class, $model);
        config(['ai.limits.requests_per_day' => 1]);
        $payload = ['session_id' => $session->id, 'message' => 'Apa maksud paragraf ini?'];

        $this->actingAs($student);
        $this->postJson(route('reading.coach'), $payload)->assertStatus(503);
        $this->postJson(route('reading.coach'), $payload)->assertOk()->assertJson(['remaining_quota' => 0]);
        $this->postJson(route('reading.coach'), $payload)->assertStatus(429);
    }

    public function test_diagnostics_without_ai_only_states_the_data(): void
    {
        config(['services.gemini.api_key' => '', 'services.openrouter.api_key' => '']);
        [, $document] = $this->studentWithDocument();

        $this->actingAs($document->uploader)->postJson(route('teacher.reports.learning_diagnostics'))
            ->assertOk()->assertJson(['ai_generated' => false])->assertDontSee('Mayoritas siswa');
    }
}
