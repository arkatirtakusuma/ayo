<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bps_dynamic_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('sektoral_dataset_id')->nullable()->constrained('sektoral_dataset')->nullOnDelete();
            
            $table->string('nama_indikator');
            $table->string('var_id', 50);
            $table->string('domain_code', 10);
            $table->string('tahun_acuan', 20)->nullable(); // Opsional, misal '2023' atau '2020,2021'
            
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'var_id'], 'bps_dynamic_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bps_dynamic_mappings');
    }
};