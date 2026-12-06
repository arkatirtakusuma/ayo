<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analisis_tematik_riwayat', function (Blueprint $table) {
            $table->jsonb('anomali_json')->nullable()->after('hasil_json');
        });
    }

    public function down(): void
    {
        Schema::table('analisis_tematik_riwayat', function (Blueprint $table) {
            $table->dropColumn('anomali_json');
        });
    }
};