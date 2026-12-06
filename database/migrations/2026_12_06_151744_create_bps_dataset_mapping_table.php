<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bps_dataset_mapping', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('sektoral_dataset_id')->constrained('sektoral_dataset')->cascadeOnDelete();
            
            $table->string('domain_code', 10);
            $table->string('subject_id', 50)->nullable();
            $table->string('subject_name', 255)->nullable();
            $table->string('table_id', 50);
            $table->string('table_title', 500);
            $table->string('table_type', 20)->default('dynamic'); // dynamic / static
            
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'domain_code', 'table_id'], 'bps_mapping_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bps_dataset_mapping');
    }
};