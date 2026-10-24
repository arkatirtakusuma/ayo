<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsep_kelurahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_wilayah')
                ->constrained('wilayah')->cascadeOnDelete();
            $table->integer('tahun_siklus');
            $table->text('tema_utama');
            $table->text('lokasi_prioritas_utama')->nullable();
            $table->enum('status', [
                'DRAFT', 'DISEPAKATI_FORUM', 'DIVERIFIKASI_BAPPEDA', 'DITOLAK',
            ])->default('DRAFT');
            $table->timestamp('disepakati_lurah_pada')->nullable();
            $table->timestamp('disepakati_forum_pada')->nullable();
            $table->foreignId('diverifikasi_bappeda_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_bappeda_pada')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id_wilayah', 'tahun_siklus']);
            $table->index(['tenant_id', 'tahun_siklus', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsep_kelurahan');
    }
};