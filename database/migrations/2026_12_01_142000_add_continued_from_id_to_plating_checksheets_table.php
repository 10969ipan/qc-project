<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('plating_checksheets', 'continued_from_id')) {
            Schema::table('plating_checksheets', function (Blueprint $table) {
                $table->unsignedBigInteger('continued_from_id')->nullable()->after('no_lot');
            });
        }

        $existingIdx = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_continued_from'");
        if (empty($existingIdx)) {
            Schema::table('plating_checksheets', function (Blueprint $table) {
                $table->index('continued_from_id', 'idx_plating_continued_from');
            });
        }
    }

    public function down(): void
    {
        $existingIdx = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_continued_from'");
        if (!empty($existingIdx)) {
            Schema::table('plating_checksheets', function (Blueprint $table) {
                $table->dropIndex('idx_plating_continued_from');
            });
        }

        if (Schema::hasColumn('plating_checksheets', 'continued_from_id')) {
            Schema::table('plating_checksheets', function (Blueprint $table) {
                $table->dropColumn('continued_from_id');
            });
        }
    }
};
