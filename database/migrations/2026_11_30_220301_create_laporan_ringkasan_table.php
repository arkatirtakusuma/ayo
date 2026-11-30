<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_ringkasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_siklus');
            $table->integer('versi')->default(1);
            $table->string('catatan_versi')->nullable();
            $table->json('narasi_json');
            $table->json('kpi_json');
            $table->foreignId('dibekukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            $table->unique(['tenant_id', 'tahun_siklus', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_ringkasan');
    }
};