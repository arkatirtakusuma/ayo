<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_dukung', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_penerusan')
                ->constrained('penerusan_skpd')->cascadeOnDelete();
            $table->integer('versi')->default(1);
            $table->string('jenis_file', 30);
            $table->string('path', 255);
            $table->text('keterangan')->nullable();
            $table->foreignId('uploaded_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at');
            $table->string('status_verifikasi', 30)->default('MENUNGGU');
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_penerusan', 'versi']);
            $table->index(['tenant_id', 'status_verifikasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_dukung');
    }
};