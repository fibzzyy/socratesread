<?php

namespace Tests;

use App\Models\Document;
use App\Models\TeacherClass;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /** Memberi akun kode OTP tertentu, disimpan sebagai sidik seperti di aplikasi. */
    protected function giveOtp(User $user, string $otp): void
    {
        $user->update([
            'otp_code' => hash_hmac('sha256', $user->id.'|'.$otp, (string) config('app.key')),
            'otp_expires_at' => now()->addMinutes(15),
        ]);
    }

    /** Bacaan terbit milik guru dari sekolah tertentu. */
    protected function publishedDocument(string $school = 'SMAN 1 Jakarta', string $category = 'Biologi'): Document
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'school_origin' => $school]);

        return Document::query()->create([
            'uploaded_by' => $teacher->id,
            'title' => 'Fotosintesis',
            'category' => $category,
            'target_grade' => 'all',
            'excerpt' => 'Ringkasan.',
            'body' => 'Fotosintesis mengubah cahaya menjadi energi kimia pada tumbuhan.',
            'estimated_minutes' => 5,
            'is_published' => true,
        ]);
    }

    /** Memasukkan siswa ke kelas yang memuat bacaan ini, seperti syarat akses di aplikasi. */
    protected function enroll(User $student, Document $document): void
    {
        if (! $document->uploaded_by) {
            $document->update(['uploaded_by' => User::factory()->create(['role' => 'teacher'])->id]);
        }

        $classroom = TeacherClass::query()->firstOrCreate(
            ['teacher_id' => $document->uploaded_by, 'name' => $document->category],
            ['join_code' => Str::upper(Str::random(8)), 'is_active' => true],
        );
        $classroom->students()->syncWithoutDetaching([$student->id => ['joined_at' => now()]]);
    }
}
