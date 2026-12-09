<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\LearningActivity;
use App\Models\ReadingSession;
use App\Models\TeacherClass;
use App\Models\User;
use App\Services\AI\DocumentAiProcessor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClassroomDummyStudentsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan Guru Budi Raharjo ada
        $teacher = User::firstOrCreate(
            ['email' => 'guru.demo@socratesread.id'],
            [
                'name' => 'Budi Raharjo, M.Pd.',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
                'school_origin' => 'SMA Negeri 1 Jakarta',
                'nip_nuptk' => '198503152010011002',
                'email_verified_at' => now(),
            ]
        );

        // 2. Ambil atau buat 2 kelas sesuai tampilan: Matematika & Bahasa Inggris
        $kelasMatematika = TeacherClass::firstOrCreate(
            ['teacher_id' => $teacher->id, 'name' => 'Matematika'],
            [
                'target_grade' => 10,
                'join_code' => 'HCHQ7OHW',
                'is_active' => true,
            ]
        );

        $kelasInggris = TeacherClass::firstOrCreate(
            ['teacher_id' => $teacher->id, 'name' => 'Bahasa Inggris'],
            [
                'target_grade' => null,
                'join_code' => 'G5EDY07M',
                'is_active' => true,
            ]
        );

        // 3. Buat bahan bacaan kelas untuk guru agar materi muncul di dashboard siswa
        $processor = app(DocumentAiProcessor::class);

        $docMtk = Document::updateOrCreate(
            ['title' => 'Pola Bilangan dan Logika Deduktif', 'uploaded_by' => $teacher->id],
            [
                'category' => 'Matematika',
                'target_grade' => '10',
                'excerpt' => 'Mengenal bagaimana pola barisan bilangan bekerja serta cara membangun penalaran matematika secara runtut.',
                'body' => implode("\n\n", [
                    'Matematika bukan sekadar menghitung rumus, melainkan melatih cara berpikir runtut melalui pola dan logika deduktif. Pola bilangan aritmetika dan geometri mengajarkan kita mengenali keteraturan dalam sekumpulan angka.',
                    'Ketika kita mengamati selisih tetap antar suku pada barisan aritmetika, kita sebenarnya sedang membangun abstraksi matematis. Dari contoh khusus, kita menarik aturan umum yang berlaku untuk seluruh suku ke-n.',
                    'Penalaran deduktif ini sangat berguna saat menyelesaikan masalah nyata, seperti memprediksi pertumbuhan populasi, menyusun anggaran berkala, atau menganalisis data statistik.',
                ]),
                'estimated_minutes' => 7,
                'is_published' => true,
            ]
        );

        $aiDataMtk = $processor->processWithHeuristics($docMtk->body, $docMtk->title, $docMtk->category);
        foreach ($aiDataMtk['questions'] as $q) {
            $docMtk->questions()->updateOrCreate(
                ['sequence' => $q['sequence']],
                [
                    'skill' => $q['skill'],
                    'prompt' => $q['prompt'],
                    'context' => $q['context'] ?? null,
                    'hint' => $q['hint'] ?? null,
                ]
            );
        }
        foreach ($aiDataMtk['quiz_questions'] as $qz) {
            $docMtk->quizQuestions()->updateOrCreate(
                ['sequence' => $qz['sequence']],
                [
                    'question' => $qz['question'],
                    'options' => $qz['options'],
                    'correct_answer' => $qz['correct_answer'],
                    'explanation' => $qz['explanation'],
                ]
            );
        }

        $docInggris = Document::updateOrCreate(
            ['title' => 'Critical Reading and Author Bias', 'uploaded_by' => $teacher->id],
            [
                'category' => 'Bahasa Inggris',
                'target_grade' => 'all',
                'excerpt' => 'Understanding how writers convey opinions, use rhetorical choices, and how critical readers detect bias in informational texts.',
                'body' => implode("\n\n", [
                    'Critical reading means engaging actively with an English text rather than just translating words literally. When reading news articles or academic essays, readers must ask why the author chose certain expressions.',
                    'Every text carries an author perspective. By identifying word connotations and tone, students can distinguish between verified facts and subjective opinions. This skill helps in evaluating international news and scholarly sources.',
                    'Practicing critical questioning allows students to build stronger paraphrasing habits and form evidence-based opinions in both spoken debate and written essays.',
                ]),
                'estimated_minutes' => 8,
                'is_published' => true,
            ]
        );

        $aiDataInggris = $processor->processWithHeuristics($docInggris->body, $docInggris->title, $docInggris->category);
        foreach ($aiDataInggris['questions'] as $q) {
            $docInggris->questions()->updateOrCreate(
                ['sequence' => $q['sequence']],
                [
                    'skill' => $q['skill'],
                    'prompt' => $q['prompt'],
                    'context' => $q['context'] ?? null,
                    'hint' => $q['hint'] ?? null,
                ]
            );
        }
        foreach ($aiDataInggris['quiz_questions'] as $qz) {
            $docInggris->quizQuestions()->updateOrCreate(
                ['sequence' => $qz['sequence']],
                [
                    'question' => $qz['question'],
                    'options' => $qz['options'],
                    'correct_answer' => $qz['correct_answer'],
                    'explanation' => $qz['explanation'],
                ]
            );
        }

        // 4. Data 15 siswa dengan nama asli Indonesia
        $studentsData = [
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmad.fauzi@socratesread.id', 'nisn' => '0089100001', 'xp' => 380, 'progress_mtk' => 100, 'progress_inggris' => 85],
            ['name' => 'Siti Nurhaliza', 'email' => 'siti.nurhaliza@socratesread.id', 'nisn' => '0089100002', 'xp' => 340, 'progress_mtk' => 100, 'progress_inggris' => 100],
            ['name' => 'Muhammad Rizky Pratama', 'email' => 'rizky.pratama@socratesread.id', 'nisn' => '0089100003', 'xp' => 310, 'progress_mtk' => 90, 'progress_inggris' => 75],
            ['name' => 'Annisa Rahmawati', 'email' => 'annisa.rahmawati@socratesread.id', 'nisn' => '0089100004', 'xp' => 290, 'progress_mtk' => 80, 'progress_inggris' => 90],
            ['name' => 'Dimas Arya Prasetyo', 'email' => 'dimas.prasetyo@socratesread.id', 'nisn' => '0089100005', 'xp' => 260, 'progress_mtk' => 100, 'progress_inggris' => 60],
            ['name' => 'Nabila Syahrani', 'email' => 'nabila.syahrani@socratesread.id', 'nisn' => '0089100006', 'xp' => 240, 'progress_mtk' => 75, 'progress_inggris' => 80],
            ['name' => 'Kevin Sanjaya Putra', 'email' => 'kevin.sanjaya@socratesread.id', 'nisn' => '0089100007', 'xp' => 220, 'progress_mtk' => 70, 'progress_inggris' => 50],
            ['name' => 'Dwi Lestari Wulandari', 'email' => 'dwi.lestari@socratesread.id', 'nisn' => '0089100008', 'xp' => 200, 'progress_mtk' => 60, 'progress_inggris' => 70],
            ['name' => 'Rian Hidayatullah', 'email' => 'rian.hidayat@socratesread.id', 'nisn' => '0089100009', 'xp' => 180, 'progress_mtk' => 85, 'progress_inggris' => 40],
            ['name' => 'Tiara Maharani', 'email' => 'tiara.maharani@socratesread.id', 'nisn' => '0089100010', 'xp' => 160, 'progress_mtk' => 50, 'progress_inggris' => 65],
            ['name' => 'Fajar Nugraha', 'email' => 'fajar.nugraha@socratesread.id', 'nisn' => '0089100011', 'xp' => 140, 'progress_mtk' => 45, 'progress_inggris' => 50],
            ['name' => 'Putri Cantika Dewi', 'email' => 'putri.cantika@socratesread.id', 'nisn' => '0089100012', 'xp' => 120, 'progress_mtk' => 40, 'progress_inggris' => 60],
            ['name' => 'Bagas Aditya', 'email' => 'bagas.aditya@socratesread.id', 'nisn' => '0089100013', 'xp' => 100, 'progress_mtk' => 30, 'progress_inggris' => 40],
            ['name' => 'Maya Anggraini', 'email' => 'maya.anggraini@socratesread.id', 'nisn' => '0089100014', 'xp' => 80, 'progress_mtk' => 25, 'progress_inggris' => 30],
            ['name' => 'Rendy Ardiansyah', 'email' => 'rendy.ardiansyah@socratesread.id', 'nisn' => '0089100015', 'xp' => 60, 'progress_mtk' => 20, 'progress_inggris' => 20],
        ];

        // Juga sertakan siswa demo utama Aulia Pratama
        $demoStudent = User::where('email', 'siswa.demo@socratesread.id')->first();
        if ($demoStudent) {
            DB::table('classroom_memberships')->updateOrInsert(
                ['classroom_id' => $kelasMatematika->id, 'student_id' => $demoStudent->id],
                ['joined_at' => now()->subDays(5), 'created_at' => now(), 'updated_at' => now()]
            );
            DB::table('classroom_memberships')->updateOrInsert(
                ['classroom_id' => $kelasInggris->id, 'student_id' => $demoStudent->id],
                ['joined_at' => now()->subDays(5), 'created_at' => now(), 'updated_at' => now()]
            );

            // Beri sesi membaca aktif untuk siswa demo
            ReadingSession::updateOrCreate(
                ['user_id' => $demoStudent->id, 'document_id' => $docMtk->id],
                [
                    'status' => 'in_progress',
                    'progress_percent' => 65,
                    'started_at' => now()->subHours(2),
                    'completed_at' => null,
                ]
            );
        }

        foreach ($studentsData as $idx => $s) {
            $student = User::updateOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'student',
                    'school_origin' => 'SMA Negeri 1 Jakarta',
                    'nisn' => $s['nisn'],
                    'entry_grade' => 10,
                    'enrollment_year' => 2026,
                    'graduation_year' => 2028,
                    'email_verified_at' => now(),
                ]
            );

            // Hubungkan ke Kelas Matematika
            DB::table('classroom_memberships')->updateOrInsert(
                ['classroom_id' => $kelasMatematika->id, 'student_id' => $student->id],
                [
                    'joined_at' => now()->subDays(10 - ($idx % 5)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // Hubungkan ke Kelas Bahasa Inggris
            DB::table('classroom_memberships')->updateOrInsert(
                ['classroom_id' => $kelasInggris->id, 'student_id' => $student->id],
                [
                    'joined_at' => now()->subDays(8 - ($idx % 4)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // Buat sesi membaca untuk Matematika
            $mtkStatus = $s['progress_mtk'] >= 100 ? 'completed' : 'in_progress';
            $sessionMtk = ReadingSession::updateOrCreate(
                ['user_id' => $student->id, 'document_id' => $docMtk->id],
                [
                    'status' => $mtkStatus,
                    'progress_percent' => $s['progress_mtk'],
                    'started_at' => now()->subDays(3)->addHours($idx),
                    'completed_at' => $mtkStatus === 'completed' ? now()->subDays(2)->addHours($idx) : null,
                ]
            );

            // Buat sesi membaca untuk Bahasa Inggris
            $inggrisStatus = $s['progress_inggris'] >= 100 ? 'completed' : 'in_progress';
            $sessionInggris = ReadingSession::updateOrCreate(
                ['user_id' => $student->id, 'document_id' => $docInggris->id],
                [
                    'status' => $inggrisStatus,
                    'progress_percent' => $s['progress_inggris'],
                    'started_at' => now()->subDays(2)->addHours($idx),
                    'completed_at' => $inggrisStatus === 'completed' ? now()->subDay()->addHours($idx) : null,
                ]
            );

            // Buat aktivitas belajar & poin XP agar Leaderboard / Pencapaian dan Dashboard terisi
            $xpPart1 = (int) round($s['xp'] * 0.6);
            $xpPart2 = $s['xp'] - $xpPart1;

            if ($xpPart1 > 0) {
                LearningActivity::updateOrCreate(
                    [
                        'user_id' => $student->id,
                        'document_id' => $docMtk->id,
                        'event_type' => 'reading_completed',
                    ],
                    [
                        'reading_session_id' => $sessionMtk->id,
                        'xp_awarded' => $xpPart1,
                        'summary' => "Menyelesaikan pemahaman {$docMtk->title}",
                        'activity_date' => now()->subDays(2)->toDateString(),
                    ]
                );
            }

            if ($xpPart2 > 0) {
                LearningActivity::updateOrCreate(
                    [
                        'user_id' => $student->id,
                        'document_id' => $docInggris->id,
                        'event_type' => 'challenge_completed',
                    ],
                    [
                        'reading_session_id' => $sessionInggris->id,
                        'xp_awarded' => $xpPart2,
                        'summary' => "Menuntaskan tantangan {$docInggris->title}",
                        'activity_date' => now()->subDay()->toDateString(),
                    ]
                );
            }
        }
    }
}
