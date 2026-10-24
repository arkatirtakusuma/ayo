<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfigurasi_siklus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_siklus');

            // Window & timeline
            $table->date('window_mulai');
            $table->date('window_akhir');
            $table->date('cut_off_rekap');
            $table->date('tanggal_musrenbang_kota')->nullable();

            // SLA per tahap (hari kalender)
            $table->integer('sla_verifikasi_kelurahan')->default(7);
            $table->integer('sla_terus_kecamatan')->default(3);
            $table->integer('sla_terus_skpd')->default(3);
            $table->integer('sla_tanggapan_skpd')->default(14);
            $table->integer('sla_verifikasi_bappeda')->default(7);
            $table->integer('sla_keputusan_bappeda')->default(7);

            // Perpanjangan & perbaikan
            $table->integer('durasi_perpanjangan')->default(3);
            $table->integer('maks_perpanjangan')->default(1);
            $table->integer('durasi_perbaikan_bukti')->default(5);
            $table->integer('maks_perbaikan_bukti')->default(1);

            // Status & audit
            $table->enum('status', ['DRAFT', 'AKTIF', 'ARSIP'])->default('DRAFT');
            $table->date('berlaku_mulai')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'tahun_siklus']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_siklus');
    }
};