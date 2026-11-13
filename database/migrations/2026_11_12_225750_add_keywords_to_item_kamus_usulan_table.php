<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            // Tambah kolom keywords setelah nama_item (tipe TEXT agar muat banyak kata)
            $table->text('keywords')->nullable()->after('nama_item');
        });
    }

    public function down(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->dropColumn('keywords');
        });
    }
};