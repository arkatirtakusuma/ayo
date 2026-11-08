<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visi_misi_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('visi_misi')->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('visi_misi')->cascadeOnDelete();
            $table->timestamps();
            
            // Mencegah duplikasi relasi yang sama
            $table->unique(['child_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visi_misi_parents');
    }
};