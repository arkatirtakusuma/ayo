<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel visi_misi baru dengan struktur hierarki
        Schema::create('visi_misi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->integer('tahun_mulai');
            $table->integer('tahun_akhir');
            
            // Relasi hierarki (Visi -> Misi -> Tujuan -> Sasaran)
            $table->foreignId('parent_id')->nullable()->constrained('visi_misi')->nullOnDelete();
            
            $table->enum('level', ['VISI', 'MISI', 'TUJUAN', 'SASARAN'])->default('VISI');
            $table->string('kode', 50)->nullable();
            $table->text('nama');
            
            $table->timestamps();
        });

        // 2. Tambahkan kembali kolom id_visi_misi ke tabel kategori_item
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->foreignId('id_visi_misi')->nullable()->constrained('visi_misi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->dropForeign(['id_visi_misi']);
            $table->dropColumn('id_visi_misi');
        });
        
        Schema::dropIfExists('visi_misi');
    }
};