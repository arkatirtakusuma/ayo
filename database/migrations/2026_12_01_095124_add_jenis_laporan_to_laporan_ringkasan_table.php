<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_ringkasan', function (Blueprint $table) {
            $table->string('jenis_laporan')->default('RINGKASAN')->after('tahun_siklus');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_ringkasan', function (Blueprint $table) {
            $table->dropColumn('jenis_laporan');
        });
    }
};