<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_umum', function (Blueprint $table) {
            // Kredensial AI (Fallback ke .env)
            $table->text('gemini_api_key')->nullable()->after('aksara_jawa_path');
            $table->string('gemini_chat_model', 100)->nullable()->after('gemini_api_key');
            
            // Kredensial Dataset (Wajib diisi sendiri, region-specific)
            $table->text('satudata_proxy_token')->nullable()->after('gemini_chat_model');
            $table->text('bps_api_key')->nullable()->after('satudata_proxy_token');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_umum', function (Blueprint $table) {
            $table->dropColumn(['gemini_api_key', 'gemini_chat_model', 'satudata_proxy_token', 'bps_api_key']);
        });
    }
};