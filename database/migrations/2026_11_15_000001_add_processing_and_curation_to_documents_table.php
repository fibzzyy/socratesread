<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('processing_status', 32)->default('completed')->after('is_published')->index();
            $table->unsignedTinyInteger('processing_progress')->default(100)->after('processing_status');
            $table->string('processing_step', 255)->nullable()->after('processing_progress');
            $table->text('processing_error')->nullable()->after('processing_step');
            $table->json('processing_options')->nullable()->after('processing_error');
            $table->string('ai_provider_used', 64)->nullable()->after('processing_options');
            $table->unsignedInteger('ai_processing_time_ms')->nullable()->after('ai_provider_used');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn([
                'processing_status',
                'processing_progress',
                'processing_step',
                'processing_error',
                'processing_options',
                'ai_provider_used',
                'ai_processing_time_ms',
            ]);
        });
    }
};
