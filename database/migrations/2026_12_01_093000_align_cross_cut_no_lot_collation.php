<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cross_cut_checksheets') || !Schema::hasColumn('cross_cut_checksheets', 'no_lot')) {
            return;
        }

        $refCol = DB::selectOne("
            SELECT CHARACTER_SET_NAME as charset_name, COLLATION_NAME as collation_name
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'plating_checksheets'
              AND COLUMN_NAME = 'no_lot'
            LIMIT 1
        ");

        $currCol = DB::selectOne("
            SELECT CHARACTER_SET_NAME as charset_name, COLLATION_NAME as collation_name
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'cross_cut_checksheets'
              AND COLUMN_NAME = 'no_lot'
            LIMIT 1
        ");

        if (!$refCol || !$currCol) {
            return;
        }

        $targetCharset = $refCol->charset_name ?? 'utf8mb4';
        $targetCollation = $refCol->collation_name ?? 'utf8mb4_unicode_ci';

        if ($currCol->charset_name !== $targetCharset || $currCol->collation_name !== $targetCollation) {
            DB::statement("ALTER TABLE cross_cut_checksheets MODIFY COLUMN no_lot VARCHAR(100) CHARACTER SET {$targetCharset} COLLATE {$targetCollation} NULL");
        }
    }

    public function down(): void
    {
        // Tidak ada rollback karena hanya penyelarasan collation mengikuti tabel referensi
    }
};
