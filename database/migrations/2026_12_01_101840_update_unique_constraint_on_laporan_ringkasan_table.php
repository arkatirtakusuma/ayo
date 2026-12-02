<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_ringkasan', function (Blueprint $table) {
            // 1. Hapus aturan unik yang lama (hanya tenant, tahun, versi)
            $table->dropUnique('laporan_ringkasan_tenant_id_tahun_siklus_versi_unique');
            
            // 2. Buat aturan unik baru (tenant, tahun, JENIS LAPORAN, versi)
            $table->unique(['tenant_id', 'tahun_siklus', 'jenis_laporan', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::table('laporan_ringkasan', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'tahun_siklus', 'jenis_laporan', 'versi']);
            $table->unique(['tenant_id', 'tahun_siklus', 'versi']);
        });
    }
};