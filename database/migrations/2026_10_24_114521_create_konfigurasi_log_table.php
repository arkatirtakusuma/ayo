<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfigurasi_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_konfigurasi')
                ->constrained('konfigurasi_siklus')->cascadeOnDelete();
            $table->string('parameter', 100);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
            $table->enum('mode_berlaku', [
                'SIKLUS_BERIKUT', 'SEGERA_USULAN_BARU', 'DARURAT',
            ])->default('SIKLUS_BERIKUT');
            $table->foreignId('aktor')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('waktu');
            $table->timestamps();

            $table->index(['tenant_id', 'id_konfigurasi', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_log');
    }
};