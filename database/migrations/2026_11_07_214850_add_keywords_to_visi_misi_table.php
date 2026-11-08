<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            // Kolom keywords (dipisah koma) untuk pencocokan langsung
            $table->text('keywords')->nullable()->after('definisi_operasional');
        });
    }

    public function down(): void
    {
        Schema::table('visi_misi', function (Blueprint $table) {
            $table->dropColumn('keywords');
        });
    }
};