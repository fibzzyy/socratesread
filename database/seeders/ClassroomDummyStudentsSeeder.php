<?php

namespace Database\Seeders;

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
use App\Services\AI\DocumentAiProcessor;
use Database\Seeders\Data\DemoDocumentBodies;
use Database\Seeders\Data\DemoDocumentQuestions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClassroomDummyStudentsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $today = $now->toDateString();
        $currentYear = User::academicYear();
        $hashedPassword = Hash::make('password123');

        // 1. Pastikan Guru Demo Budi Raharjo ada
        $teacher = User::firstOrCreate(
            ['email' => 'guru.demo@socratesread.id'],
            [
                'name' => 'Budi Raharjo, M.Pd.',
                'password' => $hashedPassword,
                'role' => 'teacher',
                'school_origin' => 'SMA Negeri 1 Jakarta',
                'nip_nuptk' => '198503152010011002',
                'teacher_identifier_type' => 'nuptk',
                'email_verified_at' => $now,
            ]
        );

        // 2. Pastikan 5 kelas aktif demo ada
        $classSpecs = [
            ['name' => 'Matematika', 'target_grade' => 10, 'join_code' => 'HCHQ7OHW'],
            ['name' => 'Bahasa Inggris', 'target_grade' => null, 'join_code' => 'G5EDY07M'],
            ['name' => 'IPA', 'target_grade' => 10, 'join_code' => 'IPA10DEM'],
            ['name' => 'IPS / Sejarah', 'target_grade' => null, 'join_code' => 'IPS10DEM'],
            ['name' => 'Bahasa Indonesia', 'target_grade' => null, 'join_code' => 'BIN10DEM'],
        ];

        $existingClasses = TeacherClass::query()
            ->where('teacher_id', $teacher->id)
            ->get()
            ->keyBy('name');

        $classes = [];
        foreach ($classSpecs as $spec) {
            $classes[$spec['name']] = $existingClasses->get($spec['name']) ?? TeacherClass::query()->create([
                'teacher_id' => $teacher->id,
                'name' => $spec['name'],
                'target_grade' => $spec['target_grade'],
                'join_code' => $spec['join_code'],
                'is_active' => true,
            ]);
        }

        // 3. Seed 8 materi lengkap + batch upsert Socratic Questions, Quiz, dan Teacher Challenges
        $processor = app(DocumentAiProcessor::class);
        $curatedQuestions = DemoDocumentQuestions::all();
        $demoSpecs = $this->demoDocuments();

        $existingDocs = Document::query()
            ->where('uploaded_by', $teacher->id)
            ->whereIn('title', array_column($demoSpecs, 'title'))
            ->get()
            ->keyBy('title');

        $documents = [];
        $questionRows = [];
        $quizRows = [];

        foreach ($demoSpecs as $spec) {
            $body = implode("\n\n", $spec['paragraphs']);
            $existing = $existingDocs->get($spec['title']);

            if ($existing) {
                $existing->update([
                    'category' => $spec['category'],
                    'target_grade' => $spec['target_grade'],
                    'excerpt' => $spec['excerpt'],
                    'body' => $body,
                    'estimated_minutes' => $spec['estimated_minutes'],
                    'is_published' => true,
                ]);
                $document = $existing;
            } else {
                $document = Document::query()->create([
                    'uploaded_by' => $teacher->id,
                    'title' => $spec['title'],
                    'category' => $spec['category'],
                    'target_grade' => $spec['target_grade'],
                    'excerpt' => $spec['excerpt'],
                    'body' => $body,
                    'estimated_minutes' => $spec['estimated_minutes'],
                    'is_published' => true,
                ]);
            }

            $aiData = $curatedQuestions[$spec['key']]
                ?? $processor->processWithHeuristics($document->body, $document->title, $document->category);

            foreach ($aiData['questions'] as $q) {
                $questionRows[] = [
                    'document_id' => $document->id,
                    'sequence' => $q['sequence'],
                    'skill' => $q['skill'],
                    'prompt' => $q['prompt'],
                    'context' => $q['context'] ?? null,
                    'hint' => $q['hint'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($aiData['quiz_questions'] as $qz) {
                $quizRows[] = [
                    'document_id' => $document->id,
                    'sequence' => $qz['sequence'],
                    'question' => $qz['question'],
                    'options' => json_encode($qz['options'], JSON_UNESCAPED_UNICODE),
                    'correct_answer' => $qz['correct_answer'],
                    'explanation' => $qz['explanation'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $documents[$spec['key']] = $document;
        }

        SocraticQuestion::query()->upsert(
            $questionRows,
            ['document_id', 'sequence'],
            ['skill', 'prompt', 'context', 'hint', 'updated_at']
        );

        DocumentQuizQuestion::query()->upsert(
            $quizRows,
            ['document_id', 'sequence'],
            ['question', 'options', 'correct_answer', 'explanation', 'updated_at']
        );

        // Batch sync Teacher Challenges (tidak memakai unique index di skema, jadi cek map existing)
        $docIds = array_map(fn (Document $d) => $d->id, $documents);
        $existingTc = TeacherChallenge::query()
            ->whereIn('document_id', $docIds)
            ->get()
            ->keyBy(fn (TeacherChallenge $tc) => $tc->document_id.':'.$tc->sequence);

        $tcInsertRows = [];
        foreach ($demoSpecs as $spec) {
            $docId = $documents[$spec['key']]->id;
            foreach ($spec['teacher_challenges'] as $idx => $tc) {
                $seq = $idx + 1;
                $payload = [
                    'type' => $tc['type'],
                    'question' => $tc['question'],
                    'context' => $tc['context'] ?? null,
                    'options' => isset($tc['options']) ? json_encode($tc['options'], JSON_UNESCAPED_UNICODE) : null,
                    'correct_answer' => $tc['correct_answer'] ?? null,
                    'rubric' => $tc['rubric'] ?? null,
                    'reference_excerpt' => $tc['reference_excerpt'] ?? null,
                    'difficulty' => $tc['difficulty'],
                    'difficulty_weight' => TeacherChallenge::weightForDifficulty($tc['difficulty']),
                    'updated_at' => $now,
                ];

                $found = $existingTc->get($docId.':'.$seq);
                if ($found) {
                    $found->update([
                        'type' => $tc['type'],
                        'question' => $tc['question'],
                        'context' => $tc['context'] ?? null,
                        'options' => $tc['options'] ?? null,
                        'correct_answer' => $tc['correct_answer'] ?? null,
                        'rubric' => $tc['rubric'] ?? null,
                        'reference_excerpt' => $tc['reference_excerpt'] ?? null,
                        'difficulty' => $tc['difficulty'],
                        'difficulty_weight' => $payload['difficulty_weight'],
                    ]);
                } else {
                    $tcInsertRows[] = array_merge($payload, [
                        'document_id' => $docId,
                        'sequence' => $seq,
                        'created_at' => $now,
                    ]);
                }
            }
        }
        if ($tcInsertRows !== []) {
            TeacherChallenge::query()->insert($tcInsertRows);
        }

        // 4. Pastikan Akun Demo Siswa (Aulia Pratama) + 15 siswa dummy ada via batch upsert
        $studentsData = [
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmad.fauzi@socratesread.id', 'nisn' => '0089100001', 'xp' => 380, 'progress_mtk' => 100, 'progress_inggris' => 85, 'progress_ipa' => 100, 'progress_ips' => 90],
            ['name' => 'Siti Nurhaliza', 'email' => 'siti.nurhaliza@socratesread.id', 'nisn' => '0089100002', 'xp' => 340, 'progress_mtk' => 100, 'progress_inggris' => 100, 'progress_ipa' => 85, 'progress_ips' => 100],
            ['name' => 'Muhammad Rizky Pratama', 'email' => 'rizky.pratama@socratesread.id', 'nisn' => '0089100003', 'xp' => 310, 'progress_mtk' => 90, 'progress_inggris' => 75, 'progress_ipa' => 80, 'progress_ips' => 70],
            ['name' => 'Annisa Rahmawati', 'email' => 'annisa.rahmawati@socratesread.id', 'nisn' => '0089100004', 'xp' => 290, 'progress_mtk' => 80, 'progress_inggris' => 90, 'progress_ipa' => 100, 'progress_ips' => 75],
            ['name' => 'Dimas Arya Prasetyo', 'email' => 'dimas.prasetyo@socratesread.id', 'nisn' => '0089100005', 'xp' => 260, 'progress_mtk' => 100, 'progress_inggris' => 60, 'progress_ipa' => 70, 'progress_ips' => 65],
            ['name' => 'Nabila Syahrani', 'email' => 'nabila.syahrani@socratesread.id', 'nisn' => '0089100006', 'xp' => 240, 'progress_mtk' => 75, 'progress_inggris' => 80, 'progress_ipa' => 60, 'progress_ips' => 100],
            ['name' => 'Kevin Sanjaya Putra', 'email' => 'kevin.sanjaya@socratesread.id', 'nisn' => '0089100007', 'xp' => 220, 'progress_mtk' => 70, 'progress_inggris' => 50, 'progress_ipa' => 90, 'progress_ips' => 55],
            ['name' => 'Dwi Lestari Wulandari', 'email' => 'dwi.lestari@socratesread.id', 'nisn' => '0089100008', 'xp' => 200, 'progress_mtk' => 60, 'progress_inggris' => 70, 'progress_ipa' => 50, 'progress_ips' => 80],
            ['name' => 'Rian Hidayatullah', 'email' => 'rian.hidayat@socratesread.id', 'nisn' => '0089100009', 'xp' => 180, 'progress_mtk' => 85, 'progress_inggris' => 40, 'progress_ipa' => 65, 'progress_ips' => 50],
            ['name' => 'Tiara Maharani', 'email' => 'tiara.maharani@socratesread.id', 'nisn' => '0089100010', 'xp' => 160, 'progress_mtk' => 50, 'progress_inggris' => 65, 'progress_ipa' => 75, 'progress_ips' => 45],
            ['name' => 'Fajar Nugraha', 'email' => 'fajar.nugraha@socratesread.id', 'nisn' => '0089100011', 'xp' => 140, 'progress_mtk' => 45, 'progress_inggris' => 50, 'progress_ipa' => 40, 'progress_ips' => 60],
            ['name' => 'Putri Cantika Dewi', 'email' => 'putri.cantika@socratesread.id', 'nisn' => '0089100012', 'xp' => 120, 'progress_mtk' => 40, 'progress_inggris' => 60, 'progress_ipa' => 55, 'progress_ips' => 35],
            ['name' => 'Bagas Aditya', 'email' => 'bagas.aditya@socratesread.id', 'nisn' => '0089100013', 'xp' => 100, 'progress_mtk' => 30, 'progress_inggris' => 40, 'progress_ipa' => 35, 'progress_ips' => 40],
            ['name' => 'Maya Anggraini', 'email' => 'maya.anggraini@socratesread.id', 'nisn' => '0089100014', 'xp' => 80, 'progress_mtk' => 25, 'progress_inggris' => 30, 'progress_ipa' => 30, 'progress_ips' => 25],
            ['name' => 'Rendy Ardiansyah', 'email' => 'rendy.ardiansyah@socratesread.id', 'nisn' => '0089100015', 'xp' => 60, 'progress_mtk' => 20, 'progress_inggris' => 20, 'progress_ipa' => 25, 'progress_ips' => 20],
        ];

        $userRows = [[
            'name' => 'Aulia Pratama',
            'email' => 'siswa.demo@socratesread.id',
            'password' => $hashedPassword,
            'role' => 'student',
            'school_origin' => 'SMA Negeri 1 Jakarta',
            'nisn' => '0081234567',
            'entry_grade' => 10,
            'enrollment_year' => $currentYear,
            'graduation_year' => $currentYear + 2,
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]];

        foreach ($studentsData as $s) {
            $userRows[] = [
                'name' => $s['name'],
                'email' => $s['email'],
                'password' => $hashedPassword,
                'role' => 'student',
                'school_origin' => 'SMA Negeri 1 Jakarta',
                'nisn' => $s['nisn'],
                'entry_grade' => 10,
                'enrollment_year' => $currentYear,
                'graduation_year' => $currentYear + 2,
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        User::query()->upsert(
            $userRows,
            ['email'],
            ['name', 'role', 'school_origin', 'nisn', 'entry_grade', 'enrollment_year', 'graduation_year', 'email_verified_at', 'updated_at']
        );

        $allStudentEmails = array_column($userRows, 'email');
        $studentsByEmail = User::query()
            ->whereIn('email', $allStudentEmails)
            ->get()
            ->keyBy('email');

        $demoStudent = $studentsByEmail->get('siswa.demo@socratesread.id');

        // 5. Batch upsert keanggotaan ke seluruh 5 kelas
        $membershipRows = [];
        $classList = array_values($classes);
        foreach ($studentsByEmail->values() as $uIdx => $studentUser) {
            foreach ($classList as $cIdx => $classroom) {
                $membershipRows[] = [
                    'classroom_id' => $classroom->id,
                    'student_id' => $studentUser->id,
                    'joined_at' => $now->copy()->subDays(10 - (($uIdx + $cIdx) % 5)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('classroom_memberships')->upsert(
            $membershipRows,
            ['classroom_id', 'student_id'],
            ['joined_at', 'updated_at']
        );

        // 6. Batch sync reading_sessions
        $docMtk = $documents['mtk_pola'];
        $docInggris = $documents['inggris_bias'];
        $docIpa = $documents['ipa_ekosistem'];
        $docIps = $documents['ips_rempah'];
        $docIndo = $documents['indo_argumentasi'];

        $desiredSessions = [
            [
                'user_id' => $demoStudent->id,
                'document_id' => $docInggris->id,
                'status' => 'completed',
                'progress_percent' => 100,
                'started_at' => $now->copy()->subHours(6),
                'completed_at' => $now->copy()->subHours(4),
            ],
            [
                'user_id' => $demoStudent->id,
                'document_id' => $docMtk->id,
                'status' => 'in_progress',
                'progress_percent' => 65,
                'started_at' => $now->copy()->subHours(2),
                'completed_at' => null,
            ],
            [
                'user_id' => $demoStudent->id,
                'document_id' => $docIpa->id,
                'status' => 'in_progress',
                'progress_percent' => 45,
                'started_at' => $now->copy()->subHour(),
                'completed_at' => null,
            ],
        ];

        foreach ($studentsData as $idx => $s) {
            $student = $studentsByEmail->get($s['email']);
            $mtkStatus = $s['progress_mtk'] >= 100 ? 'completed' : 'in_progress';
            $inggrisStatus = $s['progress_inggris'] >= 100 ? 'completed' : 'in_progress';
            $ipaStatus = $s['progress_ipa'] >= 100 ? 'completed' : 'in_progress';
            $ipsStatus = $s['progress_ips'] >= 100 ? 'completed' : 'in_progress';

            $desiredSessions[] = [
                'user_id' => $student->id,
                'document_id' => $docMtk->id,
                'status' => $mtkStatus,
                'progress_percent' => $s['progress_mtk'],
                'started_at' => $now->copy()->subDays(3)->addHours($idx),
                'completed_at' => $mtkStatus === 'completed' ? $now->copy()->subDays(2)->addHours($idx) : null,
            ];
            $desiredSessions[] = [
                'user_id' => $student->id,
                'document_id' => $docInggris->id,
                'status' => $inggrisStatus,
                'progress_percent' => $s['progress_inggris'],
                'started_at' => $now->copy()->subDays(2)->addHours($idx),
                'completed_at' => $inggrisStatus === 'completed' ? $now->copy()->subDay()->addHours($idx) : null,
            ];
            $desiredSessions[] = [
                'user_id' => $student->id,
                'document_id' => $docIpa->id,
                'status' => $ipaStatus,
                'progress_percent' => $s['progress_ipa'],
                'started_at' => $now->copy()->subDays(2)->addHours($idx),
                'completed_at' => $ipaStatus === 'completed' ? $now->copy()->subDay()->addHours($idx) : null,
            ];
            $desiredSessions[] = [
                'user_id' => $student->id,
                'document_id' => $docIps->id,
                'status' => $ipsStatus,
                'progress_percent' => $s['progress_ips'],
                'started_at' => $now->copy()->subDay()->addHours($idx),
                'completed_at' => $ipsStatus === 'completed' ? $now->copy()->subHours(10)->addMinutes($idx * 10) : null,
            ];
            if ($idx < 6) {
                $indoProgress = $idx < 2 ? 100 : 70;
                $indoStatus = $indoProgress >= 100 ? 'completed' : 'in_progress';
                $desiredSessions[] = [
                    'user_id' => $student->id,
                    'document_id' => $docIndo->id,
                    'status' => $indoStatus,
                    'progress_percent' => $indoProgress,
                    'started_at' => $now->copy()->subDay()->addHours($idx),
                    'completed_at' => $indoStatus === 'completed' ? $now->copy()->subHours(6) : null,
                ];
            }
        }

        $allStudentIds = $studentsByEmail->pluck('id')->all();
        $existingSessions = ReadingSession::query()
            ->whereIn('user_id', $allStudentIds)
            ->whereIn('document_id', $docIds)
            ->get()
            ->keyBy(fn (ReadingSession $rs) => $rs->user_id.':'.$rs->document_id);

        $sessionInsertRows = [];
        foreach ($desiredSessions as $row) {
            $key = $row['user_id'].':'.$row['document_id'];
            if (! $existingSessions->has($key)) {
                $sessionInsertRows[] = array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
        if ($sessionInsertRows !== []) {
            ReadingSession::query()->insert($sessionInsertRows);
        }

        $sessionsByKey = ReadingSession::query()
            ->whereIn('user_id', $allStudentIds)
            ->whereIn('document_id', $docIds)
            ->get()
            ->keyBy(fn (ReadingSession $rs) => $rs->user_id.':'.$rs->document_id);

        $demoCompletedSession = $sessionsByKey->get($demoStudent->id.':'.$docInggris->id);
        $demoCompletedSession->update([
            'status' => 'completed',
            'progress_percent' => 100,
            'started_at' => $now->copy()->subHours(6),
            'completed_at' => $now->copy()->subHours(4),
        ]);

        // 7. Batch upsert StudentAnswer untuk sesi selesai akun demo siswa
        $completedQuestions = SocraticQuestion::query()
            ->where('document_id', $docInggris->id)
            ->orderBy('sequence')
            ->get();

        $evalJson = json_encode([
            'score' => 86,
            'understanding_level' => 'Mahir',
            'feedback' => 'Jawabanmu sudah merujuk langsung pada bukti teks dan menjelaskan alasannya secara runtut.',
            'missing_concepts' => [],
            'improvement_hint' => '',
        ], JSON_UNESCAPED_UNICODE);

        $answerRows = [];
        foreach ($completedQuestions as $question) {
            $answerRows[] = [
                'reading_session_id' => $demoCompletedSession->id,
                'socratic_question_id' => $question->id,
                'answer_text' => $question->hint ?: 'Berdasarkan teks bacaan, pembaca kritis perlu membedakan fakta terverifikasi dari opini penulis dengan mencermati pilihan kata dan nada argumennya.',
                'score' => 86,
                'understanding_level' => 'Mahir',
                'evaluation' => $evalJson,
                'evaluated_at' => $now->copy()->subHours(4),
                'answered_at' => $now->copy()->subHours(4),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        StudentAnswer::query()->upsert(
            $answerRows,
            ['reading_session_id', 'socratic_question_id'],
            ['answer_text', 'score', 'understanding_level', 'evaluation', 'evaluated_at', 'answered_at', 'updated_at']
        );

        // 8. Batch upsert LearningActivity untuk demo siswa & 15 siswa dummy
        $activityRows = [
            [
                'reading_session_id' => $demoCompletedSession->id,
                'event_type' => 'reading_completed',
                'user_id' => $demoStudent->id,
                'document_id' => $docInggris->id,
                'xp_awarded' => 10,
                'summary' => 'Menyelesaikan bacaan',
                'activity_date' => $today,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'reading_session_id' => $demoCompletedSession->id,
                'event_type' => 'challenge_completed',
                'user_id' => $demoStudent->id,
                'document_id' => $docInggris->id,
                'xp_awarded' => 20,
                'summary' => 'Menyelesaikan Socratic Challenge',
                'activity_date' => $today,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'reading_session_id' => $demoCompletedSession->id,
                'event_type' => 'quiz_timed_quiz',
                'user_id' => $demoStudent->id,
                'document_id' => $docInggris->id,
                'xp_awarded' => 25,
                'summary' => 'Menyelesaikan Kuis Timer Pilihan Ganda (Skor 80/100)',
                'activity_date' => $today,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $twoDaysAgo = $now->copy()->subDays(2)->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        foreach ($studentsData as $s) {
            $student = $studentsByEmail->get($s['email']);
            $sessionMtk = $sessionsByKey->get($student->id.':'.$docMtk->id);
            $sessionInggris = $sessionsByKey->get($student->id.':'.$docInggris->id);
            $sessionIpa = $sessionsByKey->get($student->id.':'.$docIpa->id);

            $xpPart1 = (int) round($s['xp'] * 0.5);
            $xpPart2 = (int) round($s['xp'] * 0.3);
            $xpPart3 = $s['xp'] - $xpPart1 - $xpPart2;

            if ($xpPart1 > 0 && $sessionMtk) {
                $activityRows[] = [
                    'reading_session_id' => $sessionMtk->id,
                    'event_type' => 'reading_completed',
                    'user_id' => $student->id,
                    'document_id' => $docMtk->id,
                    'xp_awarded' => $xpPart1,
                    'summary' => "Menyelesaikan pemahaman {$docMtk->title}",
                    'activity_date' => $twoDaysAgo,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($xpPart2 > 0 && $sessionInggris) {
                $activityRows[] = [
                    'reading_session_id' => $sessionInggris->id,
                    'event_type' => 'challenge_completed',
                    'user_id' => $student->id,
                    'document_id' => $docInggris->id,
                    'xp_awarded' => $xpPart2,
                    'summary' => "Menuntaskan tantangan {$docInggris->title}",
                    'activity_date' => $yesterday,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($xpPart3 > 0 && $sessionIpa) {
                $activityRows[] = [
                    'reading_session_id' => $sessionIpa->id,
                    'event_type' => 'reading_completed',
                    'user_id' => $student->id,
                    'document_id' => $docIpa->id,
                    'xp_awarded' => $xpPart3,
                    'summary' => "Mempelajari {$docIpa->title}",
                    'activity_date' => $yesterday,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        LearningActivity::query()->upsert(
            $activityRows,
            ['reading_session_id', 'event_type'],
            ['user_id', 'document_id', 'xp_awarded', 'summary', 'activity_date', 'updated_at']
        );

        // 9. Pastikan akun demo siswa punya 1 kuis Tantangan Socrates selesai untuk uji Ulangi Tantangan
        $inggrisQuizQuestions = DocumentQuizQuestion::query()
            ->where('document_id', $docInggris->id)
            ->orderBy('sequence')
            ->get();

        $sampleQuizAnswers = [];
        foreach ($inggrisQuizQuestions as $qIdx => $qq) {
            $sampleQuizAnswers[(string) $qq->id] = $qIdx === 0 ? 'B' : $qq->correct_answer;
        }
        $totalQuizCount = max(1, $inggrisQuizQuestions->count());
        $correctQuizCount = max(0, $totalQuizCount - 1);
        $quizScore = (int) round(($correctQuizCount / $totalQuizCount) * 100);

        StudentQuizAttempt::query()->firstOrCreate(
            [
                'user_id' => $demoStudent->id,
                'document_id' => $docInggris->id,
                'mode' => 'timed_quiz',
            ],
            [
                'score' => $quizScore,
                'xp_awarded' => 25,
                'correct_count' => $correctQuizCount,
                'total_questions' => $totalQuizCount,
                'answers' => $sampleQuizAnswers,
                'status' => 'completed',
                'time_spent_seconds' => 135,
                'started_at' => $now->copy()->subHours(5),
                'completed_at' => $now->copy()->subHours(4),
            ]
        );
    }

    private function demoDocuments(): array
    {
        $bodies = DemoDocumentBodies::all();

        return [
            [
                'key' => 'mtk_pola',
                'title' => 'Pola Bilangan dan Logika Deduktif',
                'category' => 'Matematika',
                'target_grade' => '10',
                'estimated_minutes' => 7,
                'excerpt' => 'Mengenal bagaimana pola barisan aritmetika, barisan geometri, abstraksi rumus suku ke-n, dan logika deduktif bekerja pada masalah nyata.',
                'paragraphs' => $bodies['mtk_pola'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Apa ciri utama yang membedakan barisan aritmetika dari barisan geometri?',
                        'options' => [
                            'A' => 'Barisan aritmetika memiliki selisih antar suku yang tetap, sedangkan geometri memiliki rasio tetap.',
                            'B' => 'Barisan aritmetika selalu menurun, sedangkan barisan geometri selalu meningkat.',
                            'C' => 'Barisan aritmetika hanya menggunakan bilangan bulat ganjil.',
                            'D' => 'Barisan geometri tidak dapat dirumuskan untuk suku ke-n.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa abstraksi matematis dibutuhkan saat mempelajari pola bilangan?',
                        'options' => [
                            'A' => 'Agar kita dapat menghafal semua angka secara manual tanpa pola.',
                            'B' => 'Untuk merumuskan aturan umum suku ke-n dari contoh-contoh khusus.',
                            'C' => 'Supaya perhitungan tidak perlu memperhatikan data awal.',
                            'D' => 'Untuk menggantikan seluruh proses logika deduktif dengan tebakan.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'hard',
                        'question' => 'Jelaskan contoh penerapan penalaran deduktif pola bilangan dalam masalah sehari-hari!',
                        'rubric' => 'Menjelaskan keterkaitan antara aturan umum suku ke-n dan contoh nyata seperti tabungan berkala, anggaran, atau prediksi pertumbuhan.',
                        'reference_excerpt' => 'Penalaran deduktif ini sangat berguna saat menyelesaikan masalah nyata, seperti memprediksi pertumbuhan populasi, menyusun anggaran berkala, atau menganalisis data statistik.',
                    ],
                ],
            ],
            [
                'key' => 'mtk_eksponen',
                'title' => 'Fungsi Eksponen dan Pertumbuhan Data',
                'category' => 'Matematika',
                'target_grade' => '10',
                'estimated_minutes' => 8,
                'excerpt' => 'Memahami perbedaan pertumbuhan linear dan eksponensial dalam fenomena teknologi, keuangan, serta sains.',
                'paragraphs' => $bodies['mtk_eksponen'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Pada fungsi eksponen f(x) = a * b^x, apa yang terjadi jika nilai basis berada di antara 0 dan 1 (0 < b < 1)?',
                        'options' => [
                            'A' => 'Fungsi mengalami peluruhan atau penurunan nilai secara bertahap.',
                            'B' => 'Grafik berubah menjadi garis lurus mendatar tanpa perubahan.',
                            'C' => 'Nilai fungsi selalu melonjak dua kali lipat setiap satuan waktu.',
                            'D' => 'Nilai awal a otomatis menjadi nol.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa pertumbuhan eksponensial sering menghasilkan perkiraan yang jauh berbeda dibanding pertumbuhan linear?',
                        'options' => [
                            'A' => 'Karena pertumbuhan eksponensial hanya berlaku pada angka negatif.',
                            'B' => 'Karena pertambahannya bergantung pada nilai saat itu melalui faktor pengali tetap.',
                            'C' => 'Karena pertumbuhan linear tidak memiliki titik awal.',
                            'D' => 'Karena fungsi eksponen tidak memiliki grafik.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa literasi terhadap fungsi eksponen membantu kita mengevaluasi grafik berita atau proyeksi keuangan?',
                        'rubric' => 'Menguraikan pemahaman skala grafik, dampak faktor pengganda (seperti bunga majemuk atau penyebaran data), dan mencegah salah tafsir tren linear.',
                        'reference_excerpt' => 'Dengan memahami sifat grafik dan basis fungsi eksponen, siswa dapat membaca proyeksi data secara kritis dan tidak mudah terkecoh oleh grafik berskala tidak merata.',
                    ],
                ],
            ],
            [
                'key' => 'inggris_bias',
                'title' => 'Critical Reading and Author Bias',
                'category' => 'Bahasa Inggris',
                'target_grade' => 'all',
                'estimated_minutes' => 8,
                'excerpt' => 'Understanding how writers convey opinions, use rhetorical choices, and how critical readers detect bias in informational texts.',
                'paragraphs' => $bodies['inggris_bias'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'What helps critical readers separate verified facts from subjective opinions in an English text?',
                        'options' => [
                            'A' => 'Identifying word connotations, tone, and supporting evidence.',
                            'B' => 'Translating every sentence word-by-word without checking context.',
                            'C' => 'Skipping the introduction and reading only the final word.',
                            'D' => 'Accepting every published statistic without checking sources.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'How does selective evidence indicate potential author bias?',
                        'options' => [
                            'A' => 'It includes both supporting and opposing viewpoints equally.',
                            'B' => 'It highlights data favoring one side while leaving out counterarguments.',
                            'C' => 'It uses neutral dictionary definitions in every paragraph.',
                            'D' => 'It lists full citations for every scientific claim.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'medium',
                        'question' => 'Why is critical reading more effective than literal translation when evaluating international news?',
                        'rubric' => 'Explains how tone, word connotation, and selective evidence shape meaning beyond literal vocabulary.',
                        'reference_excerpt' => 'By identifying word connotations and tone, students can distinguish between verified facts and subjective opinions.',
                    ],
                ],
            ],
            [
                'key' => 'inggris_argument',
                'title' => 'Argumentative Essays and Logical Fallacies',
                'category' => 'Bahasa Inggris',
                'target_grade' => 'all',
                'estimated_minutes' => 8,
                'excerpt' => 'Evaluating thesis claims, counterarguments, and spotting common reasoning flaws such as strawman and hasty generalization.',
                'paragraphs' => $bodies['inggris_argument'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Which logical fallacy occurs when someone misrepresents an opponent stance to make it easier to criticize?',
                        'options' => [
                            'A' => 'Strawman fallacy',
                            'B' => 'Peer review',
                            'C' => 'Thesis statement',
                            'D' => 'Direct citation',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Why should an argumentative essay include a counterargument?',
                        'options' => [
                            'A' => 'To confuse the reader about the main thesis.',
                            'B' => 'To show depth of thought by addressing alternative viewpoints fairly.',
                            'C' => 'To replace all empirical data with personal attacks.',
                            'D' => 'To make the conclusion unnecessary.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'hard',
                        'question' => 'Explain the difference between hasty generalization and ad hominem attacks in persuasive writing.',
                        'rubric' => 'Distinguishes drawing broad conclusions from tiny samples (hasty generalization) vs attacking a person instead of their claim (ad hominem).',
                        'reference_excerpt' => 'For example, hasty generalization draws a sweeping conclusion from only one or two isolated cases. Ad hominem attacks similarly shift focus away from the argument itself toward personal traits.',
                    ],
                ],
            ],
            [
                'key' => 'ipa_ekosistem',
                'title' => 'Ekosistem, Jaring Makanan, dan Keseimbangan Alam',
                'category' => 'IPA',
                'target_grade' => '10',
                'estimated_minutes' => 8,
                'excerpt' => 'Mempelajari aliran energi antar tingkat trofik, peran dekomposer, serta dampak hilangnya satu spesies kunci terhadap ekosistem.',
                'paragraphs' => $bodies['ipa_ekosistem'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Mengapa peran dekomposer sangat penting dalam menjaga keberlanjutan ekosistem?',
                        'options' => [
                            'A' => 'Mengurai sisa materi organik menjadi nutrien yang kembali diserap produsen.',
                            'B' => 'Menghasilkan cahaya matahari buatan bagi konsumen puncak.',
                            'C' => 'Menghentikan proses fotosintesis pada tumbuhan hijau.',
                            'D' => 'Menghilangkan seluruh komponen abiotik dari lingkungan.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Apa penyebab hanya sebagian kecil energi yang berpindah ke tingkat trofik lebih tinggi?',
                        'options' => [
                            'A' => 'Karena produsen tidak pernah menyerap energi matahari.',
                            'B' => 'Sebagian besar energi dipakai untuk metabolisme dan dilepaskan sebagai panas.',
                            'C' => 'Karena jaring makanan tidak memiliki konsumen tingkat satu.',
                            'D' => 'Karena energi dapat diciptakan dari ketiadaan oleh herbivora.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'hard',
                        'question' => 'Bagaimana hilangnya predator puncak memengaruhi populasi herbivora dan tumbuhan di suatu ekosistem?',
                        'rubric' => 'Menjelaskan efek berantai (trophic cascade): hilangnya predator meningkatkan populasi herbivora secara tak terkendali sehingga konsumsi produsen meningkat tajam.',
                        'reference_excerpt' => 'Ketika satu spesies kunci hilang akibat perburuan atau kerusakan habitat, ketidakseimbangan trofik dapat memicu ledakan populasi hama maupun kelangkaan spesies lain secara berantai.',
                    ],
                ],
            ],
            [
                'key' => 'ipa_energi',
                'title' => 'Energi Terbarukan dan Transisi Listrik Bersih',
                'category' => 'IPA',
                'target_grade' => '10',
                'estimated_minutes' => 9,
                'excerpt' => 'Mengulas prinsip kerja pembangkit surya, angin, dan panas bumi beserta tantangan penyimpanan energi pada jaringan listrik modern.',
                'paragraphs' => $bodies['ipa_energi'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Apa keunggulan utama pembangkit listrik panas bumi dibandingkan panel surya dalam hal pasokan daya?',
                        'options' => [
                            'A' => 'Pasokannya stabil sepanjang hari tanpa bergantung pada kondisi cuaca.',
                            'B' => 'Hanya dapat beroperasi pada siang hari ketika matahari terik.',
                            'C' => 'Menggunakan batu bara sebagai bahan bakar utama.',
                            'D' => 'Tidak memerlukan turbin maupun generator sama sekali.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa baterai penyimpan dan smart grid dibutuhkan dalam pemanfaatan energi surya dan angin?',
                        'options' => [
                            'A' => 'Untuk mempercepat pembakaran bahan bakar fosil.',
                            'B' => 'Untuk mengatasi sifat intermiten produksi listrik yang bergantung pada cuaca dan waktu.',
                            'C' => 'Agar panel surya tidak perlu menerima cahaya matahari.',
                            'D' => 'Untuk meningkatkan emisi karbon di atmosfer.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'medium',
                        'question' => 'Bandingkan cara kerja panel surya fotovoltaik dan turbin angin dalam menghasilkan energi listrik!',
                        'rubric' => 'Membandingkan konversi foton via efek fotovoltaik semikonduktor (surya) vs konversi energi kinetik angin memutar generator (angin).',
                        'reference_excerpt' => 'Panel fotovoltaik mengubah energi foton matahari langsung menjadi arus listrik searah melalui efek fotovoltaik pada semikonduktor silikon, sementara turbin angin memanfaatkan energi kinetik udara untuk memutar generator.',
                    ],
                ],
            ],
            [
                'key' => 'ips_rempah',
                'title' => 'Jalur Rempah Nusantara dan Perdagangan Global',
                'category' => 'IPS / Sejarah',
                'target_grade' => 'all',
                'estimated_minutes' => 8,
                'excerpt' => 'Menelusuri peran kepulauan Nusantara dalam jejaring perdagangan maritim dunia, pertukaran budaya, dan dinamika geopolitik masa lampau.',
                'paragraphs' => $bodies['ips_rempah'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Bagaimana pola angin muson memengaruhi pertumbuhan kota pelabuhan di Nusantara?',
                        'options' => [
                            'A' => 'Membuat kapal dagang singgah lebih lama sehingga mendorong pertukaran barang dan budaya.',
                            'B' => 'Menghalangi seluruh kapal asing berlabuh di wilayah Nusantara.',
                            'C' => 'Menggantikan jalur laut dengan jalur kereta api pada abad ke-14.',
                            'D' => 'Menghilangkan kebutuhan terhadap komoditas rempah-rempah.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Apa dampak kedatangan armada dagang Eropa abad ke-16 terhadap tata niaga rempah Nusantara?',
                        'options' => [
                            'A' => 'Menghapus seluruh pelabuhan dagang lokal tanpa perdagangan sama sekali.',
                            'B' => 'Mendorong praktik monopoli dagang yang disertai kekuatan militer dan perjanjian sepihak.',
                            'C' => 'Menghentikan ekspor cengkih dan pala ke pasar dunia selamanya.',
                            'D' => 'Menyerahkan kendali perdagangan penuh kepada kerajaan Sriwijaya.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa sejarah Jalur Rempah menunjukkan peran aktif masyarakat Nusantara dalam peradaban global?',
                        'rubric' => 'Menyebut jaringan pelabuhan kosmopolitan, pertukaran budaya/bahasa/pengetahuan lintas benua, serta keterlibatan pelaut lokal sebelum monopoli Eropa.',
                        'reference_excerpt' => 'Memahami sejarah Jalur Rempah membantu kita melihat bahwa masyarakat Nusantara bukan sekadar objek sejarah, melainkan pelaku aktif dalam peradaban maritim dan pertukaran pengetahuan global.',
                    ],
                ],
            ],
            [
                'key' => 'indo_argumentasi',
                'title' => 'Teks Argumentasi, Opini Publik, dan Literasi Media',
                'category' => 'Bahasa Indonesia',
                'target_grade' => 'all',
                'estimated_minutes' => 7,
                'excerpt' => 'Membedah struktur klaim, data, serta sanggahan dalam teks argumentasi agar mampu menulis opini yang logis dan bebas hoaks.',
                'paragraphs' => $bodies['indo_argumentasi'],
                'teacher_challenges' => [
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'question' => 'Komponen apa yang wajib menyertai pernyataan sikap dalam teks argumentasi agar tidak menjadi klaim sepihak?',
                        'options' => [
                            'A' => 'Penalaran logis, fakta empiris, dan sumber data terpercaya.',
                            'B' => 'Judul provokatif tanpa verifikasi sumber.',
                            'C' => 'Kalimat emosional yang mengabaikan konteks.',
                            'D' => 'Pengulangan opini tanpa penjelasan tambahan.',
                        ],
                        'correct_answer' => 'A',
                    ],
                    [
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'question' => 'Langkah pertama yang perlu dilakukan pelajar saat menemukan artikel dengan judul sensasional di media sosial adalah…',
                        'options' => [
                            'A' => 'Langsung membagikannya ke grup kelas agar cepat viral.',
                            'B' => 'Memverifikasi keaslian sumber, tanggal terbit, dan konteks datanya.',
                            'C' => 'Membaca judulnya saja tanpa membuka isi berita.',
                            'D' => 'Mengubah angka statistik sesuai opini pribadi.',
                        ],
                        'correct_answer' => 'B',
                    ],
                    [
                        'type' => 'essay',
                        'difficulty' => 'medium',
                        'question' => 'Mengapa kemampuan menulis teks argumentasi berkaitan erat dengan ketahanan terhadap informasi palsu (hoaks)?',
                        'rubric' => 'Menjelaskan bahwa penulis argumentasi terbiasa memeriksa validitas data, membedakan fakta dan opini emosional, serta mengecek konteks sumber.',
                        'reference_excerpt' => 'Dengan memadukan ketajaman struktur argumentasi dan verifikasi data, pelajar mampu menyuarakan gagasan publik secara santun, jernih, dan bertanggung jawab.',
                    ],
                ],
            ],
        ];
    }
}
