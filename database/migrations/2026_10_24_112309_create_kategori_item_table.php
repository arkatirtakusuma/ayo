<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_kamus');
            $table->foreignId('id_sub_kegiatan')->nullable()
                ->constrained('sub_kegiatan')->nullOnDelete();
            $table->string('kode_kategori', 30);            // "PU-001"
            $table->string('nama_kategori', 255);
            $table->foreignId('id_kategori_induk')->nullable()
                ->constrained('kategori_item')->nullOnDelete();
            $table->enum('status_perubahan', ['BARU', 'BERUBAH', 'TETAP'])->default('BARU');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'tahun_kamus', 'kode_kategori']);
            $table->index(['tenant_id', 'tahun_kamus', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_item');
    }
};