<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indexes = [
        'painting_checksheets' => [
            'idx_painting_plant_prod_lot' => '(plant_id, painting_date, painting_shift, no_lot)',
            'idx_painting_plant_no_lot'   => '(plant_id, no_lot)',
            'idx_painting_plant_inj_date' => '(plant_id, injection_date, injection_shift)',
        ],
        'double_tape_checksheets' => [
            'idx_doubletape_plant_plt_date' => '(plant_id, plating_date, plating_shift)',
            'idx_doubletape_plant_inj_date' => '(plant_id, injection_date, injection_shift)',
        ],
        'sub_assy_checksheets' => [
            'idx_subassy_plant_inj_date' => '(plant_id, injection_date, injection_shift)',
        ],
        'cross_cut_checksheets' => [
            'idx_crosscut_plant_no_lot' => '(plant_id, no_lot)',
        ],
        'durability_thickness_reports' => [
            'idx_durability_trial_tgl_cek' => '(is_trial, tanggal_cek)',
        ],
        'incoming_materials' => [
            'idx_inc_mat_plant_date'   => '(plant_id, date)',
            'idx_inc_mat_plant_datang' => '(plant_id, tanggal_datang)',
        ],
        'incoming_chemicals' => [
            'idx_inc_chem_plant_date'   => '(plant_id, date)',
            'idx_inc_chem_plant_datang' => '(plant_id, tanggal_datang)',
        ],
        'incoming_sub_parts' => [
            'idx_inc_sub_plant_date'   => '(plant_id, date)',
            'idx_inc_sub_plant_datang' => '(plant_id, tanggal_datang)',
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $defs) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($defs as $name => $columns) {
                $exists = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]);
                if (empty($exists)) {
                    DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$name}` {$columns}");
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $defs) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($defs as $name => $columns) {
                $exists = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]);
                if (!empty($exists)) {
                    DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
                }
            }
        }
    }
};
