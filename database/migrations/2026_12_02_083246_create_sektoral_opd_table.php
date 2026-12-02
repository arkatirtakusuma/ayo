<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_opd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->bigInteger('satudata_opd_id');
            $table->string('nama', 255);
            $table->boolean('is_prioritas')->default(false);
            $table->timestamp('diambil_pada')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'satudata_opd_id']);
            $table->index(['tenant_id', 'is_prioritas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_opd');
    }
};