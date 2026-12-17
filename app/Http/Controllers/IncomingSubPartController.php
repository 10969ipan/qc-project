<?php

namespace App\Http\Controllers;

use App\Models\IncomingSubPart;
use App\Models\Item;
use App\Services\IncomingSubPartService;
use App\Http\Requests\StoreIncomingSubPartRequest;
use App\Http\Requests\UpdateIncomingSubPartRequest;
use App\Models\Plant;
use App\Helpers\ShiftHelper;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\ActivityLogger;

class IncomingSubPartController extends Controller
{
    use \App\Traits\HasChecksheetApproval;
    use \App\Traits\HasChecksheetExport;

    protected $checksheetService;

    public function __construct(IncomingSubPartService $checksheetService)
    {
        $this->checksheetService = $checksheetService;
    }

    protected function getModelClass()
    {
        return IncomingSubPart::class;
    }

    protected function getExportHeaders()
    {
        return [
            'No',
            'Standard',
            'Barang',
            'Part No',
            'Tgl Datang',
            'Tgl Check',
            'Lot/Batch',
            'Qty',
            'Sampling',
            'Dimensi',
            'Judgment',
            'Inisial QC'
        ];
    }

    protected function mapExportRow($c)
    {
        return [
            $c->id,
            $c->standard ?? '-',
            $c->item->name ?? '-',
            $c->item->part_number ?? '-',
            $c->tanggal_datang ? $c->tanggal_datang->format('d/m/Y') : '-',
            $c->date ? $c->date->format('d/m/Y') : '-',
            $c->lot_batch_number,
            $c->quantity,
            $c->sampling_size_pcs,
            $c->check_dimensi ?? '-',
            $c->judgment,
            $c->operator_initials
        ];
    }

