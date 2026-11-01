<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->string('kode_konsep', 50)->nullable()->after('kode');
            $table->index(['tenant_id', 'kode_konsep'], 'idx_item_kamus_kode_konsep');
        });
    }

    public function down(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->dropIndex('idx_item_kamus_kode_konsep');
            $table->dropColumn('kode_konsep');
        });
    }
};