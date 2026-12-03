<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Dataset: tandai asal dataset (API / LOKAL)
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->string('sumber')->default('API');
        });

        // 2. Nilai tahunan: tandai asal data (API / MANUAL) + keterangan sumber
        Schema::table('sektoral_nilai', function (Blueprint $table) {
            $table->string('sumber_data')->default('API');
            $table->string('sumber_keterangan')->nullable();
        });

        // 3. Indikator per-kecamatan: tandai asal data (API / MANUAL) + keterangan sumber
        Schema::table('sektoral_indikator', function (Blueprint $table) {
            $table->string('sumber_data')->default('API');
            $table->string('sumber_keterangan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_indikator', function (Blueprint $table) {
            $table->dropColumn(['sumber_data', 'sumber_keterangan']);
        });

        Schema::table('sektoral_nilai', function (Blueprint $table) {
            $table->dropColumn(['sumber_data', 'sumber_keterangan']);
        });

        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};