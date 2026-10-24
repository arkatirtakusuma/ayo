<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama', 150);
            $table->enum('level', ['KELURAHAN', 'KECAMATAN']);
            $table->foreignId('id_induk')->nullable()
                ->constrained('wilayah')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'kode']);
            $table->index(['tenant_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah');
    }
};