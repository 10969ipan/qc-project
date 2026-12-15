<?php

namespace App\Services;

use App\Models\PaintingChecksheet;
use App\Models\Item;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaintingChecksheetService extends BaseService
{
    use \App\Traits\ChecksheetServiceTrait;
    protected $googleSheetService;
    protected $notificationService;

    public function __construct(GoogleSheetService $googleSheetService, NotificationService $notificationService)
    {
        $this->googleSheetService = $googleSheetService;
        $this->notificationService = $notificationService;
    }

    public function getQuery(array $filters)
    {
        return $this->buildFilteredQuery($filters);
    }

    public function buildFilteredQuery(array $filters)
    {
        /** @var \Illuminate\Database\Eloquent\Builder $query */
        $query = PaintingChecksheet::with(['item'])->orderBy('date', 'desc')->orderBy('created_at', 'desc');

        if (isset($filters['plant'])) {
            $query->where($query->getModel()->getTable() . '.plant_id', $this->resolvePlantId($filters['plant']));
        }

        $dateType = $filters['date_type'] ?? 'qc';
        [$dateCol, $shiftCol] = match ($dateType) {
            'painting' => ['painting_checksheets.painting_date', 'painting_checksheets.painting_shift'],
            'injection' => ['painting_checksheets.injection_date', 'painting_checksheets.injection_shift'],
            default => ['painting_checksheets.date', 'painting_checksheets.shift'],
        };

        if (!empty($filters['start_date'])) {
            $query->where($dateCol, '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where($dateCol, '<=', $filters['end_date']);
        }

        if (!empty($filters['approval_status'])) {
            $this->applyApprovalStatusFilter($query, $filters['approval_status']);
        }

        if (!empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (!empty($filters['operator_initials'])) {
            $query->where('painting_checksheets.operator_initials', $filters['operator_initials']);
        }

        if (!empty($filters['customer'])) {
            $customer = $filters['customer'];
            $query->whereHas('item', function ($q) use ($customer) {
                $q->where('customer', $customer);
            });
        }

        if (!empty($filters['shift'])) {
            $query->where($shiftCol, $filters['shift']);
        }

        if (isset($filters['no_lot']) && trim((string) $filters['no_lot']) !== '') {
            $noLot = trim((string) $filters['no_lot']);
            $query->where('painting_checksheets.no_lot', 'like', "{$noLot}%");
        }

        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('item', function ($itemQuery) use ($searchTerm) {
                    $itemQuery->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('customer', 'like', "%{$searchTerm}%")
                        ->orWhere('part_number', 'like', "%{$searchTerm}%");
                })->orWhere('operator_initials', 'like', "%{$searchTerm}%");
            });
        }

        if (!empty($filters['qr_raw'])) {
            $qr = trim($filters['qr_raw']);
            $query->where(function ($q) use ($qr) {
                $q->where('painting_checksheets.qrcode', $qr)
                  ->orWhere('painting_checksheets.unique_code_id', $qr)
                  ->orWhere('painting_checksheets.sap_code', $qr)
                  ->orWhere('painting_checksheets.qrcode', 'like', "%{$qr}%");
            });
        }

        if (!empty($filters['entry_method'])) {
            if ($filters['entry_method'] === 'verification') {
                $query->whereNotNull('painting_checksheets.qrcode');
            } elseif ($filters['entry_method'] === 'regular') {
                $query->whereNull('painting_checksheets.qrcode');
            }
        }

        if (!empty($filters['id'])) {
            $query->where($query->getModel()->getTable() . '.id', $filters['id']);
        }

        if (!empty($filters['approval_method'])) {
            $table = $query->getModel()->getTable();
            if ($filters['approval_method'] === 'sampling') {
                $query->whereRaw("JSON_SEARCH({$table}.approval_methods, 'one', 'sampling') IS NOT NULL");
            } elseif ($filters['approval_method'] === 'bulk') {
                $query->where(function($q) use ($table) {
                    $q->whereNull("{$table}.approval_methods")
                      ->orWhereRaw("JSON_SEARCH({$table}.approval_methods, 'one', 'bulk') IS NOT NULL");
                });
            }
        }

        return $query;
    }

    public function getFilteredChecksheets(array $filters)
    {
        return $this->buildFilteredQuery($filters)->paginate(10)->withQueryString();
    }

    public function createChecksheet(array $data, callable $mapExportRow): array
    {
        DB::beginTransaction();
        try {
            $defects = $this->processDefects($data);

            $checksheet = PaintingChecksheet::create([
                'plant_id' => $this->resolvePlantId($data['plant_id'] ?? $data['plant'] ?? auth()->user()->plant_id),
                'item_id' => $data['item_id'],
                'qrcode' => $data['qrcode'] ?? null,
                'part_code' => $data['part_code'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'quantity' => $data['quantity'] ?? null,
                'unique_code_id' => $data['unique_code_id'] ?? null,
                'sap_code' => $data['sap_code'] ?? null,
                'qrcode_verifikasi' => $data['qrcode_verifikasi'] ?? null,
                'date' => $data['date'],
                'shift' => $data['shift'],
                'injection_date' => $data['injection_date'] ?? null,
                'injection_shift' => $data['injection_shift'] ?? null,
                'injection_initials' => $data['injection_initials'] ?? null,
                'painting_date' => $data['painting_date'] ?? null,
                'painting_shift' => $data['painting_shift'] ?? null,
                'line' => $data['line'],
                'total_qty' => $data['total_qty'],
                'sampling_qty' => $data['sampling_qty'] ?? $data['total_qty'],
                'total_ok' => $data['total_ok'],
                'total_ng' => $data['total_ng'],
                'judgment' => $data['judgment'],
                'operator_initials' => $data['operator_initials'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'next_proses' => $data['next_proses'] ?? null,
                'cycle_time' => $data['cycle_time'] ?? null,
                'no_lot' => $data['no_lot'] ?? null,
                'defects' => $defects,
                'standard_cycle_time' => $data['standard_cycle_time'] ?? Item::find($data['item_id'])->standard_cycle_time,
            ]);

            DB::commit();

            // Clear filter cache so dropdown options refresh immediately
            \Illuminate\Support\Facades\Cache::forget("painting_filter_init_{$checksheet->plant_id}");

            Log::info('Checksheet Painting berhasil dibuat', [
                'user_id' => auth()->id(),
                'checksheet_id' => $checksheet->id
            ]);


            $this->clearFilterCache($checksheet->plant_id);

            return [
                'checksheet' => $checksheet,
                'google_sheets_success' => false,
                'error' => null
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membuat checksheet Painting', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function updateChecksheet(int $id, array $data): PaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = PaintingChecksheet::findOrFail($id);

            $defects = $this->processDefects($data);
            
            $updateData = [
                'item_id' => $data['item_id'],
                'qrcode' => $data['qrcode'] ?? $checksheet->qrcode,
                'part_code' => $data['part_code'] ?? $checksheet->part_code,
                'supplier_id' => $data['supplier_id'] ?? $checksheet->supplier_id,
                'quantity' => $data['quantity'] ?? $checksheet->quantity,
                'unique_code_id' => $data['unique_code_id'] ?? $checksheet->unique_code_id,
                'sap_code' => $data['sap_code'] ?? $checksheet->sap_code,
                'qrcode_verifikasi' => $data['qrcode_verifikasi'] ?? $checksheet->qrcode_verifikasi,
                'date' => $data['date'],
                'shift' => $data['shift'],
                'injection_date' => !empty($data['injection_date']) ? $data['injection_date'] : null,
                'injection_shift' => !empty($data['injection_shift']) ? $data['injection_shift'] : null,
                'injection_initials' => $data['injection_initials'] ?? $checksheet->injection_initials,
                'painting_date' => !empty($data['painting_date']) ? $data['painting_date'] : null,
                'painting_shift' => !empty($data['painting_shift']) ? $data['painting_shift'] : null,
                'line' => $data['line'],
                'total_qty' => $data['total_qty'],
                'sampling_qty' => $data['sampling_qty'] ?? $data['total_qty'],
                'total_ok' => $data['total_ok'],
                'total_ng' => $data['total_ng'],
                'judgment' => $data['judgment'],
                'operator_initials' => $data['operator_initials'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'next_proses' => $data['next_proses'] ?? null,
                'cycle_time' => $data['cycle_time'] ?? $checksheet->cycle_time,
                'no_lot' => $data['no_lot'] ?? $checksheet->no_lot,
                'defects' => $defects,
            ];
            
            $checksheet->update($updateData);

            $this->clearFilterCache($checksheet->plant_id);

            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteChecksheet(int $id): bool
    {
        try {
            $checksheet = PaintingChecksheet::findOrFail($id);
            $plantId = $checksheet->plant_id;
            $deleted = $checksheet->delete();
            if ($deleted) {
                $this->clearFilterCache($plantId);
            }
            return $deleted;
        } catch (\Exception $e) {
            return false;
        }
    }

    protected function clearFilterCache($plantId)
    {
        if ($plantId) {
            \Illuminate\Support\Facades\Cache::forget("painting_filter_init_{$plantId}");
        }
    }

    public function updateApprovalStatus(int $id, array $data): PaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = PaintingChecksheet::findOrFail($id);

            $this->processFullApprovalUpdate($checksheet, $data);

            $checksheet->save();
            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getDailyRecap(array $filters)
    {
        $query = PaintingChecksheet::with('item')
            ->whereNotNull('qrcode') // Verification only
            ->select(
                'item_id',
                'shift',
                DB::raw('MIN(total_qty) as packing_size'),
                DB::raw('COUNT(*) as total_packing'),
                DB::raw('SUM(total_qty) as total_qty_sum'),
                DB::raw('SUM(total_qty - total_ng) as total_ok_sum'),
                DB::raw('SUM(total_ng) as total_ng_sum')
            )
            ->groupBy('item_id', 'shift');

        if (isset($filters['plant'])) {
            $query->where('plant_id', $this->resolvePlantId($filters['plant']));
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('date', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->whereDate('date', '<=', $filters['end_date']);
        }

        if (empty($filters['start_date']) && empty($filters['end_date'])) {
            if (!empty($filters['date'])) {
                $query->whereDate('date', $filters['date']);
            } else {
                $query->whereDate('date', now()->toDateString());
            }
        }

        if (!empty($filters['shift'])) {
            $query->where('shift', $filters['shift']);
        }

        return $query->get();
    }

    public function getInspectorDailyRecap(array $filters)
    {
        $query = PaintingChecksheet::query()
            ->join('items', 'painting_checksheets.item_id', '=', 'items.id')
            ->where(function($q) {
                $q->whereNull('painting_checksheets.qrcode')
                  ->orWhere('painting_checksheets.qrcode', '');
            })
            ->select(
                'painting_checksheets.operator_initials',
                'painting_checksheets.item_id',
                DB::raw('SUM(painting_checksheets.total_qty) as total_qty_sum'),
                DB::raw('SUM(painting_checksheets.cycle_time) as total_act'),
                DB::raw('COALESCE(MAX(painting_checksheets.standard_cycle_time), MAX(items.standard_cycle_time)) as sct'),
                DB::raw('COUNT(*) as total_entries')
            )
            ->groupBy('painting_checksheets.operator_initials', 'painting_checksheets.item_id');

        if (isset($filters['plant'])) {
            $query->where('painting_checksheets.plant_id', $this->resolvePlantId($filters['plant']));
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('painting_checksheets.date', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->whereDate('painting_checksheets.date', '<=', $filters['end_date']);
        }

        if (!empty($filters['shift'])) {
            $query->where('painting_checksheets.shift', $filters['shift']);
        }
        
        $query->with('item')->orderBy('painting_checksheets.operator_initials');

        return $query->get()->map(function($row) {
            $act_min = ($row->total_act ?? 0) / 60;
            $sct_min = (float) ($row->sct ?? 0); // In minutes
            $total_qty = (float) ($row->total_qty_sum ?? 0);

            // Target = Actual Duration (Min) / Standard Cycle Time (Min) -- Sama dengan Excel: IFERROR(AKT. DURASI / STD CT, "")
            // Plus/Minus = ((TOTAL (PCS) * STD CT (MENIT)) - AKT. DURASI (MENIT)) / 5
            if ($sct_min > 0 && $act_min > 0) {
                $target = $act_min / $sct_min;
                $row->target = round($target);

                $plusMinus = (($total_qty * $sct_min) - $act_min) / 5;
                $row->plus_minus = round($plusMinus);
            } else {
                $row->target = 0;
                $row->plus_minus = 0;
            }
            
            return $row;
        });
    }

    /**
     * Get NG daily recap per item for NG tracking and percentage calculation
     */
    public function getNgDailyRecap(array $filters)
    {
        $baseQuery = PaintingChecksheet::with('item')
            ->where('plant_id', $this->resolvePlantId($filters['plant'] ?? 'karawang'));

        if (!empty($filters['start_date'])) {
            $baseQuery->whereDate('date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $baseQuery->whereDate('date', '<=', $filters['end_date']);
        }

        if (empty($filters['start_date']) && empty($filters['end_date'])) {
            if (!empty($filters['date'])) {
                $baseQuery->whereDate('date', $filters['date']);
            } else {
                $baseQuery->whereDate('date', now()->toDateString());
            }
        }

        if (!empty($filters['shift'])) {
            $baseQuery->where('shift', $filters['shift']);
        }

        if (!empty($filters['operator_initials'])) {
            $baseQuery->where('operator_initials', $filters['operator_initials']);
        }

        $allChecksheets = $baseQuery->get();
        $grouped = $allChecksheets->groupBy('item_id');

        $result = collect();

        foreach ($grouped as $itemId => $items) {
            $totalQtySum = $items->sum('total_qty');
            $totalNgSum = $items->sum('total_ng');

            if ($totalNgSum <= 0 || $totalQtySum <= 0) {
                continue;
            }

            $first = $items->first();

            $defectsSummary = [];
            foreach ($items as $c) {
                if ($c->total_ng <= 0) continue;
                $defectsData = is_array($c->defects) ? $c->defects : json_decode($c->defects, true);
                if (is_array($defectsData)) {
                    foreach ($defectsData as $d) {
                        if (is_array($d) && isset($d['type'])) {
                            $type = $d['type'];
                            $qty = (int)($d['qty'] ?? 1);
                            $defectsSummary[$type] = ($defectsSummary[$type] ?? 0) + $qty;
                        } elseif (is_string($d)) {
                            $defectsSummary[$d] = ($defectsSummary[$d] ?? 0) + 1;
                        }
                    }
                }
            }

            $defectsList = collect();
            $maxPct = 0;
            foreach ($defectsSummary as $defectType => $defectQty) {
                $percentage = ($defectQty / $totalQtySum) * 100;
                if ($percentage > $maxPct) {
                    $maxPct = $percentage;
                }
                $defectsList->push((object)[
                    'defect_type' => $defectType,
                    'defect_qty' => $defectQty,
                    'percentage' => round($percentage, 2)
                ]);
            }

            $defectsList = $defectsList->sortByDesc('percentage')->values();

            $result->push((object)[
                'item_id' => $itemId,
                'item' => $first->item,
                'total_qty_sum' => $totalQtySum,
                'total_ng_sum' => $totalNgSum,
                'max_percentage' => round($maxPct, 2),
                'defects' => $defectsList
            ]);
        }

        return $result;
    }
}
