<?php

namespace App\Http\Controllers;

use App\Models\PlatingChecksheet;
use App\Models\Item;
use App\Services\PlatingChecksheetService;
use App\Http\Requests\StorePlatingChecksheetRequest;
use App\Http\Requests\UpdatePlatingChecksheetRequest;
use App\Http\Requests\UpdatePlatingQrLotRequest;
use App\Models\Plant;
use App\Helpers\ShiftHelper;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class PlatingChecksheetController extends Controller
{
    use \App\Traits\HasChecksheetApproval;
    use \App\Traits\HasChecksheetExport;

    protected $checksheetService;

    public function __construct(PlatingChecksheetService $checksheetService)
    {
        $this->checksheetService = $checksheetService;
    }

    protected function getModelClass()
    {
        return PlatingChecksheet::class;
    }

    protected function getApprovalMapping($type)
    {
        $mapping = [
            'karu_qc'         => ['field' => 'kashift_qc', 'time' => 'kashift_approved_at', 'label' => 'Karu QC'],
            'supervisor'      => ['field' => 'supervisor_qc', 'time' => 'supervisor_approved_at', 'label' => 'Supervisor'],
            'supervisor_qc'   => ['field' => 'supervisor_qc', 'time' => 'supervisor_approved_at', 'label' => 'Supervisor'],
            'asst_manager'    => ['field' => 'asst_manager_qc', 'time' => 'asst_manager_approved_at', 'label' => 'Asst Manager'],
            'asst_manager_qc' => ['field' => 'asst_manager_qc', 'time' => 'asst_manager_approved_at', 'label' => 'Asst Manager'],
            'manager'         => ['field' => 'manager_qc', 'time' => 'manager_approved_at', 'label' => 'Manager'],
            'manager_qc'      => ['field' => 'manager_qc', 'time' => 'manager_approved_at', 'label' => 'Manager'],
        ];

        return $mapping[$type] ?? null;
    }

    protected function getApprovalSequence()
    {
        return ['karu_qc', 'supervisor', 'asst_manager', 'manager'];
    }

    protected function getDisallowedApprovalRoles()
    {
        return ['kashift', 'kashift_qc'];
    }

    protected function restrictToKarawang()
    {
        $user = auth()->user();
        if ($user->role === 'admin')
            return;

        $plant = $user->plant;
        if (!$plant || strtolower($plant->code) !== 'karawang') {
            abort(403, 'Akses terbatas untuk Plant Karawang saja.');
        }
    }

    protected function getExportHeaders()
    {
        return [
            'No',
            'Tgl Injection',
            'Shift Injection',
            'Inisial Injection',
            'Tgl Plating',
            'Shift Plating',
            'No Lot',
            'Tgl Quality',
            'Shift Quality',
            'Jam Before',
            'Barang',
            'Part No',
            'Customer',
            'Total Qty',
            // 'Check Qty',
            'Total OK',
            'Total NG',
            'Judgment',
            'Inisial Operator',
            'Remarks',
            'Karu QC',
            'Supervisor',
            'Asst Manager',
            'Manager'
        ];
    }

    protected function mapExportRow($c)
    {
        return [
            $c->id,
            $c->injection_date ? $c->injection_date->format('d/m/Y') : '-',
            $c->injection_shift ?? '-',
            $c->injection_initials ?? '-',
            $c->plating_date ? $c->plating_date->format('d/m/Y') : '-',
            $c->plating_shift ?? '-',
            $c->no_lot ?? '-',
            $c->date->format('d/m/Y'),
            $c->shift,
            $c->created_at->copy()->subSeconds($c->cycle_time ?? 0)->format('H:i:s'),
            $c->created_at->format('H:i:s'),
            $c->cycle_time ?? '-',
            $c->item->name ?? '-',
            $c->item->part_number ?? '-',
            $c->item->customer ?? '-',
            $c->total_qty,
            // $c->sampling_qty, // In Plating this is "Check Qty"
            $c->total_ok,
            $c->total_ng,
            $c->judgment,
            $c->operator_initials,
            $c->remarks ?? '-',
            $c->kashift_qc ?? '',
            $c->supervisor_qc ?? '',
            $c->asst_manager_qc ?? '',
            $c->manager_qc ?? ''
        ];
    }

    public function index(Request $request)
    {
        $this->restrictToKarawang();

        $traceService = app(\App\Services\LotTraceabilityService::class);
        $isSpvOrAbove = $traceService->isSpvOrAbove(auth()->user());

        $filters = $request->only([
            'id',
            'date_type',
            'start_date',
            'end_date',
            'no_lot',
            'approval_status',
            'item_id',
            'search',
            'qr_raw',
            'entry_method',
            'shift',
            'operator_initials',
            'customer',
            'approval_method',
        ]);
        $filters['plant'] = 'karawang';
        $filters['allow_lot_search'] = $isSpvOrAbove;

        if ($isSpvOrAbove && $request->get('view_mode') !== 'verifikasi' && $request->filled('trace_status')) {
            $filters['trace_status'] = $request->input('trace_status');
        }

        // Default: hanya tampilkan data regular, kecuali mode verifikasi aktif atau direct link by ID
        if (!$request->filled('id') && $request->get('view_mode') !== 'verifikasi') {
            $filters['entry_method'] = 'regular';
        } 

        $checksheets = $this->checksheetService->getFilteredChecksheets($filters);
        
        $plantId = \App\Models\Plant::resolveId('karawang');
        
        $items = \Illuminate\Support\Facades\Cache::remember("plating_filter_items_v2_{$plantId}", 43200, function () use ($plantId) {
            return Item::whereExists(function ($sub) use ($plantId) {
                $sub->select(\DB::raw(1))
                    ->from('plating_checksheets')
                    ->whereColumn('plating_checksheets.item_id', 'items.id')
                    ->when($plantId, fn($q) => $q->where('plating_checksheets.plant_id', $plantId));
            })->orderBy('name')->get();
        });

        $customers = \Illuminate\Support\Facades\Cache::remember("plating_filter_cust_v2_{$plantId}", 43200, function () use ($items) {
            return $items->pluck('customer')
                ->filter(fn($c) => !empty($c))
                ->unique()
                ->sort()
                ->values();
        });

        $initials = \Illuminate\Support\Facades\Cache::remember("plating_filter_init_{$plantId}", 1800, function () use ($plantId) {
            return PlatingChecksheet::where('plant_id', $plantId)
                ->where('date', '>=', now()->subDays(90))
                ->whereNotNull('operator_initials')
                ->where('operator_initials', '!=', '')
                ->distinct()
                ->pluck('operator_initials')
                ->sort();
        });

        $canExport = \App\Helpers\AppMenu::checkPermission('plating.index', 'export');
        $canEdit = \App\Helpers\AppMenu::checkPermission('plating.index', 'edit');
        $canDelete = \App\Helpers\AppMenu::checkPermission('plating.index', 'delete');
        $canManageBalance = \App\Services\PlatingBalanceService::canManageBalance(auth()->user());
        $canManageQrLot = PlatingChecksheet::canManageQrLot(auth()->user());

        $balanceMasterItems = $canManageBalance
            ? \Illuminate\Support\Facades\Cache::remember("plating_balance_master_items_{$plantId}", 3600, function () use ($plantId) {
                return Item::approved()
                    ->whereHas('category', fn ($q) => $q->where('name', 'Plating'))
                    ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                    ->orderBy('name')
                    ->get(['id', 'name', 'part_number', 'sap_code', 'customer']);
            })
            : collect();

        if ($request->get('view_mode') !== 'verifikasi') {
            $durabilityLinks = $traceService->getBatchDurabilityLinksForPlating($checksheets);
            $openLotKeys = $this->checksheetService->getOpenLotKeysForChecksheets($checksheets, $plantId);

            $leftoverChecksheetIds = $checksheets
                ->filter(fn ($cs) => ($cs->qty_leftover_out ?? 0) > 0)
                ->pluck('id')
                ->all();
            $usedSourceIds = !empty($leftoverChecksheetIds)
                ? \App\Models\PlatingBalanceUsage::whereIn('source_checksheet_id', $leftoverChecksheetIds)
                    ->distinct()
                    ->pluck('source_checksheet_id')
                    ->flip()
                    ->all()
                : [];

            foreach ($checksheets as $cs) {
                $item = $cs->item;
                $key = $item
                    ? $traceService->makeKey($cs->plating_date, $cs->plating_shift, $cs->no_lot, $item->name, $item->part_number)
                    : null;
                $cs->durability_trace_count = ($key !== null && isset($durabilityLinks[$key])) ? $durabilityLinks[$key] : 0;
                $cs->has_used_leftover = isset($usedSourceIds[$cs->id]);

                $normLot = \App\Helpers\ChecksheetHelper::normalizeLotNumber((string) ($cs->no_lot ?? '')) ?? trim((string) ($cs->no_lot ?? ''));
                $openKey = ($cs->item_id && $cs->plating_date && trim((string) $cs->plating_shift) !== '' && $normLot !== '')
                    ? "{$cs->item_id}|{$cs->plating_date->format('Y-m-d')}|" . trim((string) $cs->plating_shift) . '|' . mb_strtoupper($normLot)
                    : null;
                $cs->is_qr_queue_open = ($openKey !== null && isset($openLotKeys[$openKey]));
            }
        } else {
            $qrTraceLinks = $traceService->getBatchTraceLinksForQr($checksheets);
            foreach ($checksheets as $cs) {
                $item = $cs->item;
                $key = $item
                    ? $traceService->makeKey($cs->plating_date, $cs->plating_shift, $cs->no_lot, $item->name, $item->part_number)
                    : null;
                $cs->qr_trace_count = ($key !== null && isset($qrTraceLinks[$key])) ? $qrTraceLinks[$key] : 0;
            }
        }

        return view('plating.index', compact('checksheets', 'items', 'customers', 'initials', 'canExport', 'canEdit', 'canDelete', 'isSpvOrAbove', 'canManageBalance', 'canManageQrLot', 'balanceMasterItems'));
    }

    public function printView(Request $request)
    {
        $this->restrictToKarawang();

        $filters = $request->only([
            'id',
            'date_type',
            'start_date',
            'end_date',
            'no_lot',
            'approval_status',
            'item_id',
            'search',
            'qr_raw',
            'entry_method',
            'shift',
            'operator_initials',
            'customer',
        ]);
        $filters['plant'] = 'karawang';

        $hasNoLot = isset($filters['no_lot']) && trim((string) $filters['no_lot']) !== '';
        if (
            empty($filters['start_date'])
            && empty($filters['end_date'])
            && !$hasNoLot
            && empty($filters['id'])
            && empty($filters['search'])
            && empty($filters['item_id'])
            && empty($filters['qr_raw'])
        ) {
            $filters['date_type'] = 'qc';
            $filters['start_date'] = now()->toDateString();
            $filters['end_date'] = now()->toDateString();
        }

        $checksheets = $this->checksheetService->buildFilteredQuery($filters)->latest()->get();

        $plantName = 'Karawang';
        $plantCode = 'karawang';

        $dispStart = $filters['start_date'] ?? null;
        $dispEnd = $filters['end_date'] ?? null;

        $startDate = $dispStart ? \Carbon\Carbon::parse($dispStart)->format('d/m/Y') : '-';
        $endDate   = $dispEnd ? \Carbon\Carbon::parse($dispEnd)->format('d/m/Y') : '-';

        return view('plating.print', compact('checksheets', 'plantName', 'plantCode', 'startDate', 'endDate'));
    }

    public function create(Request $request)
    {
        $this->restrictToKarawang();

        $items = Item::approved()->whereHas('category', function ($q) {
            $q->where('name', 'Plating');
        })->whereHas('plant', function ($q) {
            $q->where('code', 'karawang');
        })->orderBy('name')->get();
        $now = now();
        $defaultDate = ShiftHelper::getProductionDate($now);
        $defaultShift = ShiftHelper::getShift($now);

        $plant = \App\Models\Plant::resolveId('karawang');
        $nextProcesses = \App\Models\NextProcess::where('plant_id', $plant)
            ->where('module', 'plating')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return view('plating.create', compact('items', 'defaultDate', 'defaultShift', 'plant', 'nextProcesses'));
    }

    public function store(StorePlatingChecksheetRequest $request)
    {
        $this->restrictToKarawang();

        try {
            $result = $this->checksheetService->createChecksheet(
                $request->validated(),
                fn($checksheet) => $this->mapExportRow($checksheet)
            );

            if ($result['checksheet']) {
                $checksheet = $result['checksheet'];
                \App\Helpers\ActivityLogger::log('created', $checksheet, "Menambahkan checksheet Plating baru: {$checksheet->item->name}");
                
                $message = 'Data Checksheet Plating berhasil disimpan.';
                
                if ($request->ajax() || $request->wantsJson()) {
                    $lotProgress = ($checksheet->is_qr_verification && $checksheet->plating_date && $checksheet->plating_shift && filled($checksheet->no_lot))
                        ? $this->checksheetService->getLotQrProgress(
                            (string) $checksheet->plant_id,
                            (string) $checksheet->item_id,
                            $checksheet->plating_date->format('Y-m-d'),
                            (string) $checksheet->plating_shift,
                            (string) $checksheet->no_lot,
                            false
                        )
                        : null;

                    return response()->json([
                        'success' => true,
                        'message' => $message,
                        'index_url' => route('plating.index', ['plant' => 'karawang']),
                        'lot_progress' => $lotProgress,
                    ]);
                }

                return redirect()->route('plating.index', $request->query())
                    ->with('success', $message);
            } else {
                throw new \Exception('Gagal menyimpan data checksheet.');
            }
        } catch (\Exception $e) {
            \Log::error('Plating Store Error: ' . $e->getMessage());
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan data: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $this->restrictToKarawang();

        $checksheet = PlatingChecksheet::with(['balanceUsages', 'producedBalances'])->findOrFail($id);
        $items = Item::byCategory('Plating')
            ->where('plant_id', $checksheet->plant_id)
            ->orderBy('name')
            ->get();

        $users = \App\Models\User::where('plant_id', $checksheet->plant_id)
            ->orderBy('name')
            ->get();

        $nextProcesses = \App\Models\NextProcess::where('plant_id', $checksheet->plant_id)
            ->where('module', 'plating')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        if (request()->ajax()) {
            return view('plating.partials.edit_form', compact('checksheet', 'items', 'users', 'nextProcesses'));
        }

        return view('plating.edit', compact('checksheet', 'items', 'users', 'nextProcesses'));
    }

    public function update(UpdatePlatingChecksheetRequest $request, $id)
    {
        $this->restrictToKarawang();

        try {
            $this->checksheetService->updateChecksheet($id, $request->validated());
            $checksheet = \App\Models\PlatingChecksheet::find($id);
            \App\Helpers\ActivityLogger::log('updated', $checksheet, "Memperbarui checksheet Plating: {$checksheet->item->name}");

            $message = 'Checksheet Plating berhasil diperbarui.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'index_url' => route('plating.index')
                ]);
            }

            return redirect()->route('plating.index', $request->query())->with('success', $message);
        } catch (\Exception $e) {
            \Log::error('Plating Update Error: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui data: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, $id)
    {
        $this->restrictToKarawang();

        try {
            $checksheet = \App\Models\PlatingChecksheet::findOrFail($id);
            $itemName = $checksheet->item ? $checksheet->item->name : 'Unknown';
            $this->checksheetService->deleteChecksheet($id);
            \App\Helpers\ActivityLogger::log('deleted', null, "Menghapus checksheet Plating: {$itemName}");

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data Checksheet Plating berhasil dihapus.'
                ]);
            }

            return redirect()->route('plating.index', $request->query())->with('success', 'Data Checksheet Plating berhasil dihapus.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }

            return redirect()->route('plating.index', $request->query())->with('error', $e->getMessage());
        }
    }

    public function bulkDestroy(Request $request)
    {
        $this->restrictToKarawang();

        $ids = $request->input('ids');
        if (!is_array($ids) || empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada data yang dipilih.']);
        }

        try {
            \DB::beginTransaction();
            $orderedIds = PlatingChecksheet::withoutGlobalScope('plant')
                ->whereIn('id', $ids)
                ->orderByDesc('plating_date')
                ->orderByDesc('id')
                ->pluck('id');

            foreach ($orderedIds as $id) {
                $this->checksheetService->deleteChecksheet((int) $id);
            }
            \DB::commit();

            \App\Helpers\ActivityLogger::log('deleted', null, 'Menghapus multiple checksheet Plating');

            return response()->json([
                'success' => true,
                'message' => count($ids) . ' data berhasil dihapus.',
                'redirect' => route('plating.index', $request->query())
            ]);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ], 422);
        }
    }

    public function exportPdf(Request $request)
    {
        $this->restrictToKarawang();

        $filters = $request->only([
            'id',
            'date_type',
            'start_date',
            'end_date',
            'no_lot',
            'approval_status',
            'item_id',
            'search',
            'qr_raw',
            'shift',
            'operator_initials',
            'customer',
        ]);
        $filters['plant'] = 'karawang';

        $checksheets = $this->checksheetService->getQuery($filters)->latest()->get();

        $plantName = 'Karawang';
        $plantCode = 'karawang';
        $startDate = $request->start_date ? \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') : 'Semua';
        $endDate = $request->end_date ? \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') : 'Semua';

        $pdf = Pdf::loadView('plating.pdf', compact('checksheets', 'plantName', 'plantCode', 'startDate', 'endDate'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Plating_' . date('Y-m-d_H-i-s') . '.pdf');
    }

    public function editApproval($id)
    {
        $checksheet = PlatingChecksheet::findOrFail($id);
        if (request()->ajax()) {
            return view('plating.partials.edit_approval_form', compact('checksheet'));
        }
        return view('plating.edit_approval', compact('checksheet'));
    }

    public function updateApproval(Request $request, $id)
    {
        $validated = $request->validate([
            'kashift_qc' => 'required|in:Pending,Approved,Rejected',
            'supervisor_qc' => 'required|in:Pending,Approved,Rejected',
            'asst_manager_qc' => 'required|in:Pending,Approved,Rejected',
            'manager_qc' => 'required|in:Pending,Approved,Rejected',
        ]);

        $this->checksheetService->updateApprovalStatus($id, $validated);
        $checksheet = \App\Models\PlatingChecksheet::find($id);
        \App\Helpers\ActivityLogger::log('updated', $checksheet, "Memperbarui status approval (Admin) pada checksheet Plating: {$checksheet->item->name}");
        return redirect()->route('plating.index', $request->query())->with('success', 'Status approval Plating berhasil diperbarui.');
    }

    /**
     * API: Get auto-generated No Lot based on format A07AE26A.
     */
    public function getAutoNoLot(Request $request)
    {
        $itemId = $request->input('item_id');
        $platingDate = $request->input('plating_date');
        $platingShift = (int) $request->input('plating_shift', 1);
        $qcShift = (int) $request->input('shift', 1);
        $operatorInitials = strtoupper(trim($request->input('operator_initials', '')));

        if (!$itemId || !$platingDate || !$operatorInitials) {
            return response()->json(['no_lot' => null, 'count' => 0]);
        }

        try {
            $dateObj = Carbon::parse($platingDate);
            $month = $dateObj->month; // 1-12
            $day = $dateObj->format('d'); // 01-31
            $year2 = $dateObj->format('y'); // 26
            
            $monthChar = chr(64 + $month); // 1->A, 2->B, etc.

            $count = PlatingChecksheet::withoutGlobalScope('plant')
                ->where('item_id', $itemId)
                ->whereDate('plating_date', $dateObj->toDateString())
                ->where('plating_shift', $platingShift)
                ->count();

            $seqChar = chr(65 + ($count % 26));
            $suffix = str_repeat($seqChar, max(1, $qcShift));

            $noLot = "{$monthChar}{$day}{$operatorInitials}{$year2}{$suffix}";

            return response()->json([
                'no_lot' => $noLot,
                'count' => $count
            ]);
        } catch (\Exception $e) {
            return response()->json(['no_lot' => null, 'error' => $e->getMessage()]);
        }
    }

    /**
     * API: Cek apakah kombinasi (plating_date, plating_shift, no_lot) sudah dipakai oleh part lain.
     * Memanfaatkan composite index idx_plating_lot_trace agar sangat ringan.
     */
    public function checkLotConflict(Request $request)
    {
        $itemId = $request->input('item_id');
        $platingDate = $request->input('plating_date');
        $platingShift = trim((string) $request->input('plating_shift', ''));
        $noLot = \App\Helpers\ChecksheetHelper::normalizeLotNumber((string) $request->input('no_lot', '')) ?? '';
        $ignoreId = $request->input('ignore_id');

        if (!$itemId || !$platingDate || $platingShift === '' || $noLot === '') {
            return response()->json(['conflict' => false]);
        }

        try {
            $normDate = Carbon::parse($platingDate)->format('Y-m-d');
        } catch (\Throwable) {
            return response()->json(['conflict' => false]);
        }

        $karawangPlantId = Plant::resolveId('karawang');

        // Saat Edit: jika identitas lot tidak berubah dari baris yang sedang diedit, izinkan (termasuk lot multi-tahap)
        if ($ignoreId) {
            $currentRow = PlatingChecksheet::withoutGlobalScope('plant')->find($ignoreId);
            if (
                $currentRow
                && (string) $currentRow->item_id === (string) $itemId
                && ($currentRow->plating_date ? $currentRow->plating_date->format('Y-m-d') : '') === $normDate
                && trim((string) $currentRow->plating_shift) === $platingShift
                && (\App\Helpers\ChecksheetHelper::normalizeLotNumber($currentRow->no_lot) ?? '') === $noLot
            ) {
                return response()->json(['conflict' => false, 'duplicate_same_part' => false]);
            }
        }

        // 1. Cek pada Part yang SAMA (hanya baris manual, kembalikan metadata tahap untuk fitur Lanjutkan Lot)
        $samePartStages = PlatingChecksheet::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->where('is_qr_verification', 0)
            ->where('plating_date', $normDate)
            ->where('plating_shift', $platingShift)
            ->whereIn('no_lot', \App\Helpers\ChecksheetHelper::lotNumberVariants($noLot))
            ->where('item_id', $itemId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('id', 'asc')
            ->get();

        if ($samePartStages->isNotEmpty()) {
            $payload = $this->buildContinueLotPayload($samePartStages, $samePartStages->first()->item);

            return response()->json(array_merge([
                'conflict' => true,
                'duplicate_same_part' => true,
                'allow_continue' => empty($ignoreId),
            ], $payload));
        }

        // 2. Cek pemakaian pada Part BERBEDA (dapat dilanjutkan via konfirmasi Satu Set / Lot Sama)
        $conflictRow = PlatingChecksheet::findOtherPartLotRow(
            $karawangPlantId,
            $normDate,
            $platingShift,
            $noLot,
            $itemId,
            $ignoreId
        );

        if ($conflictRow && $conflictRow->item) {
            return response()->json([
                'conflict' => true,
                'duplicate_same_part' => false,
                'allow_shared_lot_override' => true,
                'part_name' => $conflictRow->item->name,
                'part_number' => $conflictRow->item->part_number,
            ]);
        }

        return response()->json(['conflict' => false, 'duplicate_same_part' => false]);
    }

    /**
     * Susun metadata riwayat tahap & template penguncian identitas lot untuk Mode Lanjutan Lot.
     */
    private function buildContinueLotPayload($stages, $item = null): array
    {
        $first = $stages->first();
        $latest = $stages->last();
        $partLabel = $item
            ? ($item->name . ($item->part_number ? " ({$item->part_number})" : ''))
            : '-';

        return [
            'root_id' => (int) $first->id,
            'latest_id' => (int) $latest->id,
            'stage_count' => $stages->count(),
            'next_stage' => $stages->count() + 1,
            'total_accumulated_qty' => (int) $stages->sum('total_qty'),
            'part_label' => $partLabel,
            'existing_operators' => $stages->values()->map(fn ($r, $idx) => [
                'id' => (int) $r->id,
                'stage' => $idx + 1,
                'date' => $r->date ? $r->date->format('Y-m-d') : '',
                'display_date' => $r->date ? $r->date->format('d/m/Y') : '-',
                'shift' => trim((string) ($r->shift ?? '')),
                'initials' => strtoupper(trim((string) ($r->operator_initials ?? ''))),
                'total_qty' => (int) ($r->total_qty ?? 0),
            ])->all(),
            'lot_template' => [
                'item_id' => (string) $latest->item_id,
                'injection_date' => $latest->injection_date ? $latest->injection_date->format('Y-m-d') : '',
                'injection_shift' => (string) ($latest->injection_shift ?? ''),
                'injection_initials' => (string) ($latest->injection_initials ?? ''),
                'plating_date' => $latest->plating_date ? $latest->plating_date->format('Y-m-d') : '',
                'plating_shift' => (string) ($latest->plating_shift ?? ''),
                'no_lot' => (string) ($latest->no_lot ?? ''),
                'display_plating_date' => $latest->plating_date ? $latest->plating_date->format('d/m/Y') : '-',
            ],
        ];
    }

    /**
     * API: Get last data (injection date/shift and line) for a given item + operator.
     */
    public function getLastData(Request $request)
    {
        $itemId = $request->input('item_id');
        $operatorInitials = strtoupper(trim($request->input('operator_initials', '')));

        if (!$operatorInitials) {
            return response()->json(['success' => false]);
        }

        $plantInput = $request->input('plant') ?: auth()->user()?->plant_id;
        $plantId = Plant::resolveId($plantInput);
        if ($plantId && Plant::resolveCode($plantId) === 'total') {
            $plantId = null;
        }

        $lastUserActivity = PlatingChecksheet::withoutGlobalScope('plant')
            ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
            ->where('operator_initials', $operatorInitials)
            ->latest('id')
            ->first();

        $line = $lastUserActivity ? $lastUserActivity->line : null;

        $lastItemActivity = null;
        if ($itemId) {
            $lastItemActivity = PlatingChecksheet::withoutGlobalScope('plant')
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->where('item_id', $itemId)
                ->where('operator_initials', $operatorInitials)
                ->latest('id')
                ->first();
        }

        return response()->json([
            'success' => true,
            'injection_date' => $lastItemActivity && $lastItemActivity->injection_date ? $lastItemActivity->injection_date->toDateString() : null,
            'injection_shift' => $lastItemActivity ? $lastItemActivity->injection_shift : null,
            'injection_initials' => $lastItemActivity ? $lastItemActivity->injection_initials : null,
            'line' => $line
        ]);
    }

    /**
     * Report Harian: Rekap data Verification per Item & Shift
     */
    public function dailyRecap(Request $request)
    {
        $startDate = $request->get('start_date') ?: ($request->get('date') ?: now()->toDateString());
        $endDate = $request->get('end_date') ?: $startDate;
        $plant = 'karawang';
        $shift = $request->get('shift');
        $date = $startDate; // For backward compatibility if needed

        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'plant' => $plant,
            'shift' => $shift
        ];

        $recap = $this->checksheetService->getDailyRecap($filters);
        $inspectorRecap = $this->checksheetService->getInspectorDailyRecap($filters);
        $ngRecap = $this->checksheetService->getNgDailyRecap($filters);
        
        $plantModel = \App\Models\Plant::where('code', $plant)->orWhere('id', $plant)->first();
        $plantCode = $plantModel ? strtolower($plantModel->code) : 'karawang';
        $plantName = $plantModel ? $plantModel->name : 'Karawang';

        return view('plating.daily_recap', compact('recap', 'inspectorRecap', 'ngRecap', 'startDate', 'endDate', 'plantName', 'plantCode'));
    }

    /**
     * API: Cek keunikan QR sekaligus ambil daftar lot manual terbuka (24 jam terakhir) untuk item yang discan.
     */
    public function resolveQrLotContext(Request $request)
    {
        $this->restrictToKarawang();

        $res = $this->checksheetService->resolveQrLotContext(
            (string) $request->query('qrcode', ''),
            $request->query('item_id'),
            $request->query('plant', 'karawang'),
            [
                'plating_date' => $request->query('locked_plating_date'),
                'plating_shift' => $request->query('locked_plating_shift'),
                'no_lot' => $request->query('locked_no_lot'),
            ]
        );

        return response()->json($res['payload'], $res['status']);
    }

    /**
     * Tutup antrean Verifikasi QR untuk kombinasi lot & item secara non-destructive.
     */
    public function closeQrQueue(Request $request)
    {
        $this->restrictToKarawang();

        $validated = $request->validate([
            'item_id' => 'required|string',
            'plating_date' => 'required|date',
            'plating_shift' => 'required|in:1,2,3',
            'no_lot' => 'required|string|max:50',
        ]);

        $plantId = (string) Plant::resolveId('karawang');
        $updated = $this->checksheetService->closeQrQueue(
            $plantId,
            $validated['item_id'],
            $validated['plating_date'],
            $validated['plating_shift'],
            $validated['no_lot']
        );

        $firstRow = PlatingChecksheet::withoutGlobalScope('plant')
            ->with('item')
            ->where('plant_id', $plantId)
            ->where('is_qr_verification', 0)
            ->where('item_id', $validated['item_id'])
            ->where('plating_date', Carbon::parse($validated['plating_date'])->format('Y-m-d'))
            ->where('plating_shift', $validated['plating_shift'])
            ->first();

        if ($firstRow) {
            \App\Helpers\ActivityLogger::log(
                'updated',
                $firstRow,
                "Menutup antrean QR Lot {$validated['no_lot']} (" . ($firstRow->item->name ?? '-') . ')'
            );
        }

        return response()->json([
            'success' => true,
            'closed_count' => $updated,
            'message' => "Antrean QR Lot {$validated['no_lot']} berhasil ditutup.",
        ]);
    }

    /**
     * Koreksi No Lot pada data Verifikasi QR Code oleh Karu / SPV / Admin.
     */
    public function updateQrLot(UpdatePlatingQrLotRequest $request, $id)
    {
        $this->restrictToKarawang();

        try {
            $oldRow = PlatingChecksheet::withoutGlobalScope('plant')
                ->where('is_qr_verification', 1)
                ->findOrFail((int) $id);
            $oldLotSummary = ($oldRow->plating_date ? $oldRow->plating_date->format('d/m/Y') : '-')
                . ' / Shift ' . ($oldRow->plating_shift ?? '-')
                . ' / Lot ' . ($oldRow->no_lot ?? '-');

            $updated = $this->checksheetService->updateQrLot((int) $id, $request->validated());
            $newLotSummary = $updated->plating_date->format('d/m/Y')
                . ' / Shift ' . $updated->plating_shift
                . ' / Lot ' . $updated->no_lot;

            \App\Helpers\ActivityLogger::log(
                'updated',
                $updated,
                "Mengubah Lot Verifikasi QR ({$oldLotSummary} -> {$newLotSummary}) pada {$updated->item?->name}"
            );

            return response()->json([
                'success' => true,
                'message' => 'No Lot Verifikasi QR berhasil diperbarui.',
                'data' => [
                    'id' => $updated->id,
                    'plating_date' => $updated->plating_date->format('Y-m-d'),
                    'plating_shift' => $updated->plating_shift,
                    'no_lot' => $updated->no_lot,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui No Lot QR: ' . $e->getMessage(),
            ], 422);
        }
    }
}
