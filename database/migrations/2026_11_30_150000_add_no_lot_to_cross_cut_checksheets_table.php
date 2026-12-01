<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ikuti charset & collation asli dari plating_checksheets.no_lot agar INNER JOIN index 100% terpakai di semua server
        $refCol = DB::selectOne("
            SELECT CHARACTER_SET_NAME as charset_name, COLLATION_NAME as collation_name
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plating_checksheets'
              AND COLUMN_NAME = 'no_lot'
            LIMIT 1
        ");

        $charset = $refCol->charset_name ?? 'utf8mb4';
        $collation = $refCol->collation_name ?? 'utf8mb4_unicode_ci';

        if (!Schema::hasColumn('cross_cut_checksheets', 'no_lot')) {
            Schema::table('cross_cut_checksheets', function (Blueprint $table) use ($charset, $collation) {
                $table->string('no_lot', 100)
                    ->charset($charset)
                    ->collation($collation)
                    ->nullable()
                    ->after('production_shift');
            });
        } else {
            DB::statement("ALTER TABLE cross_cut_checksheets MODIFY COLUMN no_lot VARCHAR(100) CHARACTER SET {$charset} COLLATE {$collation} NULL");
        }

        $existingIdx = DB::select("SHOW INDEX FROM cross_cut_checksheets WHERE Key_name = 'idx_cross_cut_lot_trace'");
        if (empty($existingIdx)) {
            Schema::table('cross_cut_checksheets', function (Blueprint $table) {
                $table->index(['no_lot', 'production_shift', 'production_datetime'], 'idx_cross_cut_lot_trace');
            });
        }
    }

    public function down(): void
    {
        $existingIdx = DB::select("SHOW INDEX FROM cross_cut_checksheets WHERE Key_name = 'idx_cross_cut_lot_trace'");
        if (!empty($existingIdx)) {
            Schema::table('cross_cut_checksheets', function (Blueprint $table) {
                $table->dropIndex('idx_cross_cut_lot_trace');
            });
        }

        if (Schema::hasColumn('cross_cut_checksheets', 'no_lot')) {
            Schema::table('cross_cut_checksheets', function (Blueprint $table) {
                $table->dropColumn('no_lot');
            });
        }
    }
};
