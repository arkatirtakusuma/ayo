<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')
                ->constrained('usulan')->cascadeOnDelete();
            $table->string('status_lama', 50)->nullable();
            $table->string('status_baru', 50);
            $table->foreignId('aktor')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('waktu');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_usulan', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
    }
};