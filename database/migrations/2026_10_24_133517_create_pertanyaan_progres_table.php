<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertanyaan_progres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_usulan')->constrained('usulan')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->timestamp('diajukan_pada');

            $table->foreignId('dijawab_oleh')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->text('jawaban')->nullable();
            $table->timestamp('dijawab_pada')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'id_usulan', 'diajukan_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertanyaan_progres');
    }
};