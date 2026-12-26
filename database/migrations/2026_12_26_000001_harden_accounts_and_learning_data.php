<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kode lama masih teks biasa dan tidak bisa dicocokkan lagi dengan sidik HMAC.
        DB::table('users')->whereNotNull('otp_code')->update(['otp_code' => null, 'otp_expires_at' => null]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('otp_code', 64)->nullable()->change();
            $table->timestamp('privacy_consent_at')->nullable();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->softDeletes();
            $table->string('material_notice', 20)->nullable();
            $table->timestamp('students_notified_at')->nullable();
            $table->index('uploaded_by');
        });

        // Siswa sudah menerima pemberitahuan untuk bacaan yang pernah terbit.
        DB::table('documents')->where('is_published', true)->update(['students_notified_at' => now()]);

        $this->removeDuplicateQuizAttempts();

        Schema::table('student_quiz_attempts', function (Blueprint $table) {
            $table->unique(['user_id', 'document_id', 'mode'], 'quiz_attempts_user_document_mode_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_quiz_attempts', function (Blueprint $table) {
            $table->dropUnique('quiz_attempts_user_document_mode_unique');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['uploaded_by']);
            $table->dropColumn(['material_notice', 'students_notified_at']);
            $table->dropSoftDeletes();
        });

        DB::table('users')->update(['otp_code' => null, 'otp_expires_at' => null]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('privacy_consent_at');
            $table->string('otp_code', 6)->nullable()->change();
        });
    }

    /** Menyisakan satu percobaan per siswa, bacaan, dan mode: yang selesai didahulukan, lalu yang terbaru. */
    private function removeDuplicateQuizAttempts(): void
    {
        $duplicates = DB::table('student_quiz_attempts')
            ->select('user_id', 'document_id', 'mode')
            ->groupBy('user_id', 'document_id', 'mode')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('student_quiz_attempts')
                ->where('user_id', $duplicate->user_id)
                ->where('document_id', $duplicate->document_id)
                ->where('mode', $duplicate->mode)
                ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->pluck('id');

            DB::table('student_quiz_attempts')->whereIn('id', $ids->slice(1)->all())->delete();
        }
    }
};
