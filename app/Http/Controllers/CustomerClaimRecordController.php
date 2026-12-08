<?php

namespace App\Http\Controllers;

use App\Models\CustomerClaimRecord;
use App\Models\Plant;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Helpers\ActivityLogger;
use Carbon\Carbon;

class CustomerClaimRecordController extends Controller
{
    /**
     * Apply shared filter & smart NLP search clauses (used by exportPdf & printView).
     */
    private function applyClaimFilters($query, Request $request): void
    {
        if ($request->filled('plant')) {
            $plantId = Plant::resolveId($request->plant);
            if ($plantId) {
                $query->where('plant_id', $plantId);
            }
        }

        if ($request->filled('customer')) {
            $query->where('customer', $request->customer);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal_claim', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal_claim', '<=', $request->end_date);
        }

        if ($request->filled('smart_filter')) {
            $query->where('id', $request->smart_filter);
        }

        if ($request->filled('claim_type')) {
            $query->where('claim_type', $request->claim_type);
        }

        if ($request->filled('search')) {
            $rawSearch = strtolower(trim((string) $request->search));
            $stops = ['tolong', 'keluarkan', 'semua', 'di', 'pada', 'proses', 'nah', 'langsung', 'nya', 'tampilkan', 'cari', 'carikan', 'yang', 'ada', 'dan', 'atau', 'buatkan', 'buat', 'data', 'problem', 'masalah', 'part', 'claim', 'customer', 'database', 'dari', 'ke', 'untuk'];
            $keywords = array_values(array_filter(preg_split('/[\s,.]+/', $rawSearch), fn ($w) => $w !== '' && !in_array($w, $stops, true)));
            if (empty($keywords)) {
                $keywords = [$rawSearch];
            }

            foreach ($keywords as $kw) {
                $query->where(function ($q) use ($kw) {
                    $q->where('customer', 'LIKE', '%' . $kw . '%')
                      ->orWhere('plant_up_customer', 'LIKE', '%' . $kw . '%')
                      ->orWhere('claim_type', 'LIKE', '%' . $kw . '%')
                      ->orWhere('eksternal_internal', 'LIKE', '%' . $kw . '%')
                      ->orWhere('no_report', 'LIKE', '%' . $kw . '%')
                      ->orWhere('project', 'LIKE', '%' . $kw . '%')
                      ->orWhere('nama_part', 'LIKE', '%' . $kw . '%')
                      ->orWhere('problem', 'LIKE', '%' . $kw . '%')
                      ->orWhere('kategori_defect', 'LIKE', '%' . $kw . '%')
                      ->orWhere('kategori_penyimpangan', 'LIKE', '%' . $kw . '%')
                      ->orWhere('action_taken', 'LIKE', '%' . $kw . '%')
                      ->orWhere('feedback', 'LIKE', '%' . $kw . '%')
                      ->orWhere('status_feedback', 'LIKE', '%' . $kw . '%')
                      ->orWhere('status_cm', 'LIKE', '%' . $kw . '%')
                      ->orWhere('monitoring', 'LIKE', '%' . $kw . '%')
                      ->orWhere('monitoring_status', 'LIKE', '%' . $kw . '%')
                      ->orWhere('evaluasi', 'LIKE', '%' . $kw . '%')
                      ->orWhere('initial_operator', 'LIKE', '%' . $kw . '%')
                      ->orWhere('initial_inspektor', 'LIKE', '%' . $kw . '%');
                });
            }
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = CustomerClaimRecord::with(['plant', 'creator'])
            ->orderBy('tanggal_claim', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $resolvedPlantId = null;
        if ($request->filled('plant')) {
            $resolvedPlantId = Plant::resolveId($request->plant);
            if ($resolvedPlantId) {
                $query->where('plant_id', $resolvedPlantId);
            }
        }

        // Load records client-side for instant Kakotora-style live search & filtering
        $records = $query->get();

        $plants = Plant::orderBy('name')->get();
        $customersQuery = CustomerClaimRecord::whereNotNull('customer')
            ->where('customer', '!=', '');
        if ($resolvedPlantId) {
            $customersQuery->where('plant_id', $resolvedPlantId);
        }
        $customers = $customersQuery->distinct()->orderBy('customer')->pluck('customer');
        $plantId = $resolvedPlantId ?: (auth()->check() ? auth()->user()->plant_id : null);

        return view('customer_claim_records.index', compact('records', 'plants', 'plantId', 'customers'));
    }

    /**
     * Export records to PDF.
     */
    public function exportPdf(Request $request)
    {
        $query = CustomerClaimRecord::with(['plant', 'creator'])
            ->orderBy('tanggal_claim', 'desc');

        $this->applyClaimFilters($query, $request);

        $records = $query->get();

        // Resolve plant name for display
        $plantName = 'ALL PLANTS';
        if ($request->filled('plant')) {
            $plantId = Plant::resolveId($request->plant);
            if ($plantId) {
                $plant = Plant::find($plantId);
                if ($plant) {
                    $plantName = strtoupper($plant->name);
                }
            }
        }

        // Compute Periode from displayed data if not explicitly set
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->format('d/m/Y');
            $endDate = \Carbon\Carbon::parse($request->end_date)->format('d/m/Y');
        } else {
            $startDate = $records->isNotEmpty() ? \Carbon\Carbon::parse($records->min('tanggal_claim'))->format('d/m/Y') : '-';
            $endDate = $records->isNotEmpty() ? \Carbon\Carbon::parse($records->max('tanggal_claim'))->format('d/m/Y') : '-';
        }

        // Compute Customer from displayed data if not explicitly set
        if ($request->filled('customer')) {
            $displayCustomer = strtoupper($request->customer);
        } else {
            if ($records->isEmpty()) {
                $displayCustomer = '-';
            } else {
                $uniqueCustomers = $records->pluck('customer')->map(function($c) { return strtoupper(trim($c)); })->filter()->unique()->values();
                $displayCustomer = $uniqueCustomers->implode(', ');
            }
        }

        $pdf = Pdf::loadView('customer_claim_records.pdf', compact('records', 'plantName', 'request', 'startDate', 'endDate', 'displayCustomer'))
            ->setPaper('a4', 'landscape');

        $filename = 'List_Claim_Customer_' . str_replace(' ', '_', $plantName) . '_' . date('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Display a minimalist view for browser printing.
     */
    public function printView(Request $request)
    {
        $query = CustomerClaimRecord::with(['plant', 'creator'])
            ->orderBy('tanggal_claim', 'desc');

        $this->applyClaimFilters($query, $request);

        $records = $query->get();

        // Plant info for header
        $plantName = 'ALL PLANTS';
        $plantCode = 'karawang';
        if ($request->filled('plant')) {
            $plantId = Plant::resolveId($request->plant);
            $plant = Plant::find($plantId);
            if ($plant) {
                $plantName = $plant->name;
                $plantCode = strtolower($plant->code);
            }
        }

        // Compute Periode from displayed data if not explicitly set
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->format('d/m/Y');
            $endDate = \Carbon\Carbon::parse($request->end_date)->format('d/m/Y');
        } else {
            $startDate = $records->isNotEmpty() ? \Carbon\Carbon::parse($records->min('tanggal_claim'))->format('d/m/Y') : '-';
            $endDate = $records->isNotEmpty() ? \Carbon\Carbon::parse($records->max('tanggal_claim'))->format('d/m/Y') : '-';
        }

        // Compute Customer from displayed data if not explicitly set
        if ($request->filled('customer')) {
            $displayCustomer = strtoupper($request->customer);
        } else {
            if ($records->isEmpty()) {
                $displayCustomer = '-';
            } else {
                $uniqueCustomers = $records->pluck('customer')->map(function($c) { return strtoupper(trim($c)); })->filter()->unique()->values();
                $displayCustomer = $uniqueCustomers->implode(', ');
            }
        }

        return view('customer_claim_records.print', compact('records', 'plantName', 'plantCode', 'startDate', 'endDate', 'displayCustomer'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal_claim' => 'required|date',
            'customer' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
            'nama_part' => 'required|string|max:255',
            'problem' => 'required|string',
            'qty' => 'required|integer|min:0',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,xlsx,xls,pptx,docx|max:10240', // 10MB max per file
        ]);

        $data = $request->except(['attachments']);
        
        // Remove dot separators for currency
        $data['total_akomodasi'] = str_replace('.', '', $data['total_akomodasi'] ?? 0);
        $data['total_overtime'] = str_replace('.', '', $data['total_overtime'] ?? 0);
        $data['total_irregular'] = str_replace('.', '', $data['total_irregular'] ?? 0);
        
        $data['attachments'] = []; // Default empty array
        $data['created_by'] = auth()->id();
        $data['total_cost'] = ($data['total_akomodasi'] ?: 0) + ($data['total_overtime'] ?: 0) + ($data['total_irregular'] ?: 0);

        if ($request->hasFile('attachments')) {
            $paths = [];
            foreach ($request->file('attachments') as $file) {
                $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
                $path = $file->storeAs('attachments/claim_customer', $filename, 'public');
                $paths[] = $path;
            }
            $data['attachments'] = $paths;
        }

        $this->applyEvaluasiAndMonitoringStatus($data);

        $record = CustomerClaimRecord::create($data);
        ActivityLogger::log('created', $record, "Menambahkan record claim customer: {$record->customer} - {$record->nama_part}");

        return redirect()->back()->with('success', 'Data claim customer berhasil ditambahkan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CustomerClaimRecord $customerClaimRecord)
    {
        $validated = $request->validate([
            'tanggal_claim' => 'required|date',
            'customer' => 'required|string|max:255',
            'plant_id' => 'required|exists:plants,id',
            'nama_part' => 'required|string|max:255',
            'problem' => 'required|string',
            'qty' => 'required|integer|min:0',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,xlsx,xls,pptx,docx|max:10240',
        ]);

        $data = $request->except(['attachments']);
        
        // Remove dot separators for currency
        $data['total_akomodasi'] = str_replace('.', '', $data['total_akomodasi'] ?? 0);
        $data['total_overtime'] = str_replace('.', '', $data['total_overtime'] ?? 0);
        $data['total_irregular'] = str_replace('.', '', $data['total_irregular'] ?? 0);

        $data['total_cost'] = ($data['total_akomodasi'] ?: 0) + ($data['total_overtime'] ?: 0) + ($data['total_irregular'] ?: 0);

        if ($request->hasFile('attachments')) {
            $paths = is_array($customerClaimRecord->attachments) ? $customerClaimRecord->attachments : [];
            foreach ($request->file('attachments') as $file) {
                $filename = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
                $path = $file->storeAs('attachments/claim_customer', $filename, 'public');
                $paths[] = $path;
            }
            $data['attachments'] = $paths;
        }

        $this->applyEvaluasiAndMonitoringStatus($data);

        $customerClaimRecord->update($data);
        ActivityLogger::log('updated', $customerClaimRecord, "Memperbarui record claim customer: {$customerClaimRecord->customer} - {$customerClaimRecord->nama_part}");

        return redirect()->back()->with('success', 'Data claim customer berhasil diperbarui.');
    }

    /**
     * Delete a specific attachment.
     */
    public function deleteAttachment($id, $index)
    {
        $record = CustomerClaimRecord::findOrFail($id);
        $attachments = $record->attachments;

        if (isset($attachments[$index])) {
            $path = $attachments[$index];
            if (\Storage::disk('public')->exists($path)) {
                \Storage::disk('public')->delete($path);
            }
            unset($attachments[$index]);
            $record->attachments = array_values($attachments); // Re-index
            $record->save();
            ActivityLogger::log('deleted', $record, "Menghapus lampiran index {$index} pada record claim customer: {$record->customer}");

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'File not found.'], 404);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CustomerClaimRecord $customerClaimRecord)
    {
        // Delete all associated files
        if (is_array($customerClaimRecord->attachments)) {
            foreach ($customerClaimRecord->attachments as $path) {
                if (\Storage::disk('public')->exists($path)) {
                    \Storage::disk('public')->delete($path);
                }
            }
        }

        $recordInfo = "{$customerClaimRecord->customer} - {$customerClaimRecord->nama_part}";
        $customerClaimRecord->delete();
        ActivityLogger::log('deleted', null, "Menghapus record claim customer: {$recordInfo}");

        return redirect()->back()->with('success', 'Data claim customer berhasil dihapus.');
    }

    /**
     * Set default 4-month evaluasi date and auto-close monitoring_status if past 4 months.
     */
    private function applyEvaluasiAndMonitoringStatus(array &$data): void
    {
        if (empty($data['evaluasi']) && !empty($data['tanggal_claim'])) {
            $data['evaluasi'] = \Carbon\Carbon::parse($data['tanggal_claim'])->addMonths(4)->format('d-m-Y');
        } elseif (!empty($data['evaluasi'])) {
            $val = trim($data['evaluasi']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                $data['evaluasi'] = \Carbon\Carbon::parse($val)->format('d-m-Y');
            }
        }

        if (!empty($data['tanggal_claim'])) {
            $deadline = \Carbon\Carbon::parse($data['tanggal_claim'])->addMonths(4);
            if ($deadline->lt(\Carbon\Carbon::today())) {
                $data['monitoring_status'] = 'Close';
            }
        }
    }
}
