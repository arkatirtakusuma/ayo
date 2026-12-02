<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sektoral_dataset_id')->constrained('sektoral_dataset')->cascadeOnDelete();
            $table->integer('tahun');
            $table->decimal('nilai', 20, 4)->nullable();
            $table->string('nilai_teks', 255)->nullable();
            $table->foreignId('id_wilayah')->nullable()->constrained('wilayah')->nullOnDelete();
            $table->timestamps();

            $table->index(['sektoral_dataset_id', 'tahun']);
            $table->index(['id_wilayah', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_nilai');
    }
};