    public function index(Request $request)
    {
        $plantFilter = $request->get('plant', auth()->user()->plant_id);
        $plantId = Plant::resolveId($plantFilter);

        $filters = $request->only(['id', 'plant', 'date_type', 'start_date', 'end_date', 'start_tgl_datang', 'end_tgl_datang', 'approval_status', 'approval_method', 'item_id', 'search', 'entry_method', 'view_mode']);
        if ($request->get('view_mode') !== 'verifikasi' && empty($filters['entry_method'])) {
            $filters['entry_method'] = 'manual';
        }
        $checksheets = $this->checksheetService->getFilteredChecksheets($filters);

        $cacheKey = "incoming_sub_parts_filters_v3_" . md5(json_encode([$plantId]));
        $items = \Illuminate\Support\Facades\Cache::remember($cacheKey, 43200, function() use ($plantId) {
            return Item::whereExists(function ($sub) use ($plantId) {
                $sub->select(\DB::raw(1))
                    ->from('incoming_sub_parts')
                    ->whereColumn('incoming_sub_parts.item_id', 'items.id')
                    ->when($plantId, fn($q) => $q->where('incoming_sub_parts.plant_id', $plantId));
            })->orderBy('name')->get();
        });

        $partDimensionStandards = $this->getSubPartDimensionStandards($items);

        $plantCode = Plant::resolveCode($plantFilter) ?? (optional(auth()->user()->plant)->code ?? 'karawang');

        $approvalOrder = ['kashift', 'supervisor', 'asst_manager', 'manager'];
        $docHeader = \App\Models\GeneralSetting::getDocHeader('incoming_sub_parts', $plantFilter, [
            'no_dokumen' => 'QC-KRW-F-0212',
            'tgl_terbit' => '01/01/2026',
            'revisi'     => '-',
            'halaman'    => '- / -'
        ]);

        return view('incoming.sub_parts.index', compact('checksheets', 'items', 'partDimensionStandards', 'approvalOrder', 'docHeader', 'plantCode'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        $query = Item::byCategory('Incoming Sub-Part')->orderBy('name');

        if ($request->has('plant')) {
            $query->where('plant_id', Plant::resolveId($request->query('plant')));
        } else {
            $query->where('plant_id', $user->plant_id);
        }

        $items = $query->get();
        $now = now();
        $defaultDate = ShiftHelper::getProductionDate($now);
        $defaultShift = ShiftHelper::getShift($now);
        $partDimensionStandards = json_encode($this->getSubPartDimensionStandards($items));

        return view('incoming.sub_parts.create', compact('items', 'defaultDate', 'defaultShift', 'partDimensionStandards'));
    }

    private function getSubPartDimensionStandards($items): array
    {
        $partDimensionStandards = [];
        foreach ($items as $item) {
            $pNum = str_replace([' ', "\xc2\xa0", "\t", "\n", "\r"], '', str_replace(["\xe2\x80\x92", "\xe2\x80\x93", "\xe2\x80\x94", "\xe2\x88\x92"], '-', $item->part_number ?? ''));
            $pNum = strtoupper($pNum);
            if ($pNum !== '') {
                $stds = is_array($item->dimension_standards)
                    ? $item->dimension_standards
                    : (json_decode($item->dimension_standards, true) ?? []);
                
                $itemStds = [];
                foreach ($stds as $idx => $std) {
                    $ptKey = isset($std['point']) ? (string)$std['point'] : (string)($idx + 1);
                    $itemStds[$ptKey] = $std;
                }
                $partDimensionStandards[$pNum] = $itemStds;
            }
        }
        return $partDimensionStandards;
    }

    public function store(StoreIncomingSubPartRequest $request)
    {
        try {
            $result = $this->checksheetService->createChecksheet($request->validated());
            $checksheet = $result['checksheet'] ?? null;
            if ($checksheet) {
                ActivityLogger::log('created', $checksheet, "Menambahkan checksheet Incoming Sub-Part baru: {$checksheet->item->name}");
            }
            $message = 'Data Incoming Sub-Part berhasil disimpan.';

            $plantCode = \App\Helpers\AppMenu::resolvePlantCode($request->get('plant') ?? $request->get('plant_id')) ?? 'karawang';
            $indexUrl = route('incoming.sub_parts.index', ['plant' => $plantCode]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'index_url' => $indexUrl
                ]);
            }

            return redirect()->to($indexUrl)
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan data: ' . $e->getMessage()
                ], 422);
            }
            return redirect()->back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $checksheet = IncomingSubPart::findOrFail($id);
        $items = Item::byCategory('Incoming Sub-Part')
            ->when($checksheet->plant_id, fn($q) => $q->where('plant_id', $checksheet->plant_id))
            ->orderBy('name')
            ->get();

        if (request()->ajax()) {
            return view('incoming.sub_parts.partials.edit_form', compact('checksheet', 'items'));
        }
        return view('incoming.sub_parts.edit', compact('checksheet', 'items'));
    }

    public function update(UpdateIncomingSubPartRequest $request, $id)
    {
        $this->checksheetService->updateChecksheet($id, $request->validated());
        $checksheet = IncomingSubPart::find($id);
        ActivityLogger::log('updated', $checksheet, "Memperbarui checksheet Incoming Sub-Part: {$checksheet->item->name}");
        return redirect()->route('incoming.sub_parts.index', $request->query())->with('success', 'Incoming Sub-Part berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $checksheet = IncomingSubPart::find($id);
        $itemName = $checksheet ? ($checksheet->item->name ?? 'Unknown') : 'Unknown';
        $this->checksheetService->deleteChecksheet($id);
        ActivityLogger::log('deleted', null, "Menghapus checksheet Incoming Sub-Part: {$itemName}");

        $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'start_tgl_datang', 'end_tgl_datang', 'approval_status', 'approval_method', 'search', 'item_id', 'entry_method', 'view_mode'];
        $redirectParams = $request->only($preservationKeys);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Incoming Sub-Part berhasil dihapus.',
                'redirect' => route('incoming.sub_parts.index', $redirectParams)
            ]);
        }

        return redirect()->route('incoming.sub_parts.index', $redirectParams)->with('success', 'Incoming Sub-Part berhasil dihapus.');
    }

    public function editApproval($id)
    {
        $checksheet = IncomingSubPart::with(['item', 'plant'])->findOrFail($id);

        if (request()->ajax()) {
            return view('incoming.sub_parts.partials.edit_approval_form', compact('checksheet'));
        }
        return view('incoming.sub_parts.edit_approval', compact('checksheet'));
    }

    public function updateApproval(Request $request, $id)
    {
        $validated = $request->validate([
            'kashift_qc' => 'required|in:Pending,Approved,Rejected',
            'supervisor_qc' => 'required|in:Pending,Approved,Rejected',
            'asst_manager_qc' => 'required|in:Pending,Approved,Rejected',
            'manager_qc' => 'required|in:Pending,Approved,Rejected',
        ]);

        try {
            $this->checksheetService->updateApprovalStatus($id, $validated);
            $checksheet = IncomingSubPart::find($id);

            // Jika status dirubah menjadi Rejected melalui modal admin, kirim notifikasi dan berikan remarks
            if ($checksheet->approval_status === 'Rejected' && empty($checksheet->rejection_remarks)) {
                $checksheet->rejection_remarks = "[Admin] Status dirubah menjadi Rejected via Edit Status - " . auth()->user()->name . " (" . now()->format('d/m/Y H:i') . ")";
                $checksheet->save();

                try {
                    $notificationService = app(\App\Services\NotificationService::class);
                    $notificationService->notifyRejection($checksheet, 'Incoming Sub-Part', auth()->user()->name);
                } catch (\Exception $ne) {
                    \Illuminate\Support\Facades\Log::error('Gagal kirim notifikasi rejection: ' . $ne->getMessage());
                }
            }

            if ($checksheet && $checksheet->item) {
                ActivityLogger::log('updated', $checksheet, "Memperbarui status approval (Admin) pada checksheet Incoming Sub-Part: {$checksheet->item->name}");
            }

            $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'start_tgl_datang', 'end_tgl_datang', 'approval_status', 'approval_method', 'search', 'item_id', 'entry_method', 'view_mode'];
            $redirectParams = $request->only($preservationKeys);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Status approval Incoming Sub-Part berhasil diperbarui oleh Admin.',
                    'redirect' => route('incoming.sub_parts.index', $redirectParams)
                ]);
            }

            return redirect()->route('incoming.sub_parts.index', $redirectParams)->with('success', 'Status approval Incoming Sub-Part berhasil diperbarui oleh Admin.');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui status: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }

    public function exportPdf(Request $request)
    {
        $filters = $request->only(['id', 'plant', 'date_type', 'start_date', 'end_date', 'start_tgl_datang', 'end_tgl_datang', 'approval_status', 'approval_method', 'item_id', 'search', 'entry_method', 'view_mode']);
        $query = $this->checksheetService->getQuery($filters)->latest();

        if ($request->has('page')) {
            $checksheets = $query->paginate(10)->getCollection();
        } else {
            $checksheets = $query->limit(10)->get();
        }
        $plantCode = strtolower($request->plant ?? auth()->user()->plant->code ?? 'karawang');
        $plantName = Plant::resolveName($request->plant ?? auth()->user()->plant_id);
        $startDate = $request->start_date ? \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') : 'Semua';
        $endDate = $request->end_date ? \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') : 'Semua';

        $pdf = Pdf::loadView('incoming.sub_parts.pdf', compact('checksheets', 'plantName', 'startDate', 'endDate', 'plantCode'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Incoming_SubPart_' . date('Ymd_His') . '.pdf');
    }

    public function printView(Request $request)
    {
        $filters = $request->only(['id', 'plant', 'date_type', 'start_date', 'end_date', 'start_tgl_datang', 'end_tgl_datang', 'approval_status', 'approval_method', 'item_id', 'search', 'entry_method', 'view_mode']);
        $query = $this->checksheetService->getQuery($filters)->latest();
        $checksheets = $query->get();

        $plantFilter = $request->get('plant', auth()->user()->plant_id);
        $plantCode = strtolower($request->plant ?? auth()->user()->plant->code ?? 'karawang');
        $plantName = Plant::resolveName($plantFilter);
        $startDate = $request->start_date ? \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') : 'Semua';
        $endDate = $request->end_date ? \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') : 'Semua';

        $approvalOrder = ['kashift', 'supervisor', 'asst_manager', 'manager'];
        $docHeader = \App\Models\GeneralSetting::getDocHeader('incoming_sub_parts', $plantFilter, [
            'no_dokumen' => 'QC-KRW-F-0212',
            'tgl_terbit' => '01/01/2026',
            'revisi'     => '-',
            'halaman'    => '- / -'
        ]);

        $selectedItem = null;
        if (!empty($filters['item_id'])) {
            $selectedItem = Item::find($filters['item_id']);
        }

        return view('incoming.sub_parts.print', compact('checksheets', 'plantName', 'startDate', 'endDate', 'plantCode', 'approvalOrder', 'docHeader', 'selectedItem'));
    }

    /**
     * Get data for leader sampling dimension check modal
     */
    public function getLeaderSamplingData($id)
    {
        $query = IncomingSubPart::with(['item', 'leaderUser']);
        if (auth()->check() && auth()->user()->role === 'admin') {
            $query->withoutGlobalScope('plant');
        }
        $checksheet = $query->findOrFail($id);

        $dimensions = is_array($checksheet->dimension_check) ? $checksheet->dimension_check : json_decode($checksheet->dimension_check, true);
        if (!is_array($dimensions)) {
            $dimensions = is_array($checksheet->check_dimensi) ? $checksheet->check_dimensi : json_decode($checksheet->check_dimensi, true);
        }
        $dimensions = $dimensions ?: [];

        // Normalisasi format: jika array 1D (key berupa point atau numeric, value adalah nilai pengukuran),
        // bungkus menjadi sample baris 1 (cavity 1)
        $isNested = false;
        foreach ($dimensions as $item) {
            if (is_array($item)) {
                $isNested = true;
                break;
            }
        }
        if (!$isNested && !empty($dimensions)) {
            $dimensions = [1 => $dimensions];
        }

        $itemStandardsRaw = $checksheet->item->dimension_standards ?? null;
        $standards = [];
        if (!empty($itemStandardsRaw) && is_array($itemStandardsRaw)) {
            foreach ($itemStandardsRaw as $idx => $std) {
                if (is_array($std)) {
                    $pKey = (string)($std['point'] ?? ($idx + 1));
                    $standards[$pKey] = [
                        'size' => $std['size'] ?? null,
                        'tolerance' => $std['tolerance'] ?? null,
                        'min' => $std['min'] ?? null,
                        'max' => $std['max'] ?? null,
                    ];
                }
            }
        }

        $activeCavities = [];
        $activePoints = [];

        foreach ($dimensions as $cavKey => $points) {
            if (!is_array($points)) {
                continue;
            }

            $cavityHasData = false;
            foreach ($points as $pKey => $pVal) {
                $isFilled = false;
                if (is_array($pVal)) {
                    foreach ($pVal as $subV) {
                        $s = trim((string)$subV);
                        if ($s !== '' && $s !== '-') {
                            $isFilled = true;
                            break;
                        }
                    }
                } else {
                    $s = trim((string)$pVal);
                    if ($s !== '' && $s !== '-') {
                        $isFilled = true;
                    }
                }

                if ($isFilled) {
                    $cavityHasData = true;
                    $cleanPointKey = is_numeric($pKey) ? (string)$pKey : (str_replace('p', '', strtolower($pKey)) ?: (string)$pKey);
                    $activePoints[$cleanPointKey] = true;
                }
            }

            if ($cavityHasData) {
                $cavNum = (int) filter_var($cavKey, FILTER_SANITIZE_NUMBER_INT);
                $cavId = $cavNum > 0 ? $cavNum : 1;
                $activeCavities[(string)$cavId] = $cavId;
            }
        }

        $activeCavities = array_values($activeCavities);
        if (empty($activeCavities)) {
            $activeCavities = [1];
        }

        $activePoints = array_keys($activePoints);
        usort($activePoints, function ($a, $b) {
            return (int)$a <=> (int)$b;
        });

        // Fallback jika checksheet belum memiliki input data dimensi oleh inspector
        if (empty($activePoints)) {
            if (!empty($standards)) {
                $activePoints = array_keys($standards);
                usort($activePoints, function ($a, $b) {
                    return (int)$a <=> (int)$b;
                });
            } else {
                $activePoints = range(1, 5);
            }
        }

        $tools = \App\Models\MeasuringTool::where('plant_id', $checksheet->plant_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->toArray();

        return response()->json([
            'success' => true,
            'checksheet' => [
                'id' => $checksheet->id,
                'part_name' => $checksheet->item->name ?? '-',
                'part_number' => $checksheet->item->part_number ?? '-',
                'code_machine' => $checksheet->lot_batch_number ?? '-',
                'date' => \Carbon\Carbon::parse($checksheet->date)->format('d-m-Y'),
                'shift' => '-',
                'inspector' => $checksheet->operator_initials ?? '-',
                'inspector_tools' => $checksheet->alat_ukur_formatted ?? $checksheet->alat_ukur ?? '-',
            ],
            'standards' => $standards,
            'active_points' => $activePoints,
            'active_cavities' => $activeCavities,
            'max_cavity' => count($activeCavities),
            'existing_leader_check' => $checksheet->leader_dimension_check,
            'existing_leader_tool' => $checksheet->leader_alat_ukur,
            'tools_list' => $tools,
        ]);
    }
}
