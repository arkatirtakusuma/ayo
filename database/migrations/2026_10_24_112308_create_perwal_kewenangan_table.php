<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perwal_kewenangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('jenis', ['PERWAL', 'PERGUB', 'PERDA']);
            $table->string('nomor', 50);
            $table->integer('tahun');
            $table->text('tentang');
            $table->string('versi', 100);       // "Perwal 52/2025"
            $table->date('berlaku_mulai');
            $table->date('berlaku_akhir')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perwal_kewenangan');
    }
};