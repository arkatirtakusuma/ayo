<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_rekomendasi_ai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')
                ->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_item_kamus')
                ->constrained('item_kamus_usulan')->cascadeOnDelete();
            $table->decimal('skor_kecocokan', 5, 4);
            $table->integer('urutan');
            $table->boolean('dipilih')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'id_usulan', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_rekomendasi_ai');
    }
};