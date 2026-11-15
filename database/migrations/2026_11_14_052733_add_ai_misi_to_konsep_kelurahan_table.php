<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->foreignId('ai_misi_id')->nullable()->constrained('visi_misi')->nullOnDelete();
            $table->integer('ai_skor_misi')->nullable();
            $table->timestamp('ai_dianalisis_pada')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->dropForeign(['ai_misi_id']);
            $table->dropColumn(['ai_misi_id', 'ai_skor_misi', 'ai_dianalisis_pada']);
        });
    }
};