<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->string('embedding_model', 50)
                ->nullable()
                ->after('embedding_vector');

            $table->timestamp('embedding_updated_at')
                ->nullable()
                ->after('embedding_model');
        });
    }

    public function down(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->dropColumn(['embedding_model', 'embedding_updated_at']);
        });
    }
};