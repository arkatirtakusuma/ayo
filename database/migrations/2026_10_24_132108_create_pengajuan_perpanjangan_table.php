<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_perpanjangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_penerusan')
                ->constrained('penerusan_skpd')->cascadeOnDelete();
            $table->text('alasan');
            $table->foreignId('diajukan_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diajukan_pada');
            $table->boolean('disetujui')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan_bappeda')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_penerusan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_perpanjangan');
    }
};