<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plating_checksheets', function (Blueprint $table) {
            $table->index(['plating_date', 'plating_shift', 'no_lot'], 'idx_plating_lot_trace');
        });

        Schema::table('durability_thickness_reports', function (Blueprint $table) {
            $table->index(['production_date', 'shift', 'lot_no'], 'idx_durability_lot_trace');
        });
    }

    public function down(): void
    {
        Schema::table('plating_checksheets', function (Blueprint $table) {
            $table->dropIndex('idx_plating_lot_trace');
        });

        Schema::table('durability_thickness_reports', function (Blueprint $table) {
            $table->dropIndex('idx_durability_lot_trace');
        });
    }
};
