<?php

namespace App\Http\Controllers;

use App\Models\CrossCutPaintingChecksheet;
use App\Models\Item;
use App\Models\Plant;
use App\Services\CrossCutPaintingChecksheetService;
use App\Http\Requests\StoreCrossCutPaintingChecksheetRequest;
use App\Http\Requests\UpdateCrossCutPaintingChecksheetRequest;
use Illuminate\Http\Request;
use App\Helpers\ShiftHelper;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\ActivityLogger;

class CrossCutPaintingChecksheetController extends Controller
{
    use \App\Traits\HasChecksheetApproval;

    protected $paintingService;

    public function __construct(CrossCutPaintingChecksheetService $paintingService)
    {
        $this->paintingService = $paintingService;
    }

    protected function getModelClass()
    {
        return CrossCutPaintingChecksheet::class;
    }

    protected function getApprovalMapping($type)
    {
        $mappings = [
            'karu_qc' => ['field' => 'karu_qc', 'time' => 'karu_qc_approved_at', 'label' => 'Karu QC'],
            'kashift_qc' => ['field' => 'karu_qc', 'time' => 'karu_qc_approved_at', 'label' => 'Karu QC'],
            'kashift' => ['field' => 'karu_qc', 'time' => 'karu_qc_approved_at', 'label' => 'Karu QC'],

            'kashift_plating' => ['field' => 'kashift_plating', 'time' => 'kashift_plating_approved_at', 'label' => 'Kashift Painting'],

            'supervisor_plating' => ['field' => 'supervisor_plating', 'time' => 'supervisor_plating_approved_at', 'label' => 'Supervisor Painting'],
            'supervisor' => ['field' => 'supervisor_qc', 'time' => 'supervisor_approved_at', 'label' => 'SPV Quality'],
            'supervisor_qc' => ['field' => 'supervisor_qc', 'time' => 'supervisor_approved_at', 'label' => 'SPV Quality'],

            'asst_manager_plating' => ['field' => 'asst_manager_plating', 'time' => 'asst_manager_plating_approved_at', 'label' => 'Asst Manager Painting'],
            'asst_manager' => ['field' => 'asst_manager_qc', 'time' => 'asst_manager_approved_at', 'label' => 'Asst Manager QC'],
            'asst_manager_qc' => ['field' => 'asst_manager_qc', 'time' => 'asst_manager_approved_at', 'label' => 'Asst Manager QC'],

            'manager_plating' => ['field' => 'manager_plating', 'time' => 'manager_plating_approved_at', 'label' => 'Manager Painting'],
            'manager' => ['field' => 'manager_qc', 'time' => 'manager_approved_at', 'label' => 'Manager QC'],
            'manager_qc' => ['field' => 'manager_qc', 'time' => 'manager_approved_at', 'label' => 'Manager QC'],
        ];
        return $mappings[$type] ?? null;
    }

    protected function getApprovalDateColumn()
    {
        return 'qc_datetime';
    }

