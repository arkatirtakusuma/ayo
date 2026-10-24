<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerusan_skpd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_skpd')->constrained('skpd')->cascadeOnDelete();
            $table->integer('urutan')->default(1);
            $table->foreignId('id_penerusan_induk')->nullable()
                ->constrained('penerusan_skpd')->nullOnDelete();

            $table->timestamp('tanggal_terus');
            $table->timestamp('sla_deadline')->nullable();

            // Perpanjangan
            $table->boolean('perpanjangan_disetujui')->default(false);
            $table->timestamp('tanggal_perpanjangan')->nullable();

            // Tanggapan
            $table->string('status_tanggapan', 30)->default('MENUNGGU');
            $table->timestamp('tanggal_tanggapan')->nullable();
            $table->text('uraian_tanggapan')->nullable();

            // Penolakan SKPD
            $table->string('alasan_penolakan', 50)->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->foreignId('id_skpd_saran')->nullable()
                ->constrained('skpd')->nullOnDelete();

            // Pengembalian ke Kecamatan
            $table->timestamp('dikembalikan_pada')->nullable();
            $table->string('alasan_pengembalian', 50)->nullable();
            $table->text('catatan_pengembalian')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'id_skpd', 'status_tanggapan']);
            $table->index(['tenant_id', 'sla_deadline']);
            $table->index(['tenant_id', 'id_usulan', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerusan_skpd');
    }
};