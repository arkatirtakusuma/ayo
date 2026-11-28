<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            // Ubah tipe data menjadi TEXT untuk menampung alamat panjang/enter
            $table->text('alamat_opd')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('konfigurasi_siklus', function (Blueprint $table) {
            $table->string('alamat_opd')->nullable()->change();
        });
    }
};