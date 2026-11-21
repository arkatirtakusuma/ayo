<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            $table->string('mode_pagu')->default('sama_rata')->after('tahun_siklus');
        });
    }

    public function down(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            $table->dropColumn('mode_pagu');
        });
    }
};