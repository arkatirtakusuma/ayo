<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_kategori_mapping', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_kamus');
            $table->foreignId('id_kategori_item')->constrained('kategori_item')->cascadeOnDelete();
            $table->foreignId('sektoral_dataset_id')->constrained('sektoral_dataset')->cascadeOnDelete();
            $table->unsignedSmallInteger('relevansi')->default(50);
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'tahun_kamus', 'id_kategori_item', 'sektoral_dataset_id'], 'sektoral_mapping_unique');
            $table->index(['tenant_id', 'tahun_kamus']);
            $table->index(['sektoral_dataset_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_kategori_mapping');
    }
};