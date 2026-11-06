<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluasi_relevansi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_konsep_kelurahan')->constrained('konsep_kelurahan')->cascadeOnDelete();
            
            $table->float('skor_relevansi'); // 0.00 s/d 100.00
            $table->string('kategori'); // SANGAT_RELEVAN, CUKUP, KURANG
            
            $table->timestamps();
        });
    }
};
