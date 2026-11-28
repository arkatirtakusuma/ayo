<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            $table->string('nama_opd')->nullable()->after('tahun_siklus');
            $table->string('alamat_opd')->nullable()->after('nama_opd');
            $table->string('jabatan_pejabat')->nullable()->after('alamat_opd');
            $table->string('nama_pejabat')->nullable()->after('jabatan_pejabat');
            $table->string('nip_pejabat')->nullable()->after('nama_pejabat');
            $table->string('tempat_ttd')->nullable()->after('nip_pejabat');
        });
    }

    public function down(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            $table->dropColumn(['nama_opd', 'alamat_opd', 'jabatan_pejabat', 'nama_pejabat', 'nip_pejabat', 'tempat_ttd']);
        });
    }
};