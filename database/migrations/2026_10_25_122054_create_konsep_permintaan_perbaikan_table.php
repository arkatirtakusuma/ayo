<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsep_permintaan_perbaikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_konsep_kelurahan')
                ->constrained('konsep_kelurahan')->cascadeOnDelete();
            $table->foreignId('id_konsep_kampung')->nullable()
                ->constrained('konsep_kampung')->nullOnDelete();

            $table->enum('jenis', ['TEMA', 'KAMPUNG', 'LOKASI', 'LAINNYA']);
            $table->text('alasan');
            $table->text('saran')->nullable();

            $table->foreignId('diminta_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diminta_pada');

            $table->enum('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'SELESAI', 'DIBATALKAN'])
                ->default('MENUNGGU');

            $table->foreignId('ditanggapi_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('ditanggapi_pada')->nullable();
            $table->text('catatan_kelurahan')->nullable();
            $table->timestamp('selesai_pada')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'id_konsep_kelurahan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsep_permintaan_perbaikan');
    }
};