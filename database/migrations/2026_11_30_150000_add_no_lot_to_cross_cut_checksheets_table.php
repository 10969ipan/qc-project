<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cross_cut_checksheets', function (Blueprint $table) {
            $table->string('no_lot', 100)->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->nullable()->after('production_shift');
            $table->index(['no_lot', 'production_shift', 'production_datetime'], 'idx_cross_cut_lot_trace');
        });
    }

    public function down(): void
    {
        Schema::table('cross_cut_checksheets', function (Blueprint $table) {
            $table->dropIndex('idx_cross_cut_lot_trace');
            $table->dropColumn('no_lot');
        });
    }
};
