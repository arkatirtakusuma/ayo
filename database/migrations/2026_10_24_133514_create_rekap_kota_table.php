<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_kota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();

            $table->string('alasan_masuk', 50);

            // Snapshot selektif (Opsi C)
            $table->text('teks_usulan_snapshot');
            $table->string('kode_ayo_snapshot', 60);
            $table->foreignId('id_skpd_asal_snapshot')->nullable()
                ->constrained('skpd')->nullOnDelete();
            $table->boolean('snapshot_diperbarui')->default(false);
            $table->text('alasan_perbarui_snapshot')->nullable();

            // Kelayakan
            $table->boolean('layak_musrenbang_kota')->default(false);
            $table->text('alasan_kelayakan')->nullable();
            $table->foreignId('dikelompokkan_dengan')->nullable()
                ->constrained('rekap_kota')->nullOnDelete();

            // Keputusan Bappeda
            $table->foreignId('ditandai_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('ditandai_pada')->nullable();
            $table->string('status', 30)->default('BARU');

            $table->timestamps();

            $table->unique(['tenant_id', 'id_usulan']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'layak_musrenbang_kota']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_kota');
    }
};