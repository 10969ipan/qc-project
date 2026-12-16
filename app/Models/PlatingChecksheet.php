<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatingChecksheet extends Model
{
    use HasFactory, \App\Traits\HasPlantFilter;

    protected $table = 'plating_checksheets';

    protected $fillable = [
        'plant_id',
        'item_id',
        'qrcode',
        'part_code',
        'supplier_id',
        'quantity',
        'unique_code_id',
        'sap_code',
        'created_at',
        'date',
        'shift',
        'line',
        'total_qty',
        'sampling_qty',
        'total_ok',
        'total_ng',
        'qty_from_balance',
        'qty_leftover_out',
        'judgment',
        'operator_initials',
        'remarks',
        'next_proses',
        'defects', // JSON
        'approval_status',
        'kashift_qc',
        'kashift_approved_at',
        'supervisor_qc',
        'supervisor_approved_at',
        'asst_manager_qc',
        'asst_manager_approved_at',
        'manager_qc',
        'manager_approved_at',
        'cycle_time',
        'rejection_remarks',
        'injection_date',
        'injection_shift',
        'injection_initials',
        'plating_date',
        'plating_shift',
        'no_lot',
        'qr_queue_closed_at',
        'continued_from_id',
        'standard_cycle_time',
        'qrcode_verifikasi',
        'is_qr_verification',
    ];

    protected $casts = [
        'defects' => 'array',
        'date' => 'date',
        'injection_date' => 'date',
        'plating_date' => 'date',
        'qr_queue_closed_at' => 'datetime',
        'is_qr_verification' => 'boolean',
        'qty_from_balance' => 'integer',
        'qty_leftover_out' => 'integer',
        'kashift_approved_at' => 'datetime',
        'supervisor_approved_at' => 'datetime',
        'asst_manager_approved_at' => 'datetime',
        'manager_approved_at' => 'datetime',
    ];

    public function setInjectionInitialsAttribute($value)
    {
        $this->attributes['injection_initials'] = \App\Helpers\ChecksheetHelper::formatInitials($value);
    }

    public function setOperatorInitialsAttribute($value)
    {
        $this->attributes['operator_initials'] = \App\Helpers\ChecksheetHelper::formatInitials($value);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function platingCabutSplit()
    {
        return $this->belongsTo(PlatingCabutSplit::class, 'qrcode', 'generated_qrcode');
    }

    public function producedBalances()
    {
        return $this->hasMany(PlatingPartBalance::class, 'source_checksheet_id');
    }

    public function balanceUsages()
    {
        return $this->hasMany(PlatingBalanceUsage::class, 'target_checksheet_id');
    }

    private const QR_LOT_MANAGER_ROLES = [
        'admin',
        'karu_qc',
        'kashift',
        'kashift_plating',
        'supervisor',
        'supervisor_qc',
        'supervisor_plating',
        'asst_manager',
        'asst_manager_qc',
        'asst_manager_plating',
        'manager',
        'manager_qc',
        'manager_plating',
        'oshef',
    ];

    public static function canManageQrLot(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array(strtolower(trim((string) ($user->role ?? ''))), self::QR_LOT_MANAGER_ROLES, true);
    }

    /**
     * Cari baris checksheet plating manual dengan (plating_date, plating_shift, no_lot) yang sudah dipakai oleh part lain.
     */
    public static function findOtherPartLotRow($plantId, string $normDate, string $platingShift, string $noLot, $itemId, $ignoreId = null): ?self
    {
        return self::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
            ->where('is_qr_verification', 0)
            ->where('plating_date', $normDate)
            ->where('plating_shift', $platingShift)
            ->whereIn('no_lot', \App\Helpers\ChecksheetHelper::lotNumberVariants($noLot))
            ->where('item_id', '!=', $itemId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first(['id', 'item_id']);
    }
}
