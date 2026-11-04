<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bappeda_wilayah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Pastikan nama tabel di database Anda adalah 'wilayah'. 
            // Jika namanya lain (misal 'wilayahs'), sesuaikan string di bawah ini.
            $table->foreignId('id_wilayah')->constrained('wilayah')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bappeda_wilayah');
    }
};