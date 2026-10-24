<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamus_regulasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_item')
                ->constrained('item_kamus_usulan')->cascadeOnDelete();
            $table->enum('jenis', [
                'PERWAL', 'KEPWAL', 'PERGUB', 'PERMEN', 'SE',
                'PERDA', 'UU', 'PP', 'KEPMEN', 'LAINNYA',
            ]);
            $table->string('nomor', 50);
            $table->integer('tahun');
            $table->text('tentang')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamus_regulasi');
    }
};