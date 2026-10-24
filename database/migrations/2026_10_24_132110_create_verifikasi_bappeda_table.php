<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_bappeda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_penerusan')->nullable()
                ->constrained('penerusan_skpd')->nullOnDelete();
            $table->foreignId('id_bukti_dukung')->nullable()
                ->constrained('bukti_dukung')->nullOnDelete();

            $table->string('jenis', 30);
            $table->timestamp('sla_deadline')->nullable();
            $table->string('hasil', 30)->nullable();
            $table->text('catatan')->nullable();

            $table->foreignId('diverifikasi_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'jenis', 'hasil']);
            $table->index(['tenant_id', 'sla_deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_bappeda');
    }
};