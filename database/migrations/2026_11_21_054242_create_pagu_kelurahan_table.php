<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagu_kelurahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->integer('tahun_siklus');
            // Nullable: Jika NULL, artinya ini pagu "Sama Rata" untuk semua kelurahan di tahun tersebut
            $table->foreignId('id_wilayah')->nullable()->constrained('wilayah')->cascadeOnDelete();
            $table->bigInteger('nominal')->default(0);
            $table->timestamps();
            
            // Mencegah duplikasi data pagu untuk kelurahan & tahun yang sama
            $table->unique(['tenant_id', 'tahun_siklus', 'id_wilayah'], 'unique_pagu_kelurahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_kelurahan');
    }
};