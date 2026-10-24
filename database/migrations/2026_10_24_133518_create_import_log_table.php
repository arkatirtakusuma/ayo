<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('jenis_import', 30);
            $table->integer('tahun_referensi')->nullable();
            $table->string('file_path', 255);
            $table->string('file_hash', 64)->nullable();
            $table->jsonb('hasil_parse')->nullable();
            $table->jsonb('ringkasan')->nullable();
            $table->string('status', 30)->default('PREVIEW');
            $table->text('catatan')->nullable();
            $table->foreignId('diimport_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diimport_pada')->nullable();
            $table->timestamp('committed_pada')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'jenis_import', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_log');
    }
};