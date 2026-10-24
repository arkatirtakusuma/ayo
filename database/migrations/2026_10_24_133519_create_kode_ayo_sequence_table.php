<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_ayo_sequence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun');
            $table->string('kode_kategori', 30);
            $table->integer('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'tahun', 'kode_kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_ayo_sequence');
    }
};