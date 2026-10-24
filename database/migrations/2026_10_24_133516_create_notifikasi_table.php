<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_usulan')->nullable()
                ->constrained('usulan')->nullOnDelete();
            $table->string('jenis', 50);
            $table->text('pesan');
            $table->string('kanal', 20)->default('IN_APP');
            $table->timestamp('terkirim_pada')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id_user', 'dibaca_pada']);
            $table->index(['tenant_id', 'id_usulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};