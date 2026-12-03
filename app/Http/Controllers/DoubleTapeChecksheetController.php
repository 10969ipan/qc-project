<?php

namespace App\Http\Controllers;

use App\Models\DoubleTapeChecksheet;
use App\Models\Item;
use App\Services\DoubleTapeChecksheetService;
use App\Http\Requests\StoreDoubleTapeChecksheetRequest;
use App\Http\Requests\UpdateDoubleTapeChecksheetRequest;
use App\Models\Plant;
use App\Helpers\ShiftHelper;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class DoubleTapeChecksheetController extends Controller
{
    use \App\Traits\HasChecksheetApproval;
    use \App\Traits\HasChecksheetExport;

    protected $checksheetService;

    public function __construct(DoubleTapeChecksheetService $checksheetService)
    {
        $this->checksheetService = $checksheetService;
    }

    protected function getModelClass()
    {
        return DoubleTapeChecksheet::class;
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
            'Lot ID',
            'Checked (Tgl / Shift / Inisial)',
            'Jam Before',
            'Jam After',
            'Cycle Time',
            'Barang',
            'Part No',
            'Customer',
            'Total Qty',
            'Sampling Qty',
            'Total OK',
            'Total NG',
            'Judgment',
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
            $c->injection_date ? $c->injection_date->format('d/m/Y') . ' / ' . ($c->injection_shift ?? '-') . ' / ' . ($c->injection_initials ?? '-') : '-',
            $c->date->format('d/m/Y') . ' / ' . $c->shift . ' / ' . ($c->operator_initials ?? '-'),
            $c->created_at->copy()->subSeconds($c->cycle_time ?? 0)->format('H:i:s'),
            $c->created_at->format('H:i:s'),
            $c->cycle_time ?? '-',
            $c->item->name ?? '-',
            $c->item->part_number ?? '-',
            $c->item->customer ?? '-',
            $c->total_qty,
            $c->sampling_qty,
            $c->total_ok,
            $c->total_ng,
            $c->judgment,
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

        $filters = $request->only(['id', 'date_type', 'start_date', 'end_date', 'approval_status', 'approval_method', 'item_id', 'search', 'check_type', 'qr_raw', 'shift', 'operator_initials', 'customer', 'entry_method']);
        $filters['plant'] = 'karawang';

        // Pemisah data manual (regular) vs verifikasi scan QR code:
        if ($request->get('view_mode') === 'verifikasi') {
            $filters['entry_method'] = 'verification';
        } else {
            $filters['entry_method'] = 'regular';
        }

        $checksheets = $this->checksheetService->getFilteredChecksheets($filters);
        
        $plantId = \App\Models\Plant::resolveId('karawang');

        $items = \Illuminate\Support\Facades\Cache::remember("doubletape_filter_items_v3_{$plantId}", 43200, function () use ($plantId) {
            return Item::whereExists(function ($sub) use ($plantId) {
                $sub->select(\DB::raw(1))
                    ->from('double_tape_checksheets')
                    ->whereColumn('double_tape_checksheets.item_id', 'items.id')
                    ->when($plantId, fn($q) => $q->where('double_tape_checksheets.plant_id', $plantId));
            })->orderBy('name')->get();
        });

        $customers = \Illuminate\Support\Facades\Cache::remember("doubletape_filter_cust_v3_{$plantId}", 43200, function () use ($items) {
            return $items->pluck('customer')
                ->filter(fn($c) => !empty($c))
                ->unique()
                ->sort()
                ->values();
        });

        $initials = \Illuminate\Support\Facades\Cache::remember("doubletape_filter_init_{$plantId}", 1800, function () use ($plantId) {
            return DoubleTapeChecksheet::where('plant_id', $plantId)
                ->where('date', '>=', now()->subDays(90))
                ->whereNotNull('operator_initials')
                ->where('operator_initials', '!=', '')
                ->distinct()
                ->pluck('operator_initials')
                ->sort();
        });

        return view('double_tape.index', compact('checksheets', 'items', 'customers', 'initials'));
    }

    public function create(Request $request)
    {
        $this->restrictToKarawang();

        $user = auth()->user();
        $items = Item::approved()->whereHas('category', function ($q) {
            $q->where('name', 'Double Tape');
        })->whereHas('plant', function ($q) {
            $q->where('code', 'karawang');
        })->orderBy('name')->get();
        $now = now();
        $defaultDate = ShiftHelper::getProductionDate($now);
        $defaultShift = ShiftHelper::getShift($now);

        $plant = \App\Models\Plant::resolveId($request->query('plant') ?? $user->plant_id);
        $nextProcesses = \App\Models\NextProcess::where('plant_id', $plant)
            ->where('module', 'double_tape')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return view('double_tape.create', compact('items', 'defaultDate', 'defaultShift', 'plant', 'nextProcesses'));
    }

    public function store(StoreDoubleTapeChecksheetRequest $request)
    {
        $this->restrictToKarawang();

        try {
            $result = $this->checksheetService->createChecksheet(
                $request->validated(),
                fn($checksheet) => $this->mapExportRow($checksheet)
            );

            if ($result['checksheet']) {
                $checksheet = $result['checksheet'];
                \App\Helpers\ActivityLogger::log('created', $checksheet, "Menambahkan checksheet Double Tape baru: {$checksheet->item->name}");
                
                $message = 'Data Checksheet Double Tape berhasil disimpan.';
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => $message,
                        'index_url' => route('double_tape.index', ['plant' => 'karawang'])
                    ]);
                }

                return redirect()->route('double_tape.index', ['plant' => 'karawang'])
                    ->with('success', $message);
            } else {
                throw new \Exception('Gagal menyimpan data checksheet.');
            }
        } catch (\Exception $e) {
            \Log::error('DoubleTape Store Error: ' . $e->getMessage());
            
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

        $checksheet = DoubleTapeChecksheet::findOrFail($id);
        $items = Item::byCategory('Double Tape')
            ->where('plant_id', $checksheet->plant_id)
            ->orderBy('name')
            ->get();

        $users = \App\Models\User::where('is_active', true)
            ->whereIn('role', ['admin', 'inspector', 'supervisor', 'kashift'])
            ->orderBy('name')
            ->get();

        $nextProcesses = \App\Models\NextProcess::where('plant_id', $checksheet->plant_id)
            ->where('module', 'double_tape')
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        if (request()->ajax()) {
            return view('double_tape.partials.edit_form', compact('checksheet', 'items', 'users', 'nextProcesses'));
        }

        return view('double_tape.edit', compact('checksheet', 'items', 'users', 'nextProcesses'));
    }

    public function update(UpdateDoubleTapeChecksheetRequest $request, $id)
    {
        $this->restrictToKarawang();

        try {
            $this->checksheetService->updateChecksheet($id, $request->validated());
            $checksheet = DoubleTapeChecksheet::find($id);
            if ($checksheet && $checksheet->item) {
                \App\Helpers\ActivityLogger::log('updated', $checksheet, "Memperbarui checksheet Double Tape: {$checksheet->item->name}");
            }

            $message = 'Checksheet Double Tape berhasil diperbarui.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'index_url' => route('double_tape.index')
                ]);
            }

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui checksheet: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Gagal memperbarui checksheet: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $this->restrictToKarawang();

        $checksheet = DoubleTapeChecksheet::find($id);
        $itemName = $checksheet ? $checksheet->item->name : 'Unknown';
        $this->checksheetService->deleteChecksheet($id);
        \App\Helpers\ActivityLogger::log('deleted', null, "Menghapus checksheet Double Tape: {$itemName}");
        return redirect()->back()->with('success', 'Data Checksheet Double Tape berhasil dihapus.');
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
            foreach ($ids as $id) {
                $this->checksheetService->deleteChecksheet($id);
            }
            \DB::commit();

            \App\Helpers\ActivityLogger::log('deleted', null, 'Menghapus multiple checksheet Double Tape');

            return response()->json([
                'success' => true,
                'message' => count($ids) . ' data berhasil dihapus.',
                'redirect' => route('double_tape.index', $request->query())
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
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $this->restrictToKarawang();

        $filters = $request->only(['id', 'date_type', 'start_date', 'end_date', 'approval_status', 'approval_method', 'item_id', 'search', 'check_type', 'qr_raw', 'shift', 'operator_initials', 'customer']);
        $filters['plant'] = 'karawang';

        $checksheets = $this->checksheetService->getQuery($filters)->latest()->get();

        $plantName = 'Karawang';
        $plantCode = 'karawang';
        $startDate = $request->start_date ? \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') : 'Semua';
        $endDate = $request->end_date ? \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') : 'Semua';

        $pdf = Pdf::loadView('double_tape.pdf', compact('checksheets', 'plantName', 'plantCode', 'startDate', 'endDate'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Double_Tape_' . date('Y-m-d_H-i-s') . '.pdf');
    }

    public function printView(Request $request)
    {
        $this->restrictToKarawang();

        $filters = $request->only(['id', 'date_type', 'start_date', 'end_date', 'approval_status', 'approval_method', 'item_id', 'search', 'check_type', 'qr_raw', 'shift', 'operator_initials', 'customer', 'entry_method']);
        $filters['plant'] = 'karawang';

        if ($request->get('view_mode') === 'verifikasi') {
            $filters['entry_method'] = 'verification';
        } else {
            $filters['entry_method'] = 'regular';
        }

        // Default ke hari ini jika tidak ada filter tanggal
        if (empty($filters['start_date']) && empty($filters['end_date']) && 
            empty($filters['item_id']) && empty($filters['operator_initials']) && 
            empty($filters['customer']) && empty($filters['search'])) {
            $filters['start_date'] = now()->toDateString();
            $filters['end_date'] = now()->toDateString();
        }

        $checksheets = $this->checksheetService->getFilteredChecksheets($filters);

        $plantName = 'Karawang';
        $plantCode = 'karawang';
        $startDate = !empty($filters['start_date']) ? \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') : 'Semua';
        $endDate   = !empty($filters['end_date'])   ? \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y')   : 'Semua';

        $docHeader = \App\Models\GeneralSetting::getDocHeader('double_tape', $plantCode, [
            'judul'      => 'LAPORAN CHECK SHEET DOUBLE TAPE',
            'no_dokumen' => 'QC-KRW-F-0213',
            'tgl_terbit' => '25/03/2015',
            'revisi'     => '3',
            'tgl_revisi' => '22/12/2025',
            'halaman'    => '1/1'
        ]);

        $selectedItem = null;
        if ($request->filled('item_id')) {
            $selectedItem = \App\Models\Item::find($request->item_id);
        }

        return view('double_tape.print', compact('checksheets', 'plantName', 'plantCode', 'startDate', 'endDate', 'docHeader', 'selectedItem'));
    }

    public function editApproval($id)
    {
        $checksheet = DoubleTapeChecksheet::findOrFail($id);
        if (request()->ajax()) {
            return view('double_tape.partials.edit_approval_form', compact('checksheet'));
        }
        return view('double_tape.edit_approval', compact('checksheet'));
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
        $checksheet = DoubleTapeChecksheet::find($id);
        if ($checksheet && $checksheet->item) {
            \App\Helpers\ActivityLogger::log('updated', $checksheet, "Memperbarui status approval (Admin) pada checksheet Double Tape: {$checksheet->item->name}");
        }

        $message = 'Status approval Double Tape berhasil diperbarui.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Report Harian: Rekap data Verification per Item & Shift (Double Tape)
     */
    public function dailyRecap(Request $request)
    {
        $startDate = $request->get('start_date') ?: ($request->get('date') ?: now()->toDateString());
        $endDate = $request->get('end_date') ?: $startDate;
        $plant = 'karawang';
        $shift = $request->get('shift');
        $operatorInitials = $request->get('operator_initials');

        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'plant' => $plant,
            'shift' => $shift,
            'operator_initials' => $operatorInitials
        ];

        $recap = $this->checksheetService->getDailyRecap($filters);
        $inspectorRecap = $this->checksheetService->getInspectorDailyRecap($filters);
        $ngRecap = $this->checksheetService->getNgDailyRecap($filters);
        
        $plantId = \App\Models\Plant::resolveId('karawang');
        $initials = DoubleTapeChecksheet::where('plant_id', $plantId)
            ->whereNotNull('operator_initials')
            ->distinct()
            ->pluck('operator_initials')
            ->sort();

        $plantModel = \App\Models\Plant::where('code', $plant)->orWhere('id', $plant)->first();
        $plantCode = $plantModel ? strtolower($plantModel->code) : 'karawang';
        $plantName = $plantModel ? $plantModel->name : 'Karawang';

        return view('double_tape.daily_recap', compact('recap', 'inspectorRecap', 'ngRecap', 'startDate', 'endDate', 'plantName', 'plantCode', 'initials'));
    }
}
