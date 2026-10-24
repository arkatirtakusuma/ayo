<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penolakan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();
            $table->string('level', 30);
            $table->string('alasan', 50);
            $table->text('catatan')->nullable();
            $table->string('saran_tindakan', 50)->nullable();
            $table->foreignId('id_skpd_saran')->nullable()
                ->constrained('skpd')->nullOnDelete();
            $table->foreignId('ditolak_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('ditolak_pada');
            $table->timestamps();

            $table->index(['tenant_id', 'level', 'ditolak_pada']);
            $table->index(['tenant_id', 'id_usulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penolakan');
    }
};