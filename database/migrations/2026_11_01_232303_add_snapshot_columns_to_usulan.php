<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->string('nama_item_snapshot')->nullable()->after('id_item_kamus');
            $table->decimal('harga_satuan_min_snapshot', 15, 2)->nullable()->after('nama_item_snapshot');
            $table->decimal('harga_satuan_max_snapshot', 15, 2)->nullable()->after('harga_satuan_min_snapshot');
            $table->string('satuan_snapshot', 50)->nullable()->after('harga_satuan_max_snapshot');
            $table->string('kode_item_snapshot', 50)->nullable()->after('satuan_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropColumn([
                'nama_item_snapshot',
                'harga_satuan_min_snapshot',
                'harga_satuan_max_snapshot',
                'satuan_snapshot',
                'kode_item_snapshot',
            ]);
        });
    }
};