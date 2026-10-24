<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfigurasi_notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_konfigurasi')
                ->constrained('konfigurasi_siklus')->cascadeOnDelete();
            $table->string('notif_h_minus', 20)->default('3,1');
            $table->integer('eskalasi_h_plus')->default(1);
            $table->integer('interval_tanya_progres')->default(3);
            $table->string('kanal', 50)->default('in_app,email');
            $table->string('penerima_eskalasi', 100)->default('bappeda,kepala_skpd');
            $table->timestamps();

            $table->unique(['tenant_id', 'id_konfigurasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_notifikasi');
    }
};