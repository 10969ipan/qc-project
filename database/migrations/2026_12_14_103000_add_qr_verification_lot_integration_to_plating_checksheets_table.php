<?php

use App\Models\GeneralSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plating_checksheets')) {
            return;
        }

        Schema::table('plating_checksheets', function (Blueprint $table) {
            if (!Schema::hasColumn('plating_checksheets', 'is_qr_verification')) {
                $table->boolean('is_qr_verification')->default(false)->after('qrcode_verifikasi');
            }
            if (!Schema::hasColumn('plating_checksheets', 'qr_queue_closed_at')) {
                $table->timestamp('qr_queue_closed_at')->nullable()->after('no_lot');
            }
        });

        DB::statement("UPDATE plating_checksheets SET is_qr_verification = 1 WHERE qrcode IS NOT NULL AND qrcode != ''");

        $existingQueueIdx = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_qr_queue'");
        if (empty($existingQueueIdx)) {
            DB::statement("
                ALTER TABLE plating_checksheets
                ADD INDEX idx_plating_qr_queue (plant_id, is_qr_verification, item_id, qr_queue_closed_at, created_at)
            ");
        }

        $existingLotIdx = DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_qr_lot'");
        if (empty($existingLotIdx)) {
            DB::statement("
                ALTER TABLE plating_checksheets
                ADD INDEX idx_plating_plant_qr_lot (plant_id, is_qr_verification, plating_date, plating_shift, no_lot)
            ");
        }

        if (Schema::hasTable('general_settings')) {
            GeneralSetting::firstOrCreate(
                ['key' => 'plating_qr_queue_cutoff_at', 'plant_code' => 'karawang'],
                [
                    'category' => 'plating',
                    'value' => now()->toDateTimeString(),
                    'description' => 'Tanggal/waktu mulai antrean Open Lot Queue Verifikasi QR Code Plating (mencegah lot manual lama sebelum Go-Live masuk antrean).',
                ]
            );
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('plating_checksheets')) {
            return;
        }

        if (!empty(DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_qr_queue'"))) {
            DB::statement('ALTER TABLE plating_checksheets DROP INDEX idx_plating_qr_queue');
        }
        if (!empty(DB::select("SHOW INDEX FROM plating_checksheets WHERE Key_name = 'idx_plating_plant_qr_lot'"))) {
            DB::statement('ALTER TABLE plating_checksheets DROP INDEX idx_plating_plant_qr_lot');
        }

        Schema::table('plating_checksheets', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('plating_checksheets', 'is_qr_verification')) {
                $dropCols[] = 'is_qr_verification';
            }
            if (Schema::hasColumn('plating_checksheets', 'qr_queue_closed_at')) {
                $dropCols[] = 'qr_queue_closed_at';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
