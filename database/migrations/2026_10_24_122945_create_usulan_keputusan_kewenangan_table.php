<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_keputusan_kewenangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')
                ->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_item_kamus')->nullable()
                ->constrained('item_kamus_usulan')->nullOnDelete();
            $table->foreignId('id_kriteria')->nullable()
                ->constrained('item_kriteria_kewenangan')->nullOnDelete();
            $table->string('kewenangan', 30);
            $table->foreignId('id_skpd_tujuan')->nullable()
                ->constrained('skpd')->nullOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_usulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_keputusan_kewenangan');
    }
};