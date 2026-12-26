<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class NewReadingNotifier
{
    /**
     * Memberi tahu siswa di kelas yang sesuai, satu kali per bacaan walau diterbitkan ulang.
     */
    public function send(Document $document): void
    {
        if ($document->students_notified_at !== null) {
            return;
        }

        try {
            $studentIds = DB::table('classroom_memberships')
                ->join('teacher_classes', 'teacher_classes.id', '=', 'classroom_memberships.classroom_id')
                ->where('teacher_classes.teacher_id', $document->uploaded_by)
                ->where('teacher_classes.is_active', true)
                ->where('teacher_classes.name', $document->category)
                ->when($document->target_grade !== 'all', fn ($query) => $query->where(fn ($grade) => $grade
                    ->whereNull('teacher_classes.target_grade')
                    ->orWhere('teacher_classes.target_grade', $document->target_grade)))
                ->distinct()
                ->pluck('classroom_memberships.student_id');

            $students = User::query()->whereIn('id', $studentIds)->where('role', 'student')->get();
            if ($students->isEmpty()) {
                return;
            }

            $document->forceFill(['students_notified_at' => now()])->save();

            foreach ($students as $student) {
                $student->notify(new InAppNotification(
                    'Bacaan baru',
                    'Guru mengunggah bacaan "'.$document->title.'".',
                    route('reading', ['document' => $document->id], false),
                ));
            }
        } catch (Throwable $exception) {
            Log::warning('Document notifications could not be created.', [
                'exception' => class_basename($exception),
                'document_id' => $document->id,
            ]);
        }
    }
}
