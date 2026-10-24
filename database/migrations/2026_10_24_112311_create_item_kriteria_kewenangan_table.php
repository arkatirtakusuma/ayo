<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_kriteria_kewenangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_item')
                ->constrained('item_kamus_usulan')->cascadeOnDelete();
            $table->integer('prioritas')->default(1);
            $table->string('nama_kriteria', 150);
            $table->enum('tipe_evaluasi', ['OTOMATIS', 'MANUAL'])->default('MANUAL');
            $table->enum('sumber_data', ['KEPWAL', 'GEOTAG', 'NILAI', 'MANUAL', 'LAINNYA'])
                ->nullable();
            $table->jsonb('konfigurasi_evaluasi')->nullable();
            $table->enum('kewenangan_hasil', ['KELURAHAN', 'KECAMATAN', 'SKPD', 'KOTA']);
            $table->foreignId('id_skpd_pelaksana')->nullable()
                ->constrained('skpd')->nullOnDelete();
            $table->boolean('is_default')->default(false);
            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'id_item', 'prioritas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_kriteria_kewenangan');
    }
};