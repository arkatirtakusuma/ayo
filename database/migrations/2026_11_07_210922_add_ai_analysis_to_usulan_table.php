<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            // Menyimpan ID Misi yang paling cocok (hasil analisis AI)
            $table->foreignId('ai_misi_id')->nullable()->after('id_kategori_item')->constrained('visi_misi')->nullOnDelete();
            
            // Menyimpan skor kecocokan (0-100) untuk transparansi
            $table->decimal('ai_skor_kecocokan', 5, 2)->nullable()->after('ai_misi_id');
            
            // Menyimpan timestamp kapan AI terakhir kali menganalisis usulan ini
            $table->timestamp('ai_dianalisis_pada')->nullable()->after('ai_skor_kecocokan');
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropForeign(['ai_misi_id']);
            $table->dropColumn(['ai_misi_id', 'ai_skor_kecocokan', 'ai_dianalisis_pada']);
        });
    }
};