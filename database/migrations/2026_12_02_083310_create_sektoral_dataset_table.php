<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_dataset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->bigInteger('satudata_dataset_id');
            $table->foreignId('sektoral_opd_id')->constrained('sektoral_opd')->cascadeOnDelete();
            $table->string('nama', 500);
            $table->string('bidang_urusan_nama', 255)->nullable();
            $table->string('satuan', 100)->nullable();
            $table->text('definisi')->nullable();
            $table->boolean('is_prioritas')->default(false);
            $table->timestamp('diambil_pada')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'satudata_dataset_id']);
            $table->index(['tenant_id', 'is_prioritas']);
            $table->index(['tenant_id', 'bidang_urusan_nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_dataset');
    }
};