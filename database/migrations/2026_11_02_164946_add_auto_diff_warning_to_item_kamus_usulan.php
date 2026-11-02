<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->text('auto_diff_warning')->nullable()->after('status_perubahan');
        });
    }

    public function down(): void
    {
        Schema::table('item_kamus_usulan', function (Blueprint $table) {
            $table->dropColumn('auto_diff_warning');
        });
    }
};