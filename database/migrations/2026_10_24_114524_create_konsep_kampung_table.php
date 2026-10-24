<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsep_kampung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_konsep_kelurahan')
                ->constrained('konsep_kelurahan')->cascadeOnDelete();
            $table->string('nama_kampung', 150);
            $table->text('konsep_pembangunan')->nullable();
            $table->text('lokasi_prioritas')->nullable();
            $table->integer('urutan')->default(1);
            $table->timestamps();

            $table->index(['tenant_id', 'id_konsep_kelurahan', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsep_kampung');
    }
};