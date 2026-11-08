<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->integer('periode_mulai')->nullable()->after('tahun_kamus');
            $table->integer('periode_akhir')->nullable()->after('periode_mulai');
            
            // Index untuk performa query Perbandingan Periode
            $table->index(['periode_mulai', 'periode_akhir'], 'idx_kategori_periode');
        });
    }

    public function down(): void
    {
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->dropIndex('idx_kategori_periode');
            $table->dropColumn(['periode_mulai', 'periode_akhir']);
        });
    }
};