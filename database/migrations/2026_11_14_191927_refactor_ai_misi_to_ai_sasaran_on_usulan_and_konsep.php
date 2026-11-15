<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update tabel USULAN
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropForeign(['ai_misi_id']); // Drop FK dulu
            $table->dropColumn(['ai_misi_id', 'ai_skor_kecocokan', 'ai_dianalisis_pada']);
        });
        Schema::table('usulan', function (Blueprint $table) {
            $table->foreignId('ai_sasaran_id')->nullable()->constrained('visi_misi')->nullOnDelete();
            $table->integer('ai_skor_sasaran')->nullable();
            $table->timestamp('ai_dianalisis_pada')->nullable();
        });

        // 2. Update tabel KONSEP KELURAHAN
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->dropForeign(['ai_misi_id']);
            $table->dropColumn(['ai_misi_id', 'ai_skor_misi', 'ai_dianalisis_pada']);
        });
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->foreignId('ai_sasaran_id')->nullable()->constrained('visi_misi')->nullOnDelete();
            $table->integer('ai_skor_sasaran')->nullable();
            $table->timestamp('ai_dianalisis_pada')->nullable();
        });
    }

    public function down(): void
    {
        // Untuk rollback (opsional, sesuaikan jika perlu)
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropForeign(['ai_sasaran_id']);
            $table->dropColumn(['ai_sasaran_id', 'ai_skor_sasaran', 'ai_dianalisis_pada']);
        });
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->dropForeign(['ai_sasaran_id']);
            $table->dropColumn(['ai_sasaran_id', 'ai_skor_sasaran', 'ai_dianalisis_pada']);
        });
    }
};