    /**
     * Menampilkan daftar data (resource).
     */
    public function index(Request $request)
    {
        $restrictedRoles = ['inspector', 'kashift_plating', 'supervisor_plating', 'asst_manager_plating', 'manager_plating'];

        if (in_array(auth()->user()->role, $restrictedRoles)) {
            $request->merge(['plant' => auth()->user()->plant_id]);
        }

        $filters = [
            'plant' => $request->get('plant'),
            'date_type' => $request->get('date_type'),
            'start_date' => $request->get('start_date'),
            'end_date' => $request->get('end_date'),
            'item_id' => $request->get('item_id'),
            'approval_status' => $request->get('approval_status'),
            'id' => $request->get('id'),
            'search' => $request->get('search'),
            'operator_initials' => $request->get('operator_initials'),
            'customer' => $request->get('customer'),
            'shift' => $request->get('shift'),
        ];
        $checksheets = $this->paintingService->getFilteredChecksheets($filters);

        $plantId = \App\Models\Plant::resolveId($filters['plant'] ?? auth()->user()->plant_id);
        $plantCode = strtolower(\App\Models\Plant::resolveCode($plantId) ?? 'karawang');

        $items = \Illuminate\Support\Facades\Cache::remember("crosscut_painting_filter_items_{$plantId}", 1800, function () use ($plantId) {
            $existingItemIds = CrossCutPaintingChecksheet::withoutGlobalScope('plant')
                ->where('plant_id', $plantId)
                ->distinct()
                ->pluck('item_id');
            return Item::withoutGlobalScope('plant')->whereIn('id', $existingItemIds)->orderBy('name')->get();
        });

        $customers = \Illuminate\Support\Facades\Cache::remember("crosscut_painting_filter_customers_{$plantId}", 1800, function () use ($plantId) {
            $existingItemIds = CrossCutPaintingChecksheet::withoutGlobalScope('plant')
                ->where('plant_id', $plantId)
                ->distinct()
                ->pluck('item_id');
            return Item::withoutGlobalScope('plant')->whereIn('id', $existingItemIds)
                ->whereNotNull('customer')
                ->where('customer', '!=', '')
                ->distinct()
                ->orderBy('customer')
                ->pluck('customer');
        });

        $initials = \Illuminate\Support\Facades\Cache::remember("crosscut_painting_filter_init_{$plantId}", 1800, function () use ($plantId) {
            return CrossCutPaintingChecksheet::withoutGlobalScope('plant')
                ->where('plant_id', $plantId)
                ->whereNotNull('operator_initials')
                ->where('operator_initials', '!=', '')
                ->distinct()
                ->orderBy('operator_initials')
                ->pluck('operator_initials');
        });

        $approvalOrder = ['karu_qc', 'kashift_plating', 'supervisor', 'supervisor_plating', 'asst_manager_plating', 'asst_manager'];

        $docHeader = \App\Models\GeneralSetting::getDocHeader('cross_cut_painting', $plantCode, [
            'judul'      => 'LAPORAN DATA CROSS CUT TEST PAINTING',
            'no_dokumen' => 'QC-KRW-F-0215',
            'tgl_terbit' => '25/03/2015',
            'revisi'     => '3',
            'tgl_revisi' => '22/12/2025',
            'halaman'    => '1/1'
        ]);

        $canExport = \App\Helpers\AppMenu::checkPermission('cross_cut_painting.index', 'export', null, $plantCode);
        $canEdit = \App\Helpers\AppMenu::checkPermission('cross_cut_painting.index', 'edit', null, $plantCode);
        $canDelete = \App\Helpers\AppMenu::checkPermission('cross_cut_painting.index', 'delete', null, $plantCode);

        return view('cross_cut_painting.index', compact('checksheets', 'items', 'customers', 'initials', 'approvalOrder', 'docHeader', 'plantCode', 'canExport', 'canEdit', 'canDelete'));
    }

    /**
     * Menampilkan form untuk membuat data baru.
     */
    public function create(Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }
        $query = Item::byCategory('Cross Cut Painting')->orderBy('name');

        $user = auth()->user();
        $canSwitchPlants = ['admin', 'supervisor', 'supervisor_plating', 'manager', 'manager_qc', 'manager_plating', 'kashift', 'asst_manager', 'karu_qc'];

        $plant = null;
        if (in_array($user->role, $canSwitchPlants)) {
            $plantParam = $request->query('plant');
            if ($plantParam && $plantParam !== 'total' && $plantParam !== 'all') {
                $plant = \App\Models\Plant::resolveId($plantParam);
            } elseif (!$plantParam) {
                $totalPlantId = \App\Models\Plant::resolveId('total');
                if ($user->plant_id && $user->plant_id !== $totalPlantId) {
                    $plant = $user->plant_id;
                }
            }
        } else {
            $plant = $user->plant_id;
        }

        if ($plant) {
            $query->where('plant_id', $plant);
        }

        $items = $query->get();

