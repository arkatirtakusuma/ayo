<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kamus_tahun_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('kamus_tahun_id')->constrained('kamus_tahun')->cascadeOnDelete();
            $table->smallInteger('tahun_kamus');
            $table->string('action', 20); // BUKA, TUTUP, REVERT_DRAFT
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('alasan')->nullable();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'tahun_kamus']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamus_tahun_log');
    }
};