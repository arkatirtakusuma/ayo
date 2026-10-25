<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_terkait', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan_a')->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_usulan_b')->constrained('usulan')->cascadeOnDelete();

            $table->enum('jenis', ['DUPLIKAT', 'TERKAIT', 'LANJUTAN']);

            $table->decimal('skor_teks', 5, 4)->nullable();
            $table->decimal('skor_spasial', 5, 4)->nullable();
            $table->decimal('skor_gabungan', 5, 4)->nullable();
            $table->decimal('jarak_meter', 10, 2)->nullable();

            $table->foreignId('ditandai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditandai_pada')->nullable();
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['tenant_id', 'id_usulan_a', 'id_usulan_b']);
            $table->index(['tenant_id', 'id_usulan_a']);
            $table->index(['tenant_id', 'id_usulan_b']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_terkait');
    }
};