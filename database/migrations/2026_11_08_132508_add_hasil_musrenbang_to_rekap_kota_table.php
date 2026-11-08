<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_kota', function (Blueprint $table) {
            // Menyimpan hasil keputusan Forum Musrenbang Kota
            $table->string('hasil_musrenbang_kota', 50)->nullable()->after('layak_musrenbang_kota');
            
            // Catatan tambahan dari Forum (jika ada)
            $table->text('catatan_musrenbang_kota')->nullable()->after('hasil_musrenbang_kota');
            
            // Tanggal diputuskan di Forum
            $table->timestamp('diputuskan_musrenbang_pada')->nullable()->after('catatan_musrenbang_kota');
        });
    }

    public function down(): void
    {
        Schema::table('rekap_kota', function (Blueprint $table) {
            $table->dropColumn(['hasil_musrenbang_kota', 'catatan_musrenbang_kota', 'diputuskan_musrenbang_pada']);
        });
    }
};