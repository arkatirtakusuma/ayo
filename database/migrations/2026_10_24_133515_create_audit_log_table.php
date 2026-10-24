<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()
                ->constrained('tenants')->nullOnDelete();
            $table->foreignId('aktor')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('aksi', 30);
            $table->string('entitas', 50);
            $table->unsignedBigInteger('id_entitas')->nullable();
            $table->jsonb('data_lama')->nullable();
            $table->jsonb('data_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('waktu');
            $table->timestamps();

            $table->index(['tenant_id', 'entitas', 'id_entitas']);
            $table->index(['tenant_id', 'aktor', 'waktu']);
            $table->index(['tenant_id', 'aksi', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};