<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_kamus_usulan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_kamus');
            $table->foreignId('id_kategori_item')
                ->constrained('kategori_item')->cascadeOnDelete();
            $table->string('kode_ayo', 60)->unique();       // IMMUTABLE
            $table->integer('urutan_dalam_kategori')->default(1);
            $table->string('nama_item', 255);
            $table->text('definisi_operasional')->nullable();
            $table->text('syarat_ketentuan')->nullable();
            $table->text('harga_satuan_teks')->nullable();
            $table->decimal('harga_satuan_min', 15, 2)->nullable();
            $table->decimal('harga_satuan_max', 15, 2)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->foreignId('id_item_induk')->nullable()
                ->constrained('item_kamus_usulan')->nullOnDelete();
            $table->enum('status_perubahan', ['BARU', 'BERUBAH', 'TETAP'])->default('BARU');
            $table->boolean('kode_nasional_lengkap')->default(false);
            $table->boolean('perlu_mapping_nasional')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'tahun_kamus', 'aktif']);
            $table->index(['tenant_id', 'id_kategori_item']);
        });

        // Kolom vector — harus raw SQL
        DB::statement('ALTER TABLE item_kamus_usulan ADD COLUMN embedding_vector vector(768) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('item_kamus_usulan');
    }
};