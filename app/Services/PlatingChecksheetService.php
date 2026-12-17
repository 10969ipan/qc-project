<?php

namespace App\Services;

use App\Helpers\ChecksheetHelper;
use App\Http\Controllers\ItemController;
use App\Models\GeneralSetting;
use App\Models\Item;
use App\Models\PlatingChecksheet;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PlatingChecksheetService extends BaseService
{
    use \App\Traits\ChecksheetServiceTrait;
    protected $googleSheetService;
    protected $notificationService;
    protected $balanceService;

    public function __construct(
        GoogleSheetService $googleSheetService,
        NotificationService $notificationService,
        PlatingBalanceService $balanceService
    ) {
        $this->googleSheetService = $googleSheetService;
        $this->notificationService = $notificationService;
        $this->balanceService = $balanceService;
    }

    public function getQuery(array $filters)
    {
        return $this->buildFilteredQuery($filters);
    }

    public function buildFilteredQuery(array $filters)
    {
        /** @var \Illuminate\Database\Eloquent\Builder $query */
        $query = PlatingChecksheet::with([
            'item',
            'platingCabutSplit.cabutRecord.pasangRecord',
        ])->orderBy('date', 'desc')->orderBy('created_at', 'desc');

        if (isset($filters['plant'])) {
            $query->where($query->getModel()->getTable() . '.plant_id', $this->resolvePlantId($filters['plant']));
        }

        $dateType = strtolower(trim((string) ($filters['date_type'] ?? 'qc')));
        [$dateCol, $shiftCol] = match ($dateType) {
            'plating' => ['plating_checksheets.plating_date', 'plating_checksheets.plating_shift'],
            'injection' => ['plating_checksheets.injection_date', 'plating_checksheets.injection_shift'],
            default => ['plating_checksheets.date', 'plating_checksheets.shift'],
        };

        if (!empty($filters['start_date'])) {
            $query->where($dateCol, '>=', trim((string) $filters['start_date']));
        }

        if (!empty($filters['end_date'])) {
            $query->where($dateCol, '<=', trim((string) $filters['end_date']));
        }

        if (!empty($filters['approval_status'])) {
            $this->applyApprovalStatusFilter($query, $filters['approval_status']);
        }

        if (!empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (!empty($filters['operator_initials'])) {
            $query->where('plating_checksheets.operator_initials', $filters['operator_initials']);
        }

        if (!empty($filters['customer'])) {
            $customer = $filters['customer'];
            $query->whereHas('item', function ($q) use ($customer) {
                $q->where('customer', $customer);
            });
        }

        if (!empty($filters['shift'])) {
            $query->where($shiftCol, trim((string) $filters['shift']));
        }

        if (isset($filters['no_lot']) && trim((string) $filters['no_lot']) !== '') {
            $query->where('plating_checksheets.no_lot', trim((string) $filters['no_lot']));
        }

        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $allowLotSearch = !empty($filters['allow_lot_search']);
            $query->where(function ($q) use ($searchTerm, $allowLotSearch) {
                $q->whereHas('item', function ($itemQuery) use ($searchTerm) {
                    $itemQuery->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('customer', 'like', "%{$searchTerm}%")
                        ->orWhere('part_number', 'like', "%{$searchTerm}%");
                })->orWhere('operator_initials', 'like', "%{$searchTerm}%");

                if ($allowLotSearch) {
                    $q->orWhere('plating_checksheets.no_lot', 'like', "%{$searchTerm}%");
                }
            });
        }

        if (!empty($filters['trace_status'])) {
            app(LotTraceabilityService::class)->applyPlatingTraceStatusFilter(
                $query,
                $filters['trace_status']
            );
        }

        if (!empty($filters['qr_raw'])) {
            $qr = trim($filters['qr_raw']);
            $query->where(function ($q) use ($qr) {
                $q->where('plating_checksheets.qrcode', $qr)
                  ->orWhere('plating_checksheets.unique_code_id', $qr)
                  ->orWhere('plating_checksheets.sap_code', $qr)
                  ->orWhere('plating_checksheets.qrcode', 'like', "%{$qr}%");
            });
        }

        if (!empty($filters['entry_method'])) {
            if ($filters['entry_method'] === 'verification') {
                $query->where('plating_checksheets.is_qr_verification', 1);
            } elseif ($filters['entry_method'] === 'regular') {
                $query->where('plating_checksheets.is_qr_verification', 0);
            }
        }

        if (!empty($filters['id'])) {
            $query->where($query->getModel()->getTable() . '.id', $filters['id']);
        }

        if (!empty($filters['approval_method'])) {
            $method = strtolower($filters['approval_method']);
            $table = $query->getModel()->getTable();
            if ($method === 'sampling') {
                $query->whereRaw("JSON_SEARCH({$table}.approval_methods, 'one', 'sampling') IS NOT NULL");
            } elseif ($method === 'bulk') {
                $query->where(function($q) use ($table) {
                    $q->whereRaw("JSON_SEARCH({$table}.approval_methods, 'one', 'bulk') IS NOT NULL")
                      ->orWhere(function($legacyQ) use ($table) {
                          $legacyQ->whereNull("{$table}.approval_methods")
                                  ->where(function($sub) use ($table) {
                                      $sub->whereNotNull("{$table}.kashift_qc")
                                          ->orWhereNotNull("{$table}.supervisor_qc")
                                          ->orWhereNotNull("{$table}.asst_manager_qc")
                                          ->orWhereNotNull("{$table}.manager_qc");
                                  });
                      });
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

            $plantId = (string) $this->resolvePlantId($data['plant_id'] ?? $data['plant'] ?? auth()->user()->plant_id);
            $isTrueScan = !empty($data['is_scanned']) && !empty($data['qrcode']);
            $qtyLeftoverOut = $isTrueScan ? 0 : max(0, (int) ($data['qty_leftover_out'] ?? 0));
            $totalOk = $isTrueScan
                ? max(0, (int) $data['total_qty'] - (int) $data['total_ng'])
                : (int) $data['total_ok'];

            $selectedItem = !isset($data['standard_cycle_time'])
                ? Item::find($data['item_id'], ['id', 'name', 'standard_cycle_time'])
                : null;

            $checksheet = PlatingChecksheet::create([
                'plant_id' => $plantId,
                'item_id' => $data['item_id'],
                'qrcode' => $data['qrcode'] ?? null,
                'part_code' => $data['part_code'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'quantity' => $data['quantity'] ?? null,
                'unique_code_id' => $data['unique_code_id'] ?? null,
                'sap_code' => $data['sap_code'] ?? null,
                'qrcode_verifikasi' => $data['qrcode_verifikasi'] ?? null,
                'is_qr_verification' => $isTrueScan ? 1 : 0,
                'date' => $data['date'],
                'shift' => $data['shift'],
                'injection_date' => $data['injection_date'] ?? null,
                'injection_shift' => $data['injection_shift'] ?? null,
                'injection_initials' => $data['injection_initials'] ?? null,
                'plating_date' => $data['plating_date'] ?? null,
                'plating_shift' => $data['plating_shift'] ?? null,
                'line' => $data['line'],
                'total_qty' => $data['total_qty'],
                'sampling_qty' => $data['sampling_qty'] ?? $data['total_qty'],
                'total_ok' => $totalOk,
                'total_ng' => $data['total_ng'],
                'qty_from_balance' => 0,
                'qty_leftover_out' => $qtyLeftoverOut,
                'judgment' => $data['judgment'],
                'operator_initials' => $data['operator_initials'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'next_proses' => $data['next_proses'] ?? null,
                'cycle_time' => $data['cycle_time'] ?? null,
                'no_lot' => $data['no_lot'] ?? null,
                'continued_from_id' => $data['continued_from_id'] ?? null,
                'defects' => $defects,
                'standard_cycle_time' => $data['standard_cycle_time'] ?? $selectedItem?->standard_cycle_time,
            ]);

            if ($selectedItem) {
                $checksheet->setRelation('item', $selectedItem);
            }

            if (!$isTrueScan) {
                $qtyFromBalance = $this->balanceService->consumeBalances(
                    $checksheet,
                    $data['balance_usages'] ?? [],
                    $plantId
                );
                if ($qtyFromBalance > 0) {
                    $checksheet->qty_from_balance = $qtyFromBalance;
                    $checksheet->save();
                }

                if ($qtyLeftoverOut > 0) {
                    $this->balanceService->recordLeftoverOutput($checksheet, $qtyLeftoverOut, $plantId);
                }
            }

            DB::commit();

            $this->clearFilterCache($checksheet->plant_id);

            Log::info('Checksheet Plating berhasil dibuat', [
                'user_id' => auth()->id(),
                'checksheet_id' => $checksheet->id
            ]);


            return [
                'checksheet' => $checksheet,
                'google_sheets_success' => false,
                'error' => null
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membuat checksheet Plating', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function updateChecksheet(int $id, array $data): PlatingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = PlatingChecksheet::findOrFail($id);

            $defects = $this->processDefects($data);
            $isTrueScan = !empty($checksheet->qrcode);

            $updateData = [
                'item_id' => $data['item_id'],
                'qrcode' => $data['qrcode'] ?? $checksheet->qrcode,
                'part_code' => $data['part_code'] ?? $checksheet->part_code,
                'supplier_id' => $data['supplier_id'] ?? $checksheet->supplier_id,
                'quantity' => $data['quantity'] ?? $checksheet->quantity,
                'unique_code_id' => $data['unique_code_id'] ?? $checksheet->unique_code_id,
                'sap_code' => $data['sap_code'] ?? $checksheet->sap_code,
                'qrcode_verifikasi' => $data['qrcode_verifikasi'] ?? $checksheet->qrcode_verifikasi,
                'is_qr_verification' => $isTrueScan ? 1 : 0,
                'date' => $data['date'],
                'shift' => $data['shift'],
                'injection_date' => $data['injection_date'] ?? null,
                'injection_shift' => $data['injection_shift'] ?? null,
                'injection_initials' => $data['injection_initials'] ?? $checksheet->injection_initials,
                'plating_date' => $data['plating_date'] ?? null,
                'plating_shift' => $data['plating_shift'] ?? null,
                'line' => $data['line'],
                'total_qty' => $data['total_qty'],
                'sampling_qty' => $data['sampling_qty'] ?? $data['total_qty'],
                'total_ok' => $isTrueScan ? max(0, (int) $data['total_qty'] - (int) $data['total_ng']) : $data['total_ok'],
                'total_ng' => $data['total_ng'],
                'judgment' => $data['judgment'],
                'operator_initials' => $data['operator_initials'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'next_proses' => $data['next_proses'] ?? null,
                'cycle_time' => $data['cycle_time'] ?? $checksheet->cycle_time,
                'no_lot' => $data['no_lot'] ?? $checksheet->no_lot,
                'defects' => $defects,
            ];

            $oldItemId = (string) $checksheet->item_id;
            $oldLeftoverOut = (int) ($checksheet->qty_leftover_out ?? 0);
            $newLeftoverOut = $isTrueScan
                ? 0
                : (array_key_exists('qty_leftover_out', $data) ? max(0, (int) ($data['qty_leftover_out'] ?? 0)) : $oldLeftoverOut);
            $newUsages = (!$isTrueScan && !empty($data['sync_balance_usages'])) ? ($data['balance_usages'] ?? []) : null;

            if (!$isTrueScan && (string) $data['item_id'] !== $oldItemId && $checksheet->balanceUsages()->exists()) {
                throw new \RuntimeException('Item Part tidak dapat diubah karena checksheet ini sudah menggabungkan Balance Part dari lot sebelumnya.');
            }

            $checksheet->update($updateData);

            if (!$isTrueScan) {
                $this->balanceService->syncOnUpdate(
                    $checksheet,
                    $oldLeftoverOut,
                    $newLeftoverOut,
                    $newUsages,
                    (string) $checksheet->plant_id
                );
            }

            DB::commit();
            $this->clearFilterCache($checksheet->plant_id);
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteChecksheet(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $checksheet = PlatingChecksheet::findOrFail($id);
            $plantId = $checksheet->plant_id;

            $this->balanceService->handleChecksheetDelete($checksheet);

            $res = $checksheet->delete();
            if ($res) {
                $this->clearFilterCache($plantId);
            }
            return (bool) $res;
        });
    }

    protected function clearFilterCache($plantId)
    {
        if ($plantId) {
            \Illuminate\Support\Facades\Cache::forget("plating_filter_init_{$plantId}");
            \Illuminate\Support\Facades\Cache::forget("plating_filter_items_{$plantId}");
            \Illuminate\Support\Facades\Cache::forget("plating_filter_cust_{$plantId}");
        }
    }

    public function updateApprovalStatus(int $id, array $data): PlatingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = PlatingChecksheet::findOrFail($id);

            $this->processFullApprovalUpdate($checksheet, $data);

            $checksheet->save();
            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get daily recap for verification data
     *
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getDailyRecap(array $filters)
    {
        $query = PlatingChecksheet::with('item')
            ->where('is_qr_verification', 1) // Verification only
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

    /**
     * Get daily recap per inspector for performance tracking
     */
    public function getInspectorDailyRecap(array $filters)
    {
        $query = PlatingChecksheet::query()
            ->join('items', 'plating_checksheets.item_id', '=', 'items.id')
            ->where('plating_checksheets.is_qr_verification', 0)
            ->select(
                'plating_checksheets.operator_initials',
                'plating_checksheets.item_id',
                DB::raw('SUM(plating_checksheets.total_qty) as total_qty_sum'),
                DB::raw('SUM(plating_checksheets.cycle_time) as total_act'),
                DB::raw('COALESCE(MAX(plating_checksheets.standard_cycle_time), MAX(items.standard_cycle_time)) as sct'),
                DB::raw('COUNT(*) as total_entries')
            )
            ->groupBy('plating_checksheets.operator_initials', 'plating_checksheets.item_id');

        if (isset($filters['plant'])) {
            $query->where('plating_checksheets.plant_id', $this->resolvePlantId($filters['plant']));
        }

        if (!empty($filters['start_date'])) {
            $query->whereDate('plating_checksheets.date', '>=', $filters['start_date']);
        }
        
        if (!empty($filters['end_date'])) {
            $query->whereDate('plating_checksheets.date', '<=', $filters['end_date']);
        }

        if (!empty($filters['shift'])) {
            $query->where('plating_checksheets.shift', $filters['shift']);
        }
        
        $query->with('item')->orderBy('plating_checksheets.operator_initials');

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
        $baseQuery = PlatingChecksheet::with('item')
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

    /**
     * Batas waktu efektif antrean Open Lot Queue: maksimal 24 jam terakhir dan tidak mendahului Go-Live Cutoff.
     */
    public function getOpenLotQueueCutoff(string $plantCode = 'karawang'): Carbon
    {
        $windowCutoff = now()->subHours(24);
        $goLiveRaw = GeneralSetting::where('key', 'plating_qr_queue_cutoff_at')
            ->where('plant_code', strtolower($plantCode ?: 'karawang'))
            ->value('value');

        if (!empty($goLiveRaw)) {
            try {
                $goLiveAt = Carbon::parse($goLiveRaw);
                if ($goLiveAt->gt($windowCutoff)) {
                    return $goLiveAt;
                }
            } catch (\Throwable) {
                // Abaikan format tanggal invalid dan pakai batas 24 jam
            }
        }

        return $windowCutoff;
    }

    /**
     * Validasi ketat struktur string QR Plating (tepat 5 segmen, atau 6 segmen format CBT-).
     *
     * @return array{valid: bool, message?: string, is_cbt?: bool, part_code?: string, supplier_id?: string, quantity?: int, unique_code_id?: string, sap_code?: string}
     */
    public static function parseStrictPlatingQr(string $qrCode): array
    {
        $raw = trim($qrCode);
        if ($raw === '' || !str_contains($raw, '|')) {
            return [
                'valid' => false,
                'message' => 'Format QR tidak valid. Harus berformat: part|supplier|qty|unique_id|sap',
            ];
        }

        $parts = array_map('trim', explode('|', $raw));
        $count = count($parts);

        if ($count === 6 && str_starts_with($parts[5], 'CBT-')) {
            $partCode = $parts[0];
            $supplierId = $parts[1];
            $qtyStr = $parts[4];
            $lotCabut = $parts[3];
            $uniqueCodeId = $lotCabut !== '' ? "{$lotCabut}|{$parts[5]}" : '';
            $sapCode = $partCode;
            $isCbt = true;
        } elseif ($count === 5) {
            $partCode = $parts[0];
            $supplierId = $parts[1];
            $qtyStr = $parts[2];
            $uniqueCodeId = $parts[3];
            $sapCode = $parts[4];
            $isCbt = false;
        } else {
            return [
                'valid' => false,
                'message' => "Format QR tidak valid: harus tepat 5 segmen (Part|Supplier|Qty|UniqueID|SAP), terdeteksi {$count} segmen.",
            ];
        }

        if ($partCode === '' || $supplierId === '' || $uniqueCodeId === '' || $sapCode === '') {
            return [
                'valid' => false,
                'message' => 'Format QR tidak lengkap: Segmen Part, Supplier, Unique ID, dan Kode SAP wajib terisi.',
            ];
        }

        if (!preg_match('/^\d+$/', $qtyStr) || (int) $qtyStr <= 0) {
            return [
                'valid' => false,
                'message' => 'Format QR tidak valid: Qty pada segmen jumlah wajib berupa angka bulat lebih dari 0.',
            ];
        }

        return [
            'valid' => true,
            'is_cbt' => $isCbt,
            'part_code' => $partCode,
            'supplier_id' => $supplierId,
            'quantity' => (int) $qtyStr,
            'unique_code_id' => $uniqueCodeId,
            'sap_code' => $sapCode,
        ];
    }

    /**
     * Pastikan identitas QR (SAP & Part Code) konsisten dengan item yang dipilih dan tidak tertukar dengan item Plating lain.
     */
    public static function validateQrItemIdentity(
        string $itemId,
        string $partCode,
        string $sapCode,
        bool $isCbt,
        ?string $plantId = null
    ): ?string {
        $selectedItem = Item::withoutGlobalScope('plant')->find($itemId);
        if (!$selectedItem) {
            return 'Item yang dipilih tidak ditemukan di master item.';
        }

        $norm = static fn (?string $val): string => preg_replace('/[^A-Za-z0-9]/', '', strtoupper((string) ($val ?? ''))) ?? '';
        $targetPart = $norm($partCode);
        $targetSap = $norm($sapCode);
        $itemSap = $norm($selectedItem->sap_code);
        $itemPart = $norm($selectedItem->part_number);
        $itemName = $norm($selectedItem->name);

        $partMatchesItem = $targetPart !== '' && (
            $targetPart === $itemPart
            || $targetPart === $itemName
        );

        if (!$isCbt && $targetSap !== '' && $itemSap !== '' && $targetSap !== $itemSap) {
            // Izinkan kode SAP berbeda dari master jika Part cocok dengan item ini dan kode SAP tsb bukan milik item Plating lain
            if (!$partMatchesItem) {
                return "Kode SAP pada QR ({$sapCode}) tidak sesuai dengan item ({$selectedItem->name} • SAP: {$selectedItem->sap_code}).";
            }

            $sapOwner = Item::withoutGlobalScope('plant')
                ->whereHas('category', fn ($q) => $q->where('name', 'Plating'))
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->whereNotNull('sap_code')
                ->where('sap_code', '!=', '')
                ->where('id', '!=', $selectedItem->id)
                ->get(['id', 'name', 'sap_code'])
                ->first(fn ($other) => $norm($other->sap_code) === $targetSap);

            if ($sapOwner) {
                return "Konflik Label QR: Kode SAP ({$sapCode}) milik {$sapOwner->name}, bukan {$selectedItem->name}.";
            }
        }

        if ($isCbt && $targetPart !== '' && $targetPart !== $itemPart && $targetPart !== $itemSap && $targetPart !== $itemName) {
            return "Kode Part pada QR CBT ({$partCode}) tidak sesuai dengan item ({$selectedItem->name}).";
        }

        if ($targetPart !== '' && $targetPart !== $itemPart && $targetPart !== $itemName) {
            $platingCandidates = Item::withoutGlobalScope('plant')
                ->whereHas('category', fn ($q) => $q->where('name', 'Plating'))
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->whereNotNull('part_number')
                ->where('part_number', '!=', '')
                ->where('id', '!=', $selectedItem->id)
                ->get(['id', 'name', 'part_number']);

            foreach ($platingCandidates as $other) {
                if ($norm($other->part_number) === $targetPart) {
                    return "Konflik Label QR: Kode Part ({$partCode}) milik {$other->name} ({$other->part_number}), sedangkan Kode SAP ({$sapCode}) milik {$selectedItem->name} ({$selectedItem->part_number}).";
                }
            }
        }

        return null;
    }

    /**
     * Cek validitas struktur, konsistensi item, keunikan QR, serta ambil daftar lot terbuka & lot 24 jam terakhir.
     */
    public function resolveQrLotContext(
        string $qrCode,
        ?string $itemId,
        ?string $plantInput = 'karawang',
        ?array $lockedLot = null
    ): array
    {
        $parsed = self::parseStrictPlatingQr($qrCode);
        if (!$parsed['valid']) {
            return [
                'status' => 400,
                'payload' => [
                    'success' => false,
                    'message' => $parsed['message'],
                ],
            ];
        }

        $uniqCheck = ItemController::inspectQrUniqueness($qrCode);
        if ($uniqCheck['status'] !== 200 || empty($uniqCheck['payload']['unique'])) {
            return $uniqCheck;
        }

        $candidates = ['open_lots' => [], 'available_lots' => []];
        if (!empty($itemId)) {
            $plantId = (string) $this->resolvePlantId($plantInput ?: 'karawang');
            $identityError = self::validateQrItemIdentity(
                (string) $itemId,
                (string) $parsed['part_code'],
                (string) $parsed['sap_code'],
                (bool) $parsed['is_cbt'],
                $plantId
            );
            if ($identityError !== null) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => $identityError,
                    ],
                ];
            }

            $lockedDate = trim((string) ($lockedLot['plating_date'] ?? ''));
            $lockedShift = trim((string) ($lockedLot['plating_shift'] ?? ''));
            $lockedNoLot = trim((string) ($lockedLot['no_lot'] ?? ''));
            $fastCandidates = null;
            if ($lockedDate !== '' && $lockedShift !== '' && $lockedNoLot !== '') {
                $lockedSummary = $this->getLotQrProgress($plantId, (string) $itemId, $lockedDate, $lockedShift, $lockedNoLot, false);
                if ($lockedSummary !== null && !empty($lockedSummary['has_manual_target']) && ($lockedSummary['status'] ?? '') === 'open') {
                    $fastCandidates = [
                        'open_lots' => [$lockedSummary],
                        'available_lots' => [$lockedSummary],
                    ];
                }
            }

            $candidates = $fastCandidates ?? $this->getLotQueueCandidatesForItem($plantId, (string) $itemId);
        }

        $uniqCheck['payload']['open_lots'] = $candidates['open_lots'];
        $uniqCheck['payload']['available_lots'] = $candidates['available_lots'];
        return $uniqCheck;
    }

    /**
     * Ambil daftar lot terbuka dan daftar lot 24 jam terakhir (termasuk penuh/ditutup) untuk item QR tanpa input manual bebas.
     *
     * @return array{open_lots: array<int, array<string, mixed>>, available_lots: array<int, array<string, mixed>>}
     */
    public function getLotQueueCandidatesForItem(string $plantId, string $itemId): array
    {
        $cutoff = $this->getOpenLotQueueCutoff('karawang');

        $recentManual = PlatingChecksheet::withoutGlobalScope('plant')
            ->where('plant_id', $plantId)
            ->where('is_qr_verification', 0)
            ->where('item_id', $itemId)
            ->where('created_at', '>=', $cutoff)
            ->whereNotNull('plating_date')
            ->whereNotNull('plating_shift')
            ->whereNotNull('no_lot')
            ->where('no_lot', '!=', '')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['plating_date', 'plating_shift', 'no_lot']);

        $tuples = $this->extractLotTuples($recentManual);
        if (empty($tuples)) {
            return ['open_lots' => [], 'available_lots' => []];
        }

        $allSummaries = array_values(array_filter(
            $this->buildLotQueueSummaries($plantId, $itemId, $tuples, false),
            fn (array $s) => !empty($s['has_manual_target']) && (int) ($s['target_qty'] ?? 0) > 0
        ));

        $openLots = [];
        $closedOrFullLots = [];
        foreach ($allSummaries as $summary) {
            if (($summary['status'] ?? '') === 'open') {
                $openLots[] = $summary;
            } else {
                $closedOrFullLots[] = $summary;
            }
        }

        usort($openLots, fn ($a, $b) => $a['created_at_ts'] <=> $b['created_at_ts']);
        usort($closedOrFullLots, fn ($a, $b) => $b['created_at_ts'] <=> $a['created_at_ts']);

        return [
            'open_lots' => $openLots,
            'available_lots' => array_values(array_merge($openLots, $closedOrFullLots)),
        ];
    }

    /**
     * Ambil daftar lot manual terbuka (Target Packing > Verified QR) untuk item tertentu dalam batas 24 jam.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOpenLotQueueForItem(string $plantId, string $itemId): array
    {
        return $this->getLotQueueCandidatesForItem($plantId, $itemId)['open_lots'];
    }

    /**
     * Hitung progres verifikasi QR untuk 1 lot item setelah data QR baru tersimpan.
     */
    public function getLotQrProgress(string $plantId, string $itemId, string $platingDate, string $platingShift, string $noLot, bool $withOperatorNames = true): ?array
    {
        $normDate = Carbon::parse($platingDate)->format('Y-m-d');
        $normLot = ChecksheetHelper::normalizeLotNumber($noLot) ?? trim($noLot);
        $shiftStr = trim($platingShift);
        $key = "{$normDate}|{$shiftStr}|" . mb_strtoupper($normLot);

        $summaries = $this->buildLotQueueSummaries($plantId, $itemId, [
            $key => ['plating_date' => $normDate, 'plating_shift' => $shiftStr, 'no_lot' => $normLot],
        ], false, $withOperatorNames);

        return $summaries[0] ?? null;
    }

    /**
     * Batch cek lot mana saja pada halaman index Checksheet Plating yang masih berstatus antrean terbuka QR.
     *
     * @return array<string, array<string, int>> Map ["itemId|date|shift|lot" => ['target' => int, 'verified' => int]]
     */
    public function getOpenLotKeysForChecksheets(iterable $checksheets, string $plantId): array
    {
        $cutoff = $this->getOpenLotQueueCutoff('karawang');
        $byItem = [];

        foreach ($checksheets as $cs) {
            if ($cs->is_qr_verification || $cs->qr_queue_closed_at !== null) {
                continue;
            }
            if (!$cs->created_at || Carbon::parse($cs->created_at)->lt($cutoff)) {
                continue;
            }
            if (!$cs->plating_date || trim((string) $cs->plating_shift) === '' || !filled($cs->no_lot)) {
                continue;
            }
            $itemId = (string) $cs->item_id;
            $pDate = $cs->plating_date->format('Y-m-d');
            $pShift = trim((string) $cs->plating_shift);
            $pLot = ChecksheetHelper::normalizeLotNumber((string) $cs->no_lot) ?? trim((string) $cs->no_lot);
            $lotKey = "{$pDate}|{$pShift}|" . mb_strtoupper($pLot);
            $byItem[$itemId][$lotKey] = [
                'plating_date' => $pDate,
                'plating_shift' => $pShift,
                'no_lot' => $pLot,
            ];
        }

        if (empty($byItem)) {
            return [];
        }

        $openMap = [];
        foreach ($byItem as $itemId => $tuples) {
            $summaries = $this->buildLotQueueSummaries($plantId, $itemId, $tuples, true);
            foreach ($summaries as $s) {
                $fullKey = "{$itemId}|{$s['plating_date']}|{$s['plating_shift']}|" . mb_strtoupper($s['no_lot']);
                $openMap[$fullKey] = [
                    'target' => $s['target_qty'],
                    'verified' => $s['verified_qty'],
                ];
            }
        }

        return $openMap;
    }

    /**
     * Tutup antrean Verifikasi QR untuk kombinasi (item_id, plating_date, plating_shift, no_lot) secara non-destructive.
     */
    public function closeQrQueue(string $plantId, string $itemId, string $platingDate, string $platingShift, string $noLot): int
    {
        $normDate = Carbon::parse($platingDate)->format('Y-m-d');
        $normShift = trim($platingShift);
        $lotVariants = ChecksheetHelper::lotNumberVariants($noLot);
        if (empty($lotVariants)) {
            $lotVariants = [trim($noLot)];
        }

        return PlatingChecksheet::withoutGlobalScope('plant')
            ->where('plant_id', $plantId)
            ->where('is_qr_verification', 0)
            ->where('item_id', $itemId)
            ->where('plating_date', $normDate)
            ->where('plating_shift', $normShift)
            ->whereIn('no_lot', $lotVariants)
            ->whereNull('qr_queue_closed_at')
            ->update(['qr_queue_closed_at' => now()]);
    }

    /**
     * Koreksi 3-tuple No Lot pada baris Verifikasi QR Code (khusus Karu / SPV / Admin).
     */
    public function updateQrLot(int $id, array $data): PlatingChecksheet
    {
        return DB::transaction(function () use ($id, $data) {
            $checksheet = PlatingChecksheet::withoutGlobalScope('plant')
                ->where('is_qr_verification', 1)
                ->findOrFail($id);

            $normDate = Carbon::parse($data['plating_date'])->format('Y-m-d');
            $normShift = trim((string) $data['plating_shift']);
            $normLot = ChecksheetHelper::normalizeLotNumber((string) $data['no_lot']) ?? trim((string) $data['no_lot']);

            $checksheet->update([
                'plating_date' => $normDate,
                'plating_shift' => $normShift,
                'no_lot' => $normLot,
            ]);

            $this->clearFilterCache($checksheet->plant_id);
            return $checksheet->fresh('item');
        });
    }

    /**
     * Bangun ringkasan Target Packing, Total QR Terverifikasi, dan Sisa Kuota untuk daftar tuple lot pada 1 item.
     *
     * @param array<string, array{plating_date: string, plating_shift: string, no_lot: string}> $tuples
     * @return array<int, array<string, mixed>>
     */
    private function buildLotQueueSummaries(string $plantId, string $itemId, array $tuples, bool $onlyOpen, bool $withOperatorNames = true): array
    {
        $dates = array_values(array_unique(array_column($tuples, 'plating_date')));
        $shifts = array_values(array_unique(array_column($tuples, 'plating_shift')));
        $lotSet = [];
        foreach ($tuples as $t) {
            foreach (ChecksheetHelper::lotNumberVariants($t['no_lot']) as $v) {
                $lotSet[$v] = true;
            }
            $lotSet[$t['no_lot']] = true;
        }
        $lots = array_keys($lotSet);

        $manualRows = PlatingChecksheet::withoutGlobalScope('plant')
            ->where('plant_id', $plantId)
            ->where('is_qr_verification', 0)
            ->where('item_id', $itemId)
            ->whereIn('plating_date', $dates)
            ->whereIn('plating_shift', $shifts)
            ->whereIn('no_lot', $lots)
            ->orderBy('id', 'asc')
            ->get(['id', 'date', 'shift', 'operator_initials', 'plating_date', 'plating_shift', 'no_lot', 'total_qty', 'total_ok', 'total_ng', 'qty_from_balance', 'qty_leftover_out', 'qr_queue_closed_at', 'created_at']);

        $manualByKey = [];
        foreach ($manualRows as $r) {
            $k = $this->makeLotTupleKey($r->plating_date, $r->plating_shift, $r->no_lot);
            if ($k !== null && isset($tuples[$k])) {
                $manualByKey[$k][] = $r;
            }
        }

        $qrRows = PlatingChecksheet::withoutGlobalScope('plant')
            ->where('plant_id', $plantId)
            ->where('is_qr_verification', 1)
            ->where('item_id', $itemId)
            ->whereIn('plating_date', $dates)
            ->whereIn('plating_shift', $shifts)
            ->whereIn('no_lot', $lots)
            ->get(['plating_date', 'plating_shift', 'no_lot', 'total_qty']);

        $qrTotalsByKey = [];
        foreach ($qrRows as $qr) {
            $k = $this->makeLotTupleKey($qr->plating_date, $qr->plating_shift, $qr->no_lot);
            if ($k !== null && isset($tuples[$k])) {
                if (!isset($qrTotalsByKey[$k])) {
                    $qrTotalsByKey[$k] = ['qty' => 0, 'boxes' => 0];
                }
                $qrTotalsByKey[$k]['qty'] += (int) ($qr->total_qty ?? 0);
                $qrTotalsByKey[$k]['boxes']++;
            }
        }

        $operatorNameMap = [];
        $traceService = null;
        if ($withOperatorNames && !$onlyOpen && !empty($manualByKey)) {
            $initialsPool = [];
            foreach ($manualByKey as $stagesList) {
                $last = end($stagesList);
                if ($last && filled($last->operator_initials)) {
                    $initialsPool[] = (string) $last->operator_initials;
                }
            }
            if (!empty($initialsPool)) {
                $traceService = app(LotTraceabilityService::class);
                $operatorNameMap = $traceService->resolveOperatorNameMap($initialsPool, $plantId);
            }
        }

        $summaries = [];
        foreach ($tuples as $k => $t) {
            $stages = $manualByKey[$k] ?? [];
            $qrStat = $qrTotalsByKey[$k] ?? ['qty' => 0, 'boxes' => 0];
            $verifiedQty = $qrStat['qty'];
            $verifiedBoxes = $qrStat['boxes'];

            if (empty($stages)) {
                if (!$onlyOpen) {
                    $summaries[] = [
                        'plating_date' => $t['plating_date'],
                        'display_plating_date' => Carbon::parse($t['plating_date'])->format('d/m/Y'),
                        'plating_shift' => $t['plating_shift'],
                        'no_lot' => $t['no_lot'],
                        'qc_date' => '-',
                        'qc_shift' => '-',
                        'operator_initials' => '-',
                        'operator_name' => '-',
                        'created_at_time' => '-',
                        'created_at_ts' => 0,
                        'target_qty' => 0,
                        'has_manual_target' => false,
                        'verified_qty' => $verifiedQty,
                        'verified_boxes' => $verifiedBoxes,
                        'remaining_qty' => 0,
                        'is_closed' => false,
                        'status' => 'pending_manual',
                    ];
                }
                continue;
            }

            $targetQtyRaw = 0;
            foreach ($stages as $st) {
                $okVal = (int) ($st->total_ok ?? 0);
                $balIn = (int) ($st->qty_from_balance ?? 0);
                $rawCheckOk = max(0, (int) ($st->total_qty ?? 0) - (int) ($st->total_ng ?? 0));
                $targetQtyRaw += ($balIn > 0 && $okVal === ($rawCheckOk + $balIn))
                    ? $okVal
                    : ($okVal + $balIn);
            }
            $targetQty = max(0, $targetQtyRaw);
            $latestStage = end($stages);
            $isClosed = $latestStage->qr_queue_closed_at !== null;
            $status = $isClosed ? 'closed' : ($verifiedQty >= $targetQty ? 'full' : 'open');

            if ($onlyOpen && ($targetQty <= 0 || $status !== 'open')) {
                continue;
            }

            $rawInitials = strtoupper(trim((string) ($latestStage->operator_initials ?? '')));
            $opName = '-';
            if ($rawInitials !== '') {
                if ($traceService !== null) {
                    [, $resolvedName] = $traceService->resolveOperatorDisplay($rawInitials, $operatorNameMap);
                    $opName = $resolvedName !== '' ? $resolvedName : $rawInitials;
                } else {
                    $opName = $rawInitials;
                }
            }

            $summaries[] = [
                'plating_date' => $t['plating_date'],
                'display_plating_date' => Carbon::parse($t['plating_date'])->format('d/m/Y'),
                'plating_shift' => $t['plating_shift'],
                'no_lot' => $t['no_lot'],
                'qc_date' => $latestStage->date ? Carbon::parse($latestStage->date)->format('d/m/Y') : '-',
                'qc_shift' => (string) ($latestStage->shift ?? '-'),
                'operator_initials' => $rawInitials !== '' ? $rawInitials : '-',
                'operator_name' => $opName,
                'created_at_time' => $latestStage->created_at ? Carbon::parse($latestStage->created_at)->format('H:i') : '-',
                'created_at_ts' => $latestStage->created_at ? Carbon::parse($latestStage->created_at)->timestamp : 0,
                'target_qty' => $targetQty,
                'has_manual_target' => true,
                'verified_qty' => $verifiedQty,
                'verified_boxes' => $verifiedBoxes,
                'remaining_qty' => max(0, $targetQty - $verifiedQty),
                'is_closed' => $isClosed,
                'status' => $status,
            ];
        }

        usort($summaries, fn ($a, $b) => $a['created_at_ts'] <=> $b['created_at_ts']);
        return $summaries;
    }

    private function extractLotTuples(iterable $rows): array
    {
        $tuples = [];
        foreach ($rows as $row) {
            if (!$row->plating_date || trim((string) $row->plating_shift) === '' || !filled($row->no_lot)) {
                continue;
            }
            $pDate = Carbon::parse($row->plating_date)->format('Y-m-d');
            $pShift = trim((string) $row->plating_shift);
            $pLot = ChecksheetHelper::normalizeLotNumber((string) $row->no_lot) ?? trim((string) $row->no_lot);
            $k = "{$pDate}|{$pShift}|" . mb_strtoupper($pLot);
            if (!isset($tuples[$k])) {
                $tuples[$k] = [
                    'plating_date' => $pDate,
                    'plating_shift' => $pShift,
                    'no_lot' => $pLot,
                ];
            }
        }
        return $tuples;
    }

    private function makeLotTupleKey($date, $shift, $lotNo): ?string
    {
        if (empty($date) || trim((string) $shift) === '' || !filled($lotNo)) {
            return null;
        }
        $pDate = Carbon::parse($date)->format('Y-m-d');
        $pShift = trim((string) $shift);
        $pLot = ChecksheetHelper::normalizeLotNumber((string) $lotNo) ?? trim((string) $lotNo);
        return "{$pDate}|{$pShift}|" . mb_strtoupper($pLot);
    }
}
