<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plating_part_balances')) {
            return;
        }

        // 1. Composite B-Tree Indexes (Pilar 1 Optimization Blueprint) agar lookup saldo OPEN
        //    per plant maupun per item tetap O(log N) tanpa filesort meski histori membesar.
        $idxPlantStatus = DB::select("SHOW INDEX FROM plating_part_balances WHERE Key_name = 'idx_ppb_plant_status_updated'");
        if (empty($idxPlantStatus)) {
            DB::statement(
                'ALTER TABLE plating_part_balances ADD INDEX idx_ppb_plant_status_updated (plant_id, status, updated_at, id)'
            );
        }

        $idxItemStatus = DB::select("SHOW INDEX FROM plating_part_balances WHERE Key_name = 'idx_ppb_item_status_updated'");
        if (empty($idxItemStatus)) {
            DB::statement(
                'ALTER TABLE plating_part_balances ADD INDEX idx_ppb_item_status_updated (plant_id, item_id, status, updated_at, id)'
            );
        }

        // 2. Tutup saldo OPEN lama yang duplikat per (plant_id, item_id), simpan 1 paling update.
        DB::transaction(function () {
            $openRows = DB::table('plating_part_balances')
                ->where('status', 'OPEN')
                ->where('qty_sisa', '>', 0)
                ->orderBy('updated_at', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            if ($openRows->isEmpty()) {
                return;
            }

            $grouped = $openRows->groupBy(fn ($row) => $row->plant_id . '|' . $row->item_id);
            $hasLogsTable = Schema::hasTable('plating_part_balance_logs');
            $itemIds = $openRows->pluck('item_id')->unique()->values()->all();
            $itemsMap = DB::table('items')
                ->whereIn('id', $itemIds)
                ->get(['id', 'name', 'part_number'])
                ->keyBy('id');

            $now = now();
            $logRows = [];

            foreach ($grouped as $rows) {
                if ($rows->count() <= 1) {
                    continue;
                }

                $latest = $rows->first();
                $olderRows = $rows->slice(1);

                foreach ($olderRows as $old) {
                    $qtyBefore = (int) $old->qty_sisa;

                    DB::table('plating_part_balances')
                        ->where('id', $old->id)
                        ->update([
                            'qty_sisa' => 0,
                            'status' => 'SUPERSEDED',
                            'updated_at' => $now,
                        ]);

                    if ($hasLogsTable) {
                        $item = $itemsMap->get($old->item_id);
                        $logRows[] = [
                            'balance_id' => $old->id,
                            'plant_id' => $old->plant_id,
                            'user_id' => null,
                            'user_name' => 'System',
                            'item_name' => $item->name ?? '-',
                            'part_number' => $item->part_number ?? '-',
                            'plating_date' => $old->plating_date,
                            'plating_shift' => $old->plating_shift,
                            'no_lot' => $old->no_lot,
                            'action_type' => 'SUPERSEDED',
                            'qty_before' => $qtyBefore,
                            'qty_change' => -$qtyBefore,
                            'qty_after' => 0,
                            'description' => "Digantikan otomatis oleh saldo terbaru Lot {$latest->no_lot} ({$latest->qty_sisa} pcs)",
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            if ($hasLogsTable && !empty($logRows)) {
                DB::table('plating_part_balance_logs')->insert($logRows);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('plating_part_balances')) {
            return;
        }

        $idxPlantStatus = DB::select("SHOW INDEX FROM plating_part_balances WHERE Key_name = 'idx_ppb_plant_status_updated'");
        if (!empty($idxPlantStatus)) {
            DB::statement('ALTER TABLE plating_part_balances DROP INDEX idx_ppb_plant_status_updated');
        }

        $idxItemStatus = DB::select("SHOW INDEX FROM plating_part_balances WHERE Key_name = 'idx_ppb_item_status_updated'");
        if (!empty($idxItemStatus)) {
            DB::statement('ALTER TABLE plating_part_balances DROP INDEX idx_ppb_item_status_updated');
        }
    }
};
