<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plating_checksheets')) {
            return;
        }

        // Composite index untuk filter Plating (plant + plating_date + plating_shift + no_lot)
        $idxProdLot = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_prod_lot'");
        if (empty($idxProdLot)) {
            DB::statement(
                'ALTER TABLE plating_checksheets ADD INDEX idx_plating_plant_prod_lot (plant_id, plating_date, plating_shift, no_lot)'
            );
        }

        // Composite index untuk pencarian langsung berdasarkan No Lot tanpa mengisi Plating Date
        $idxNoLot = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_no_lot'");
        if (empty($idxNoLot)) {
            DB::statement(
                'ALTER TABLE plating_checksheets ADD INDEX idx_plating_plant_no_lot (plant_id, no_lot)'
            );
        }

        // Composite index untuk filter Injection Date + Shift
        $idxInjDate = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_inj_date'");
        if (empty($idxInjDate)) {
            DB::statement(
                'ALTER TABLE plating_checksheets ADD INDEX idx_plating_plant_inj_date (plant_id, injection_date, injection_shift)'
            );
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('plating_checksheets')) {
            return;
        }

        $idxProdLot = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_prod_lot'");
        if (!empty($idxProdLot)) {
            DB::statement('ALTER TABLE plating_checksheets DROP INDEX idx_plating_plant_prod_lot');
        }

        $idxNoLot = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_no_lot'");
        if (!empty($idxNoLot)) {
            DB::statement('ALTER TABLE plating_checksheets DROP INDEX idx_plating_plant_no_lot');
        }

        $idxInjDate = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_inj_date'");
        if (!empty($idxInjDate)) {
            DB::statement('ALTER TABLE plating_checksheets DROP INDEX idx_plating_plant_inj_date');
        }
    }
};
