<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocumentAiJob;
use App\Models\Document;
use App\Models\DocumentQuizQuestion;
use App\Models\TeacherClass;
use App\Models\User;
use App\Services\AI\DocumentAiProcessor;
use App\Services\PdfTextExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class EnterpriseUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_async_upload_returns_immediate_json_and_job_updates_progress(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $mockExtractor = Mockery::mock(PdfTextExtractor::class);
        $mockExtractor->shouldReceive('extract')
            ->andReturn([
                'text' => "BAB 1 TEORI ATOM\n\nAtom terdiri atas proton, elektron, dan neutron.\nStruktur atom telah berkembang dari model Dalton hingga mekanika kuantum.",
                'pages' => 3,
                'extracted_pages' => 3,
            ]);
        $this->app->instance(PdfTextExtractor::class, $mockExtractor);

        $file = UploadedFile::fake()->create('materi-atom.pdf', 80, 'application/pdf');

        $response = $this->actingAs($teacher)
            ->postJson(route('teacher.documents.store'), [
                'title' => 'Struktur Atom Kimia',
                'category' => 'Kimia',
                'target_grade' => '10',
                'page_scope' => 'all',
                'file' => $file,
                'async' => '1',
            ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'message',
            'document_id',
            'status_url',
            'process_url',
        ]);

        $docId = $response->json('document_id');
        $document = Document::findOrFail($docId);
        $this->assertSame('Struktur Atom Kimia', $document->title);
        $this->assertSame(false, (bool) $document->is_published);

        // Check processing-status endpoint
        $statusListResponse = $this->actingAs($teacher)
            ->getJson(route('teacher.documents.processing_status'));
        $statusListResponse->assertOk();
        $statusListResponse->assertJsonFragment(['id' => $docId]);

        // Process the background job
        ProcessDocumentAiJob::dispatchSync($document->id, $document->processing_options ?? []);

        $document->refresh();
        $this->assertSame('completed', $document->processing_status);
        $this->assertSame(100, $document->processing_progress);
        $this->assertCount(10, $document->quizQuestions);

        // Check individual status endpoint
        $statusResponse = $this->actingAs($teacher)
            ->getJson(route('teacher.documents.status', $document));
        $statusResponse->assertOk();
        $statusResponse->assertJson([
            'id' => $docId,
            'status' => 'completed',
            'progress' => 100,
            'is_completed' => true,
        ]);
    }

    public function test_teacher_can_toggle_publish_status(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $document = Document::query()->create([
            'uploaded_by' => $teacher->id,
            'title' => 'Geografi Litosfer',
            'category' => 'Geografi',
            'target_grade' => '10',
            'body' => 'Litosfer adalah lapisan batuan pembentuk kerak bumi.',
            'is_published' => false,
        ]);

        $response = $this->actingAs($teacher)
            ->patchJson(route('teacher.documents.toggle_publish', $document));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_published' => true,
        ]);

        $this->assertTrue((bool) $document->fresh()->is_published);

        // Toggle back to draft
        $response2 = $this->actingAs($teacher)
            ->patchJson(route('teacher.documents.toggle_publish', $document));

        $response2->assertOk();
        $response2->assertJson([
            'success' => true,
            'is_published' => false,
        ]);

        $this->assertFalse((bool) $document->fresh()->is_published);
    }

    public function test_teacher_can_edit_and_regenerate_single_quiz_question(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $document = Document::query()->create([
            'uploaded_by' => $teacher->id,
            'title' => 'Biologi Fotosintesis',
            'category' => 'Biologi',
            'target_grade' => '10',
            'body' => 'Fotosintesis adalah proses tumbuhan hijau membuat makanan menggunakan energi cahaya matahari.',
            'is_published' => true,
        ]);

        $quizQuestion = DocumentQuizQuestion::create([
            'document_id' => $document->id,
            'sequence' => 1,
            'question' => 'Apa sumber energi utama fotosintesis?',
            'options' => [
                ['key' => 'A', 'text' => 'Cahaya matahari'],
                ['key' => 'B', 'text' => 'Air tanah'],
                ['key' => 'C', 'text' => 'Oksigen bebas'],
                ['key' => 'D', 'text' => 'Glukosa'],
            ],
            'correct_answer' => 'A',
            'explanation' => 'Cahaya matahari menyediakan foton yang diserap klorofil.',
        ]);

        // Edit question
        $editResponse = $this->actingAs($teacher)
            ->patchJson(route('teacher.documents.quiz_questions.update', [$document, $quizQuestion]), [
                'question' => 'Zat apa yang dihasilkan utama dalam fotosintesis?',
                'options' => [
                    ['key' => 'A', 'text' => 'Glukosa dan oksigen'],
                    ['key' => 'B', 'text' => 'Karbon dioksida'],
                    ['key' => 'C', 'text' => 'Nitrogen bebas'],
                    ['key' => 'D', 'text' => 'Asam sulfat'],
                ],
                'correct_answer' => 'A',
                'explanation' => 'Reaksi fotosintesis menghasilkan C6H12O6 dan gas O2.',
            ]);

        $editResponse->assertOk();
        $editResponse->assertJson([
            'success' => true,
        ]);

        $quizQuestion->refresh();
        $this->assertSame('Zat apa yang dihasilkan utama dalam fotosintesis?', $quizQuestion->question);
        $this->assertSame('Glukosa dan oksigen', $quizQuestion->options[0]['text']);

        // Regenerate single question
        $regenResponse = $this->actingAs($teacher)
            ->postJson(route('teacher.documents.quiz_questions.regenerate', [$document, $quizQuestion]));

        $regenResponse->assertOk();
        $regenResponse->assertJsonStructure([
            'success',
            'message',
            'question' => ['id', 'question', 'options', 'correct_answer'],
        ]);
    }

    public function test_regex_sanitizer_excludes_academic_titles_and_metadata(): void
    {
        $processor = app(DocumentAiProcessor::class);

        $reflection = new \ReflectionClass($processor);
        $extractTerms = $reflection->getMethod('extractQuizKeyTerms');
        $extractTerms->setAccessible(true);

        $dirtySentences = [
            'Buku Biologi ditulis oleh Dr. Budi Santoso, M.Pd, Prof. Hendra, Ph.D, dan Siti Rahma, S.Pd.',
            'Kata Pengantar dan Daftar Pustaka diterbitkan oleh Penerbit Yudhistira halaman 12 dari 100.',
            'Materi utama: Klorofil menyerap cahaya matahari pada reaksi terang fotosintesis tumbuhan.',
        ];

        $terms = $extractTerms->invoke($processor, $dirtySentences);

        $this->assertNotEmpty($terms);
        foreach ($terms as $term) {
            $this->assertDoesNotMatchRegularExpression('/^(S\.Pd|M\.Pd|M\.Hum|Dr\.|Ph\.D|Prof\.|Kata Pengantar|Daftar Pustaka)$/i', $term);
        }
    }

    public function test_teacher_can_request_ai_learning_diagnostics(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = TeacherClass::create([
            'teacher_id' => $teacher->id,
            'name' => 'Kelas X Biologi',
            'join_code' => 'BIO10X',
            'target_grade' => '10',
            'is_active' => true,
        ]);

        $document = Document::query()->create([
            'uploaded_by' => $teacher->id,
            'title' => 'Ekosistem Pesisir',
            'category' => 'Biologi',
            'target_grade' => '10',
            'body' => 'Ekosistem mangrove dan pesisir menyerap karbon biru.',
            'is_published' => true,
        ]);

        $response = $this->actingAs($teacher)
            ->postJson(route('teacher.reports.learning_diagnostics'), [
                'class_id' => $class->id,
            ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'class_name',
            'category',
            'class_average',
            'pass_rate',
            'diagnostic',
        ]);
        $this->assertSame('Kelas X Biologi', $response->json('class_name'));
        $this->assertNotEmpty($response->json('diagnostic'));
    }
}
