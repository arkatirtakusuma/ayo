<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tenant', 10)->unique();   // "YOG", "SLM"
            $table->string('nama_pemda', 150);
            $table->string('domain', 100)->unique();        // "ayo.jogjakota.go.id"
            $table->string('logo_path', 255)->nullable();
            $table->string('warna_primer', 7)->default('#1E40AF');
            $table->string('label_wilayah', 50)->default('Kecamatan');
            $table->string('label_wilayah_induk', 50)->default('Kota');
            $table->string('versi_kepmendagri', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};