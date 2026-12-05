<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_nilai', function (Blueprint $table) {
            // Nullable, karena data API kebanyakan belum punya sub-kategori.
            $table->string('kategori', 255)->nullable()->after('tahun');
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_nilai', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};