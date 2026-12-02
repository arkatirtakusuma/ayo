<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sektoral_dataset_id')->constrained('sektoral_dataset')->cascadeOnDelete();
            $table->string('nama', 500);
            $table->foreignId('id_wilayah')->nullable()->constrained('wilayah')->nullOnDelete();
            $table->integer('tahun')->nullable();
            $table->decimal('nilai', 20, 4)->nullable();
            $table->string('nilai_teks', 255)->nullable();
            $table->timestamps();

            $table->index(['sektoral_dataset_id', 'tahun']);
            $table->index(['id_wilayah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_indikator');
    }
};