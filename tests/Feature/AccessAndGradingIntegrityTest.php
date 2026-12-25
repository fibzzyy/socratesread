<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentQuizQuestion;
use App\Models\ReadingSession;
use App\Models\StudentQuizAttempt;
use App\Models\StudentTeacherChallengeSubmission;
use App\Models\TeacherClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessAndGradingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function documentWithQuiz(string $school = 'SMAN 1 Jakarta'): Document
    {
        $document = $this->publishedDocument($school);
        for ($i = 1; $i <= 10; $i++) {
            DocumentQuizQuestion::query()->create([
                'document_id' => $document->id, 'sequence' => $i, 'question' => "Soal {$i}?", 'correct_answer' => 'A', 'explanation' => 'Karena A.',
                'options' => [['key' => 'A', 'text' => 'Ya'], ['key' => 'B', 'text' => 'Tidak'], ['key' => 'C', 'text' => 'Mungkin'], ['key' => 'D', 'text' => 'Entah']],
            ]);
        }

        return $document;
    }

    private function attempt(User $student, Document $document, array $attributes = []): StudentQuizAttempt
    {
        return StudentQuizAttempt::query()->create($attributes + [
            'user_id' => $student->id, 'document_id' => $document->id, 'mode' => 'timed_quiz',
            'status' => 'in_progress', 'total_questions' => 10, 'started_at' => now(),
        ]);
    }

    private function answers(Document $document, string $key = 'A'): array
    {
        return $document->quizQuestions()->pluck('id')->mapWithKeys(fn ($id) => [$id => $key])->all();
    }

    public function test_student_only_reaches_materials_from_joined_classes(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $mine = $this->documentWithQuiz();
        $other = $this->documentWithQuiz();
        $other->update(['title' => 'Materi Kelas Lain']);
        $this->enroll($student, $mine);
        $session = ReadingSession::query()->create(['user_id' => $student->id, 'document_id' => $other->id, 'status' => 'in_progress', 'started_at' => now()]);
        $attempt = $this->attempt($student, $other);

        $this->actingAs($student);
        $this->get(route('reading', ['document' => $mine->id]))->assertOk();
        $this->get(route('quiz.timed', ['document' => $mine->id]))->assertOk();

        $this->get(route('reading', ['document' => $other->id]))->assertNotFound();
        $this->post(route('reading.start', $other))->assertNotFound();
        $this->get(route('quiz.timed', ['document' => $other->id]))->assertNotFound();
        $this->get(route('challenge', ['session' => $session->id]))->assertNotFound();
        $this->get(route('student.teacher-challenges.show', $other))->assertNotFound();
        $this->postJson(route('student.teacher-challenges.submit', $other), ['answers' => []])->assertNotFound();
        $this->postJson(route('quiz.submit'), ['attempt_id' => $attempt->id, 'answers' => $this->answers($other)])->assertNotFound();
        $this->get(route('quiz.index'))->assertOk()->assertSee('Fotosintesis')->assertDontSee('Materi Kelas Lain');
    }

    public function test_class_grade_limits_access_to_matching_materials(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = $this->documentWithQuiz();
        $this->enroll($student, $document);
        TeacherClass::query()->update(['target_grade' => 10]);

        foreach (['all' => true, '10' => true, '11' => false] as $grade => $allowed) {
            $document->update(['target_grade' => (string) $grade]);
            $this->assertSame($allowed, $document->isAccessibleTo($student), "target_grade {$grade}");
        }
    }

    public function test_practice_stays_locked_until_the_timed_quiz_is_submitted(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = $this->documentWithQuiz();
        $this->enroll($student, $document);
        $practice = $this->attempt($student, $document, ['mode' => 'practice']);

        $this->actingAs($student)->get(route('quiz.practice', ['document' => $document->id]))
            ->assertRedirect(route('quiz.index'));
        $this->postJson(route('quiz.submit'), ['attempt_id' => $practice->id, 'answers' => $this->answers($document)])
            ->assertForbidden()->assertJsonMissingPath('feedback');

        $this->attempt($student, $document, ['status' => 'completed', 'score' => 40, 'completed_at' => now()]);
        $this->get(route('quiz.practice', ['document' => $document->id]))->assertOk();
    }

    public function test_reloading_the_quiz_does_not_reset_the_timer(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = $this->documentWithQuiz();
        $this->enroll($student, $document);

        $this->freezeTime();
        $this->actingAs($student)->get(route('quiz.timed', ['document' => $document->id]))->assertViewHas('quizSecondsLeft', 900);
        $this->travel(10)->minutes();
        $this->get(route('quiz.timed', ['document' => $document->id]))->assertViewHas('quizSecondsLeft', 300);
        $this->travel(10)->minutes();
        $this->get(route('quiz.timed', ['document' => $document->id]))->assertViewHas('quizSecondsLeft', 0);
    }

    public function test_late_submission_is_scored_from_answers_saved_before_the_deadline(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = $this->documentWithQuiz();
        $this->enroll($student, $document);
        $attempt = $this->attempt($student, $document);
        $draft = array_slice($this->answers($document), 0, 3, true);

        $this->actingAs($student)->postJson(route('quiz.draft'), ['attempt_id' => $attempt->id, 'answers' => $draft])->assertOk();
        $this->travel(3)->days();
        $this->postJson(route('quiz.draft'), ['attempt_id' => $attempt->id, 'answers' => $this->answers($document)])->assertStatus(409);
        $this->postJson(route('quiz.submit'), ['attempt_id' => $attempt->id, 'answers' => $this->answers($document)])
            ->assertOk()->assertJson(['late' => true, 'score' => 30]);
    }

    public function test_quiz_submit_accepts_blank_quiz_and_rejects_nested_answers(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $document = $this->documentWithQuiz();
        $this->enroll($student, $document);
        $attempt = $this->attempt($student, $document);

        $this->actingAs($student)->postJson(route('quiz.submit'), ['attempt_id' => $attempt->id, 'answers' => ['1' => ['A']]])->assertUnprocessable();
        $this->postJson(route('quiz.submit'), ['attempt_id' => $attempt->id, 'answers' => []])->assertOk()->assertJson(['score' => 0]);
    }

    public function test_ranking_only_lists_students_of_teachers_from_the_same_school(): void
    {
        $make = fn (string $name, string $school) => User::factory()->create([
            'name' => $name, 'role' => 'student', 'entry_grade' => 10, 'enrollment_year' => User::academicYear(), 'school_origin' => $school,
        ]);
        $me = $make('Siswa Saya', 'SMAN 1 Jakarta');
        $sameSchool = $make('Teman Sekolah', 'Diisi Asal');
        $otherSchool = $make('Siswa Bandung', 'SMAN 1 Jakarta');
        $intruder = $make('Orang Luar', 'SMAN 1 Jakarta');

        $this->enroll($me, $this->publishedDocument('SMAN 1 Jakarta'));
        $this->enroll($sameSchool, $this->publishedDocument(' sman 1 jakarta ', 'Kimia'));
        $this->enroll($otherSchool, $this->publishedDocument('SMAN 3 Bandung'));

        $this->actingAs($me)->get(route('achievements'))->assertOk()
            ->assertSee('Teman Sekolah')->assertDontSee('Siswa Bandung')->assertDontSee('Orang Luar');

        // Mengetik nama sekolah lain di profil tidak membuka daftar siswanya.
        $this->actingAs($intruder)->get(route('achievements'))->assertOk()->assertDontSee('Siswa Saya');
    }

    public function test_teacher_report_ignores_practice_scores_and_flags_fallback_grades(): void
    {
        $document = $this->documentWithQuiz();
        $student = User::factory()->create(['role' => 'student']);
        $this->enroll($student, $document);
        $teacher = User::query()->findOrFail($document->uploaded_by);
        $this->attempt($student, $document, ['status' => 'completed', 'score' => 40, 'completed_at' => now()]);
        $this->attempt($student, $document, ['mode' => 'practice', 'status' => 'completed', 'score' => 100, 'completed_at' => now()]);

        $quiz = $this->actingAs($teacher)->get(route('teacher.reports', ['type' => 'quiz']))->assertOk()->assertDontSee('Perlu ditinjau');
        $this->assertSame(40, $quiz->viewData('studentReports')[0]['scores'][$document->id]);

        // Tanpa AI (kunci dikosongkan di phpunit.xml) esai dinilai rumus cadangan.
        $challenge = $document->teacherChallenges()->create([
            'sequence' => 1, 'type' => 'essay', 'question' => 'Apa fungsi fotosintesis?', 'rubric' => 'Mengubah cahaya menjadi energi kimia.', 'difficulty' => 'medium',
        ]);
        $this->actingAs($student)->postJson(route('student.teacher-challenges.submit', $document), [
            'answers' => [$challenge->id => 'Tumbuhan memakai cahaya untuk membuat energi kimia yang disimpan sebagai makanan.'],
        ])->assertOk();

        $this->assertTrue(StudentTeacherChallengeSubmission::query()->firstOrFail()->needsReview());
        $this->actingAs($teacher)->get(route('teacher.reports', ['type' => 'teacher_challenge']))->assertOk()->assertSee('Perlu ditinjau');
        $this->get(route('teacher.reports', ['type' => 'combined']))->assertOk()->assertSee('Perlu ditinjau');
    }

    public function test_login_limit_is_per_account_so_a_shared_school_network_is_not_blocked(): void
    {
        foreach (range(1, 12) as $i) {
            $this->post('/login', ['email' => "siswa{$i}@example.test", 'password' => 'salah'])->assertStatus(302);
        }
        foreach (range(1, 6) as $i) {
            $this->post('/login', ['email' => 'target@example.test', 'password' => 'salah'])->assertStatus(302);
        }
        $this->post('/login', ['email' => ' TARGET@example.test', 'password' => 'salah'])->assertStatus(429);
    }
}
