<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plating_part_balances')) {
            Schema::create('plating_part_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignUuid('plant_id')->constrained('plants')->restrictOnDelete();
                $table->foreignUuid('item_id')->constrained('items')->cascadeOnDelete();
                $table->foreignId('source_checksheet_id')->nullable()->constrained('plating_checksheets')->nullOnDelete();
                $table->date('plating_date');
                $table->string('plating_shift', 5);
                $table->string('no_lot', 50);
                $table->date('injection_date')->nullable();
                $table->string('injection_shift', 5)->nullable();
                $table->unsignedInteger('qty_awal_sisa')->default(0);
                $table->unsignedInteger('qty_sisa')->default(0);
                $table->string('status', 15)->default('OPEN'); // OPEN, COMPLETED, VOID
                $table->string('remarks', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['plant_id', 'item_id', 'status', 'plating_date', 'plating_shift', 'id'], 'idx_ppb_fifo_lookup');
                $table->index(['plant_id', 'plating_date', 'plating_shift', 'no_lot'], 'idx_ppb_lot_trace');
                $table->index('source_checksheet_id', 'idx_ppb_source_cs');
            });
        }

        if (!Schema::hasTable('plating_balance_usages')) {
            Schema::create('plating_balance_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('balance_id')->constrained('plating_part_balances')->cascadeOnDelete();
                $table->unsignedBigInteger('source_checksheet_id')->nullable();
                $table->string('source_no_lot', 50);
                $table->date('source_plating_date');
                $table->string('source_plating_shift', 5);
                $table->foreignId('target_checksheet_id')->constrained('plating_checksheets')->cascadeOnDelete();
                $table->unsignedInteger('qty_used');
                $table->unsignedInteger('qty_before');
                $table->unsignedInteger('qty_after');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('target_checksheet_id', 'idx_pbu_target');
                $table->index(['balance_id', 'target_checksheet_id'], 'idx_pbu_balance');
                $table->index('source_checksheet_id', 'idx_pbu_source');
            });
        }

        if (!Schema::hasTable('plating_part_balance_logs')) {
            Schema::create('plating_part_balance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('balance_id')->nullable()->constrained('plating_part_balances')->nullOnDelete();
                $table->string('plant_id', 50)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name')->nullable();
                $table->string('item_name')->nullable();
                $table->string('part_number')->nullable();
                $table->date('plating_date')->nullable();
                $table->string('plating_shift', 5)->nullable();
                $table->string('no_lot', 50)->nullable();
                $table->string('action_type', 25); // IN_CHECK, IN_MANUAL, OUT_USED, RESTORE_DELETE, ADJUST_MANUAL, VOID
                $table->integer('qty_before')->default(0);
                $table->integer('qty_change')->default(0);
                $table->integer('qty_after')->default(0);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index(['plant_id', 'created_at', 'id'], 'idx_ppbl_plant_created');
                $table->index('balance_id', 'idx_ppbl_balance');
            });
        }

        Schema::table('plating_checksheets', function (Blueprint $table) {
            if (!Schema::hasColumn('plating_checksheets', 'qty_from_balance')) {
                $table->unsignedInteger('qty_from_balance')->default(0)->after('total_ng');
            }
            if (!Schema::hasColumn('plating_checksheets', 'qty_leftover_out')) {
                $table->unsignedInteger('qty_leftover_out')->default(0)->after('qty_from_balance');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plating_checksheets', function (Blueprint $table) {
            if (Schema::hasColumn('plating_checksheets', 'qty_leftover_out')) {
                $table->dropColumn('qty_leftover_out');
            }
            if (Schema::hasColumn('plating_checksheets', 'qty_from_balance')) {
                $table->dropColumn('qty_from_balance');
            }
        });

        Schema::dropIfExists('plating_part_balance_logs');
        Schema::dropIfExists('plating_balance_usages');
        Schema::dropIfExists('plating_part_balances');
    }
};
