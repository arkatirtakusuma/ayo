<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_kategori_suggestion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_kamus');
            $table->foreignId('id_kategori_item')->constrained('kategori_item')->cascadeOnDelete();
            $table->foreignId('sektoral_dataset_id')->constrained('sektoral_dataset')->cascadeOnDelete();

            $table->unsignedSmallInteger('relevansi')->default(0); // 0-100
            $table->text('ai_alasan')->nullable();

            // PENDING = belum direview; REJECTED = ditolak (audit trail); APPROVED tidak disimpan
            // (begitu di-approve, baris dihapus dari tabel ini dan dipindah ke sektoral_kategori_mapping)
            $table->string('status_approval', 15)->default('PENDING');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            // Unique: 1 usulan per (tenant, tahun, kategori, dataset)
            $table->unique(
                ['tenant_id', 'tahun_kamus', 'id_kategori_item', 'sektoral_dataset_id'],
                'sks_unique_pair'
            );
            $table->index(['tenant_id', 'status_approval']);
            $table->index(['sektoral_dataset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_kategori_suggestion');
    }
};