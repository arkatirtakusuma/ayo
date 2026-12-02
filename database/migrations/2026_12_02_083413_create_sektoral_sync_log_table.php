<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sektoral_sync_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->bigInteger('satudata_opd_id')->nullable();
            $table->bigInteger('satudata_dataset_id')->nullable();
            $table->string('action', 30); // PRODUSEN|DATASET|DETAIL|MANUAL_TRIGGER
            $table->string('status', 20); // SUKSES|GAGAL|SEBAGIAN
            $table->text('pesan')->nullable();
            $table->integer('durasi_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sektoral_sync_log');
    }
};