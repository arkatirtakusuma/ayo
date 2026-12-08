<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_umum', function (Blueprint $table) {
            // Pilihan Provider: gemini, openai, deepseek
            $table->string('ai_provider', 50)->default('gemini')->after('gemini_chat_model');
            
            // Kredensial OpenAI
            $table->text('openai_api_key')->nullable()->after('ai_provider');
            $table->string('openai_chat_model', 100)->nullable()->after('openai_api_key');
            
            // Kredensial DeepSeek
            $table->text('deepseek_api_key')->nullable()->after('openai_chat_model');
            $table->string('deepseek_chat_model', 100)->nullable()->after('deepseek_api_key');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_umum', function (Blueprint $table) {
            $table->dropColumn([
                'ai_provider', 
                'openai_api_key', 'openai_chat_model', 
                'deepseek_api_key', 'deepseek_chat_model'
            ]);
        });
    }
};