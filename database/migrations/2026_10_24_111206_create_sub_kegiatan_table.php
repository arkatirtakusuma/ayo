<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_kegiatan')->constrained('kegiatan')->cascadeOnDelete();
            $table->string('kode', 40);
            $table->string('nama', 255);
            $table->string('kode_nasional', 50)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_kegiatan');
    }
};