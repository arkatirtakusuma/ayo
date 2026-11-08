<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_sasaran_sekunder', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_item_id')->constrained('kategori_item')->cascadeOnDelete();
            $table->foreignId('visi_misi_id')->constrained('visi_misi')->cascadeOnDelete();
            $table->timestamps();
            
            // Mencegah duplikasi relasi yang sama
            $table->unique(['kategori_item_id', 'visi_misi_id'], 'kat_sasaran_sekunder_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_sasaran_sekunder');
    }
};