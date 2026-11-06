<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            $table->dropColumn('tahun_siklus'); // Hapus kolom lama
            $table->integer('tahun_mulai')->after('tenant_id'); // Tambah tahun mulai
            $table->integer('tahun_akhir')->after('tahun_mulai'); // Tambah tahun akhir
        });
    }

    public function down(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            $table->dropColumn(['tahun_mulai', 'tahun_akhir']);
            $table->integer('tahun_siklus')->after('tenant_id');
        });
    }
};
