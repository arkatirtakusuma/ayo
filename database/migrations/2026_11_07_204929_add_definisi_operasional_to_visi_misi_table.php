<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            // Kita gunakan tipe TEXT karena definisi bisa berupa paragraf kata kunci
            $table->text('definisi_operasional')->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            $table->dropColumn('definisi_operasional');
        });
    }
};