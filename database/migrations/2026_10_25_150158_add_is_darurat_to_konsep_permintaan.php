<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsep_permintaan_perbaikan', function (Blueprint $table) {
            $table->boolean('is_darurat')->default(false)->after('catatan_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('konsep_permintaan_perbaikan', function (Blueprint $table) {
            $table->dropColumn('is_darurat');
        });
    }
};