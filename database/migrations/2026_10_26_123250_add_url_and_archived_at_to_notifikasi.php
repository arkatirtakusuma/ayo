<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->string('url', 255)->nullable()->after('pesan');
            $table->timestamp('archived_at')->nullable()->after('dibaca_pada');
            $table->index(['tenant_id', 'id_user', 'archived_at'], 'notifikasi_user_aktif_idx');
        });
    }

    public function down(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropIndex('notifikasi_user_aktif_idx');
            $table->dropColumn(['url', 'archived_at']);
        });
    }
};