        $now = now();
        $defaultDate = ShiftHelper::getProductionDate($now);
        $defaultShift = ShiftHelper::getShift($now);

        $plant = $plant ?? \App\Models\Plant::resolveId($request->query('plant') ?? $user->plant_id);
        $nextProcesses = \App\Models\NextProcess::where('plant_id', $plant)
            ->where('module', 'cross_cut_painting')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return view('cross_cut_painting.create', compact('items', 'defaultDate', 'defaultShift', 'plant', 'nextProcesses'));
    }

    /**
     * Menyimpan data baru.
     */
    public function store(StoreCrossCutPaintingChecksheetRequest $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }
        try {
            $checksheet = $this->paintingService->createChecksheet($request->validated());
            ActivityLogger::log('created', $checksheet, "Menambahkan checksheet Cross Cut Painting baru: " . ($checksheet->item?->name ?? 'Unknown'));
            $message = 'Cross Cut Painting Checksheet created successfully.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'index_url' => route('cross_cut_painting.index', ['plant' => $request->get('plant')])
                ]);
            }

            return redirect()->route('cross_cut_painting.create')->with('success', $message);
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

    public function show($id)
    {
        $checksheet = CrossCutPaintingChecksheet::findOrFail($id);
        return response()->json([
            'image_url' => route('cross_cut_painting.image', $checksheet->id),
            'item_name' => $checksheet->item?->name ?? '-',
            'qc_datetime' => $checksheet->qc_datetime,
        ]);
    }

    public function serveImage($id)
    {
        $checksheet = CrossCutPaintingChecksheet::findOrFail($id);

        // Guard: prevent Path cannot be empty error
        if (empty($checksheet->image_path)) {
            abort(404, 'Image path is empty.');
        }

        if (!Storage::disk('public')->exists($checksheet->image_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($checksheet->image_path));
    }

    /**
     * API: Get last data (line) for a given item + operator.
     */
    public function getLastData(Request $request)
    {
        $operatorInitials = strtoupper(trim($request->input('operator_initials', '')));

        if (!$operatorInitials) {
            return response()->json(['success' => false]);
        }

        $plantInput = $request->input('plant') ?: auth()->user()?->plant_id;
        $plantId = Plant::resolveId($plantInput);
        if ($plantId && Plant::resolveCode($plantId) === 'total') {
            $plantId = null;
        }

        $lastUserActivity = CrossCutPaintingChecksheet::withoutGlobalScope('plant')
            ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
            ->where('operator_initials', $operatorInitials)
            ->latest('id')
            ->first();

        $line = $lastUserActivity ? $lastUserActivity->line : null;

        return response()->json([
            'success' => true,
            'line' => $line
        ]);
    }

    public function getData($id)
    {
        $query = CrossCutPaintingChecksheet::with('item');
        if (auth()->user()->role === 'admin') {
            $query->withoutGlobalScope('plant');
        }
        $checksheet = $query->findOrFail($id);

        return response()->json([
            'image_path' => $checksheet->image_path,
            'item_name' => $checksheet->item->name ?? null,
            'customer' => $checksheet->item->customer ?? null,
            'part_number' => $checksheet->item->part_number ?? null,
            'sap_code' => $checksheet->item->sap_code ?? null,
            'production_date' => $checksheet->production_datetime ? \Carbon\Carbon::parse($checksheet->production_datetime)->format('d-m-Y H:i') : null,
            'qc_date' => $checksheet->qc_datetime ? \Carbon\Carbon::parse($checksheet->qc_datetime)->format('d-m-Y H:i') : null,
            'production_shift' => $checksheet->production_shift,
            'qc_shift' => $checksheet->qc_shift,
            'chemical_copper' => $checksheet->chemical_copper,
            'chemical_nikel' => $checksheet->chemical_nikel,
            'chemical_eching' => $checksheet->chemical_eching,
            'chemical_abu' => $checksheet->chemical_abu,
            'position_remark_judgment' => $checksheet->position_remark_judgment,
            'position_remark_no_lot' => $checksheet->position_remark_no_lot,
            'result_remark' => $checksheet->result_remark,
            'operator_initials' => $checksheet->operator_initials,
        ]);
    }

    public function edit($id)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }
        $query = CrossCutPaintingChecksheet::query();
        if (auth()->user()->role === 'admin') {
            $query->withoutGlobalScope('plant');
        }
        $checksheet = $query->findOrFail($id);
        $items = Item::byCategory('Cross Cut Painting')
            ->where('plant_id', $checksheet->plant_id)
            ->orderBy('name')
            ->get();

        $nextProcesses = \App\Models\NextProcess::where('plant_id', $checksheet->plant_id)
            ->where('module', 'cross_cut_painting')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        if (request()->ajax()) {
            return view('cross_cut_painting.partials.edit_form', compact('checksheet', 'items', 'nextProcesses'));
        }

        return view('cross_cut_painting.edit', compact('checksheet', 'items', 'nextProcesses'));
    }

    public function update(UpdateCrossCutPaintingChecksheetRequest $request, $id)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }
        try {
            $this->paintingService->updateChecksheet($id, $request->validated());
            $checksheet = \App\Models\CrossCutPaintingChecksheet::find($id);
            ActivityLogger::log('updated', $checksheet, "Memperbarui checksheet Cross Cut Painting: " . ($checksheet->item?->name ?? 'Unknown'));
            
            $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'search', 'shift', 'operator_initials', 'customer'];
            $redirectParams = $request->only($preservationKeys);
            return redirect()->route('cross_cut_painting.index', $redirectParams)->with('success', 'Data berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui data: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, $id)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }
        try {
            $checksheet = CrossCutPaintingChecksheet::find($id);
            $itemName = $checksheet?->item?->name ?? 'Unknown';
            $this->paintingService->deleteChecksheet($id);
            \App\Helpers\ActivityLogger::log('deleted', null, "Menghapus checksheet Cross Cut Painting: {$itemName}");
            
            $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'search', 'shift', 'operator_initials', 'customer'];
            $redirectParams = $request->only($preservationKeys);
            return redirect()->route('cross_cut_painting.index', $redirectParams)->with('success', 'Data Cross Cut Painting berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    public function bulkDestroy(Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action. Managers can only perform approvals.'
            ], 403);
        }

        $ids = $request->input('ids');

        if (empty($ids) || !is_array($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang dipilih untuk dihapus.'
            ], 400);
        }

        try {
            \DB::beginTransaction();

            $checksheets = CrossCutPaintingChecksheet::whereIn('id', $ids)->get();

            if ($checksheets->isEmpty()) {
                \DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan.'
                ], 404);
            }

            foreach ($checksheets as $checksheet) {
                $itemName = $checksheet->item ? $checksheet->item->name : 'Unknown';
                $this->paintingService->deleteChecksheet($checksheet->id);
                ActivityLogger::log('deleted', null, "Menghapus checksheet Cross Cut Painting: {$itemName} secara massal");
            }

            \DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($ids) . ' data berhasil dihapus.',
                'redirect' => route('cross_cut_painting.index', $request->except(['ids', '_token']))
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approve(Request $request, $id, $type)
    {
        $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'search', 'shift', 'operator_initials', 'customer'];
        $redirectParams = $request->only($preservationKeys);
        try {
            $data = [];
            $this->paintingService->singleApprove($id, $type, $data);
            $checksheet = \App\Models\CrossCutPaintingChecksheet::find($id);
            $mapping = $this->getApprovalMapping($type);
            $label = $mapping['label'] ?? $type;
            ActivityLogger::log('approved', $checksheet, "Melakukan approval ({$label}) pada checksheet Cross Cut Painting: " . ($checksheet->item?->name ?? 'Unknown'));

            return redirect()->route('cross_cut_painting.index', $redirectParams)->with('success', 'Cross Cut Painting Checksheet approved successfully.');
        } catch (\Exception $e) {
            if ($e->getCode() == 403)
                abort(403);
            return redirect()->route('cross_cut_painting.index', $redirectParams)->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, $id, $type)
    {
        $request->validate([
            'rejection_remarks' => 'required|string|min:10|max:500',
        ]);

        $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'search', 'shift', 'operator_initials', 'customer'];
        $redirectParams = $request->only($preservationKeys);
        try {
            $this->paintingService->rejectChecksheet($id, $type, $request->rejection_remarks);
            $checksheet = CrossCutPaintingChecksheet::find($id);
            \App\Helpers\ActivityLogger::log('rejected', $checksheet, "Melakukan rejection pada checksheet Cross Cut Painting: " . ($checksheet->item?->name ?? 'Unknown'));
            return redirect()->route('cross_cut_painting.index', $redirectParams)
                ->with('warning', 'Checksheet telah ditolak.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menolak checksheet: ' . $e->getMessage());
        }
    }

    public function exportPdf(Request $request)
    {
        $filters = $request->only(['date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'operator_initials', 'customer', 'shift']);

        // Default to today if no date range is provided
        if (empty($filters['start_date']) && empty($filters['end_date'])) {
            $filters['start_date'] = now()->toDateString();
            $filters['end_date'] = now()->toDateString();
        }

        $query = $this->paintingService->buildFilteredQuery($filters)->latest();

        if ($request->has('page')) {
            $checksheets = $query->paginate(10)->getCollection();
        } else {
            $checksheets = $query->get();
        }

        $itemName = null;
        if ($request->filled('item_id')) {
            $item = Item::find($request->item_id);
            $itemName = $item ? $item->name : 'Item tidak diketahui';
        }

        $viewData = [
            'checksheets' => $checksheets,
            'startDate' => $request->start_date ? \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') : 'Semua',
            'endDate' => $request->end_date ? \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') : 'Semua',
            'item_id' => $request->item_id,
            'itemName' => $itemName,
            'approval_status' => $request->approval_status,
            'plantName' => \App\Models\Plant::resolveName($request->plant ?? auth()->user()->plant_id),
        ];

        $pdf = Pdf::loadView('cross_cut_painting.pdf', $viewData);
        return $pdf->setPaper('a4', 'landscape')->stream('laporan-cross-cut-painting.pdf');
    }

    public function printView(Request $request)
    {
        $filters = $request->only(['id', 'date_type', 'start_date', 'end_date', 'approval_status', 'item_id', 'search', 'shift', 'operator_initials', 'customer', 'entry_method', 'plant']);

        if ($request->get('view_mode') === 'verifikasi') {
            $filters['entry_method'] = 'verification';
        } else {
            $filters['entry_method'] = 'regular';
        }

        // ponytail: ambil seluruh data sesuai filter aktif tanpa limitasi paginasi (10)
        $checksheets = $this->paintingService->buildFilteredQuery($filters)->get();

        $plantInput = $request->input('plant') ?? (auth()->check() && auth()->user()->plant ? auth()->user()->plant->code ?? auth()->user()->plant->name : 'karawang');
        $plantCode = (is_string($plantInput) && strlen($plantInput) > 30) ? \App\Models\Plant::where('id', $plantInput)->value('code') : (string) $plantInput;
        $plantCode = strtolower($plantCode ?: 'karawang');
        $plantName = \App\Models\Plant::resolveName($plantCode);
        $startDate = !empty($filters['start_date']) ? \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') : 'Semua';
        $endDate   = !empty($filters['end_date'])   ? \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y')   : 'Semua';

        $selectedItem = null;
        if ($request->filled('item_id')) {
            $selectedItem = Item::find($request->item_id);
        }

        $docHeader = \App\Models\GeneralSetting::getDocHeader('cross_cut_painting', $plantCode, [
            'judul'      => 'LAPORAN DATA CROSS CUT TEST PAINTING',
            'no_dokumen' => 'QC-KRW-F-0215',
            'tgl_terbit' => '25/03/2015',
            'revisi'     => '3',
            'tgl_revisi' => '22/12/2025',
            'halaman'    => '1/1'
        ]);

        return view('cross_cut_painting.print', compact('checksheets', 'filters', 'plantName', 'plantCode', 'startDate', 'endDate', 'docHeader', 'selectedItem'));
    }

    public function editApproval($id)
    {
        $checksheet = CrossCutPaintingChecksheet::findOrFail($id);
        if (request()->ajax()) {
            return view('cross_cut_painting.partials.edit_approval_form', compact('checksheet'));
        }
        return view('cross_cut_painting.edit_approval', compact('checksheet'));
    }

    public function updateApproval(Request $request, $id)
    {
        $validated = $request->validate([
            'karu_qc' => 'required|in:Pending,Approved,Rejected',
            'kashift_plating' => 'required|in:Pending,Approved,Rejected',
            'supervisor_plating' => 'required|in:Pending,Approved,Rejected',
            'supervisor_qc' => 'required|in:Pending,Approved,Rejected',
            'asst_manager_qc' => 'required|in:Pending,Approved,Rejected',
            'asst_manager_plating' => 'required|in:Pending,Approved,Rejected',
        ]);

        try {
            $this->paintingService->updateApprovalStatus($id, $validated);
            $checksheet = \App\Models\CrossCutPaintingChecksheet::find($id);

            // Jika status dirubah menjadi Rejected melalui modal admin, kirim notifikasi dan berikan remarks
            if ($checksheet->approval_status === 'Rejected' && empty($checksheet->rejection_remarks)) {
                $checksheet->rejection_remarks = "[Admin] Status dirubah menjadi Rejected via Edit Status - " . auth()->user()->name . " (" . now()->format('d/m/Y H:i') . ")";
                $checksheet->save();

                try {
                    $notificationService = app(\App\Services\NotificationService::class);
                    $notificationService->notifyRejection($checksheet, 'Cross Cut Painting', auth()->user()->name);
                } catch (\Exception $ne) {
                    \Illuminate\Support\Facades\Log::error('Gagal kirim notifikasi rejection: ' . $ne->getMessage());
                }
            }

            \App\Helpers\ActivityLogger::log('updated', $checksheet, "Memperbarui status approval (Admin) pada checksheet Cross Cut Painting: " . ($checksheet->item?->name ?? 'Unknown'));
            
            $preservationKeys = ['page', 'plant', 'date_type', 'start_date', 'end_date', 'item_id', 'approval_status', 'search', 'shift', 'operator_initials', 'customer'];
            $redirectParams = $request->only($preservationKeys);
            return redirect()->route('cross_cut_painting.index', $redirectParams)->with('success', 'Status approval berhasil diperbarui oleh Admin.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui status approval: ' . $e->getMessage());
        }
    }

    protected function applySequentialApprovalFilter($query, $type)
    {
        $stepOrder = [
            'karu_qc' => 1,
            'kashift_qc' => 1,
            'kashift' => 1,
            'kashift_plating' => 2,
            'supervisor' => 3,
            'supervisor_qc' => 3,
            'supervisor_plating' => 4,
            'asst_manager_plating' => 5,
            'asst_manager' => 6,
            'asst_manager_qc' => 6,
            'manager' => 7,
            'manager_qc' => 7,
            'manager_plating' => 7,
        ];

        $sequence = [
            1 => 'karu_qc',
            2 => 'kashift_plating',
            3 => 'supervisor_qc',
            4 => 'supervisor_plating',
            5 => 'asst_manager_plating',
            6 => 'asst_manager_qc',
        ];

        $currentStep = $stepOrder[$type] ?? 0;
        
        if ($currentStep > 1) {
            for ($i = 1; $i < $currentStep; $i++) {
                if (isset($sequence[$i])) {
                    $prevField = $sequence[$i];
                    $query->whereNotNull($prevField)->where($prevField, '!=', 'REJECTED');
                }
            }
        }
    }
}
