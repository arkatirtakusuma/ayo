<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->foreignId('id_visi_misi')->nullable()->constrained('visi_misi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->dropForeign(['id_visi_misi']);
            $table->dropColumn('id_visi_misi');
        });
    }
};
