<?php

namespace App\Services;

use App\Models\CrossCutPaintingChecksheet;
use App\Models\Item;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CrossCutPaintingChecksheetService extends BaseService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Get filtered checksheets with pagination
     * 
     * @param array $filters
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getFilteredChecksheets(array $filters)
    {
        return $this->buildFilteredQuery($filters)->paginate(10)->withQueryString();
    }

    /**
     * Build the filtered query
     * 
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function buildFilteredQuery(array $filters)
    {
        $query = CrossCutPaintingChecksheet::with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->orderBy('qc_datetime', 'desc')
            ->orderBy('created_at', 'desc');

        // Apply plant filter if present
        if (isset($filters['plant'])) {
            $query->where($query->getModel()->getTable() . '.plant_id', $this->resolvePlantId($filters['plant']));
        }

        $dateType = $filters['date_type'] ?? 'qc';
        [$dateCol, $shiftCol] = match ($dateType) {
            'production' => ['cross_cut_painting_checksheets.production_datetime', 'cross_cut_painting_checksheets.production_shift'],
            default => ['cross_cut_painting_checksheets.qc_datetime', 'cross_cut_painting_checksheets.qc_shift'],
        };

        if (!empty($filters['start_date'])) {
            $query->where($dateCol, '>=', $filters['start_date'] . ' 00:00:00');
        }

        if (!empty($filters['end_date'])) {
            $query->where($dateCol, '<=', $filters['end_date'] . ' 23:59:59');
        }
        if (!empty($filters['item_id'])) {
            $query->where('item_id', $filters['item_id']);
        }

        if (!empty($filters['approval_status'])) {
            $this->applyApprovalStatusFilter($query, $filters['approval_status']);
        }

        if (!empty($filters['search'])) {
            $searchTerm = $filters['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('item', function ($itemQuery) use ($searchTerm) {
                    $itemQuery->withoutGlobalScope('plant')
                        ->where(function ($iq) use ($searchTerm) {
                            $iq->where('name', 'like', "%{$searchTerm}%")
                                ->orWhere('customer', 'like', "%{$searchTerm}%")
                                ->orWhere('part_number', 'like', "%{$searchTerm}%");
                        });
                })->orWhere('operator_initials', 'like', "%{$searchTerm}%");
            });
        }

        // operator_initials filter
        if (!empty($filters['operator_initials'])) {
            $query->where('operator_initials', $filters['operator_initials']);
        }

        // customer filter
        if (!empty($filters['customer'])) {
            $query->whereHas('item', function ($q) use ($filters) {
                $q->withoutGlobalScope('plant')->where('customer', $filters['customer']);
            });
        }

        if (!empty($filters['shift'])) {
            $query->where($shiftCol, $filters['shift']);
        }

        // ID filter
        if (!empty($filters['id'])) {
            $query->where('id', $filters['id']);
        }

        if (!empty($filters['approval_method'])) {
            \App\Helpers\ApprovalHelper::applyApprovalMethodFilter($query, $filters['approval_method']);
        }

        return $query;
    }

    /**
     * Create new cross cut painting checksheet
     * 
     * @param array $data
     * @return CrossCutPaintingChecksheet
     */
    public function createChecksheet(array $data): CrossCutPaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $imagePath = null;
            if (isset($data['image']) && $data['image'] instanceof \Illuminate\Http\UploadedFile) {
                $realPath = $data['image']->getRealPath();
                if (!$data['image']->isValid() || empty($realPath) || !file_exists($realPath)) {
                    $errMsg = $data['image']->getErrorMessage() ?: 'File temporary tidak ditemukan.';
                    \Log::error("Upload failed in CrossCutPaintingChecksheetService. Error: {$errMsg}");
                    throw new \Exception("Gambar gagal diunggah atau hilang dari server temporer ({$errMsg}). Silakan coba lagi.");
                }
                $imagePath = \App\Helpers\ImageCompressor::compressAndStore($data['image'], 'cross_cut_images');
            }

            $item = Item::withoutGlobalScope('plant')->findOrFail($data['item_id']);
            $plantId = $this->resolvePlantId($data['plant_id'] ?? $data['plant'] ?? auth()->user()->plant_id);
            $totalPlantId = \App\Models\Plant::resolveId('total');
            if (empty($plantId) || $plantId === $totalPlantId) {
                $plantId = $item->plant_id;
            } elseif ($item->plant_id && $item->plant_id !== $plantId) {
                throw new \Exception('Item part yang dipilih tidak sesuai dengan plant tujuan.');
            }

            $checksheet = CrossCutPaintingChecksheet::create([
                'plant_id' => $plantId,
                'item_id' => $data['item_id'],
                'line' => $data['line'] ?? null,
                'production_shift' => $data['production_shift'],
                'qc_shift' => $data['qc_shift'],
                'production_datetime' => $data['production_datetime'],
                'qc_datetime' => $data['qc_datetime'],
                'image_path' => $imagePath,
                'pencil_scratch' => $data['pencil_scratch'] ?? null,
                'tap_test' => $data['tap_test'] ?? null,
                'position_remark_judgment' => $data['position_remark_judgment'],
                'keterangan' => $data['keterangan'] ?? null,
                'next_proses' => $data['next_proses'] ?? null,
                'cycle_time' => $data['cycle_time'] ?? null,
                'operator_initials' => $data['operator_initials'] ?? null,
                'defects' => $data['defects'] ?? null,
            ]);

            \Illuminate\Support\Facades\Cache::forget("crosscut_painting_filter_items_{$checksheet->plant_id}");
            \Illuminate\Support\Facades\Cache::forget("crosscut_painting_filter_customers_{$checksheet->plant_id}");
            \Illuminate\Support\Facades\Cache::forget("crosscut_painting_filter_init_{$checksheet->plant_id}");

            DB::commit();

            Log::info('Checksheet Cross Cut Painting berhasil dibuat', [
                'user_id' => auth()->id(),
                'checksheet_id' => $checksheet->id,
                'plant_id' => $checksheet->plant_id
            ]);

            // Notifications

            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membuat checksheet Cross Cut Painting', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Update cross cut painting checksheet
     * 
     * @param int $id
     * @param array $data
     * @return CrossCutPaintingChecksheet
     */
    public function updateChecksheet(int $id, array $data): CrossCutPaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = CrossCutPaintingChecksheet::findOrFail($id);

            $imagePath = $checksheet->image_path;
            if (isset($data['image']) && $data['image'] instanceof \Illuminate\Http\UploadedFile) {
                $realPath = $data['image']->getRealPath();
                if (!$data['image']->isValid() || empty($realPath) || !file_exists($realPath)) {
                    $errMsg = $data['image']->getErrorMessage() ?: 'File temporary tidak ditemukan.';
                    \Log::error("Upload failed in CrossCutPaintingChecksheetService update. Error: {$errMsg}");
                    throw new \Exception("Gambar gagal diunggah atau hilang dari server temporer ({$errMsg}). Silakan coba lagi.");
                }

                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $data['image']->store('cross_cut_images', 'public');
            }

            $checksheet->update(array_merge($data, ['image_path' => $imagePath]));

            DB::commit();

            Log::info('Checksheet Cross Cut Painting berhasil diperbarui', [
                'user_id' => auth()->id(),
                'checksheet_id' => $checksheet->id,
                'plant_id' => $checksheet->plant_id
            ]);

            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui checksheet Cross Cut Painting', [
                'user_id' => auth()->id(),
                'checksheet_id' => $id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Delete cross cut painting checksheet
     * 
     * @param int $id
     * @return bool
     */
    public function deleteChecksheet(int $id): bool
    {
        DB::beginTransaction();
        try {
            $query = CrossCutPaintingChecksheet::query();
            if (auth()->user()->role === 'admin') {
                $query->withoutGlobalScope('plant');
            }
            $checksheet = $query->findOrFail($id);

            if ($checksheet->image_path) {
                Storage::disk('public')->delete($checksheet->image_path);
            }
            $checksheet->delete();

            DB::commit();

            Log::info('Checksheet Cross Cut Painting berhasil dihapus', [
                'user_id' => auth()->id(),
                'checksheet_id' => $id
            ]);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menghapus checksheet Cross Cut Painting', [
                'user_id' => auth()->id(),
                'checksheet_id' => $id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update approval status (admin)
     * 
     * @param int $id
     * @param array $data
     * @return CrossCutPaintingChecksheet
     */
    public function updateApprovalStatus(int $id, array $data): CrossCutPaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = CrossCutPaintingChecksheet::findOrFail($id);
            $user = auth()->user();

            $this->updateLevel($checksheet, 'karu_qc', 'karu_qc_approved_at', $data['karu_qc'], $user);
            $this->updateLevel($checksheet, 'kashift_plating', 'kashift_plating_approved_at', $data['kashift_plating'], $user);
            $this->updateLevel($checksheet, 'supervisor_plating', 'supervisor_plating_approved_at', $data['supervisor_plating'], $user);
            $this->updateLevel($checksheet, 'supervisor_qc', 'supervisor_approved_at', $data['supervisor_qc'], $user);
            $this->updateLevel($checksheet, 'asst_manager_plating', 'asst_manager_plating_approved_at', $data['asst_manager_plating'], $user);
            $this->updateLevel($checksheet, 'asst_manager_qc', 'asst_manager_approved_at', $data['asst_manager_qc'], $user);

            if (
                $checksheet->asst_manager_qc === 'REJECTED' ||
                $checksheet->asst_manager_plating === 'REJECTED' ||
                $checksheet->supervisor_qc === 'REJECTED' ||
                $checksheet->supervisor_plating === 'REJECTED' ||
                $checksheet->kashift_plating === 'REJECTED' ||
                $checksheet->karu_qc === 'REJECTED'
            ) {
                $checksheet->approval_status = 'Rejected';
            } elseif ($checksheet->asst_manager_qc && $checksheet->asst_manager_qc !== 'REJECTED') {
                $checksheet->approval_status = 'Approved';
                $checksheet->rejection_remarks = null;
            } else {
                $checksheet->approval_status = 'Pending';
                $checksheet->rejection_remarks = null;
            }

            $checksheet->save();

            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Apply approval status filter to query
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $status
     * @return void
     */
    private function applyApprovalStatusFilter($query, string $status): void
    {
        if ($status == 'approved') {
            $query->whereNotNull('manager_qc')->where('manager_qc', '!=', 'REJECTED');
        } elseif ($status == 'rejected') {
            $query->where(function ($q) {
                $q->where('karu_qc', 'REJECTED')
                    ->orWhere('kashift_plating', 'REJECTED')
                    ->orWhere('supervisor_plating', 'REJECTED')
                    ->orWhere('supervisor_qc', 'REJECTED')
                    ->orWhere('asst_manager_plating', 'REJECTED')
                    ->orWhere('manager_plating', 'REJECTED')
                    ->orWhere('manager_qc', 'REJECTED');
            });
        } elseif ($status == 'pending') {
            $query->whereNull('karu_qc');
        }
    }

    /**
     * Update single approval level
     * 
     * @param CrossCutPaintingChecksheet $checksheet
     * @param string $field
     * @param string $dateField
     * @param string $status
     * @param $user
     * @return void
     */
    private function updateLevel(CrossCutPaintingChecksheet $checksheet, $field, $dateField, $status, $user): void
    {
        if ($status === 'Approved') {
            if (is_null($checksheet->$field) || $checksheet->$field === 'REJECTED') {
                $checksheet->$field = $user->name;
                $checksheet->$dateField = now();
            }
        } elseif ($status === 'Rejected') {
            if ($checksheet->$field !== 'REJECTED') {
                $checksheet->$field = 'REJECTED';
                $checksheet->$dateField = now();
            }
        } else {
            $checksheet->$field = null;
            $checksheet->$dateField = null;
        }
    }

    /**
     * Handle single level approval
     * 
     * @param int $id
     * @param string $type
     * @param array $data
     * @return CrossCutPaintingChecksheet
     */
    public function singleApprove(int $id, string $type, array $data): CrossCutPaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $query = CrossCutPaintingChecksheet::query();
            if (auth()->user()->role === 'admin') {
                $query->withoutGlobalScope('plant');
            }
            $checksheet = $query->findOrFail($id);
            $user = auth()->user();

            // Role validation
            if ($user->role !== 'admin') {
                if ($user->plant === 'jakarta') {
                    throw new \Exception('User Jakarta tidak memiliki akses approval untuk Cross Cut.', 403);
                }

                $allowedRole = $type;
                if ($type === 'supervisor')
                    $allowedRole = 'supervisor';
                if ($type === 'manager')
                    $allowedRole = 'manager';
                if ($type === 'asst_manager')
                    $allowedRole = 'asst_manager';
                if ($type === 'asst_manager_plating')
                    $allowedRole = 'asst_manager_plating';
                if ($user->role !== $allowedRole) {
                    throw new \Exception('Unauthorized to approve at this level.', 403);
                }
            }

            // Check if rejected
            $field = $this->getApprovalField($type);
            $wasRejected = ($checksheet->$field === 'REJECTED');
            if ($wasRejected) {
                $checksheet->rejection_remarks = null;
            }

            // Check if already approved
            if ($checksheet->$field && $checksheet->$field !== 'REJECTED') {
                throw new \Exception("Checksheet sudah disetujui oleh " . $this->getApprovalLabel($type));
            }

            // Sequential check
            $this->checkSequentialApproval($checksheet, $type);

            // Apply approval
            $checksheet->$field = $user->name;
            $dateField = $this->getApprovalDateField($type);
            $checksheet->$dateField = now();

            if ($type === 'asst_manager') {
                $checksheet->approval_status = 'Approved';
            }

            // Record approval method (auto determine sampling vs bulk based on quota)
            $methods = $checksheet->approval_methods ?? [];
            if (is_string($methods)) {
                $methods = json_decode($methods, true) ?: [];
            }
            if (!is_array($methods)) {
                $methods = [];
            }
            $determinedMethod = \App\Helpers\ApprovalHelper::determineApprovalMethod($checksheet, $type);
            $methods[$type] = $determinedMethod;
            $checksheet->approval_methods = $methods;

            $checksheet->save();
            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Reject checksheet at a specific level
     * 
     * @param int $id
     * @param string $type
     * @param string $remarks
     * @return CrossCutPaintingChecksheet
     */
    public function rejectChecksheet(int $id, string $type, string $remarks): CrossCutPaintingChecksheet
    {
        DB::beginTransaction();
        try {
            $checksheet = CrossCutPaintingChecksheet::findOrFail($id);
            $field = $this->getApprovalField($type);

            $checksheet->$field = 'REJECTED';
            $checksheet->rejection_remarks = $remarks;
            $checksheet->approval_status = 'Rejected';
            $checksheet->save();

            DB::commit();
            return $checksheet;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function getApprovalField($type)
    {
        $fields = [
            'karu_qc' => 'karu_qc',
            'kashift_plating' => 'kashift_plating',
            'supervisor_plating' => 'supervisor_plating',
            'asst_manager_plating' => 'asst_manager_plating',
            'supervisor' => 'supervisor_qc',
            'asst_manager' => 'asst_manager_qc',
            'manager_plating' => 'manager_plating',
            'manager' => 'manager_qc',
        ];
        return $fields[$type] ?? $type;
    }

    private function getApprovalDateField($type)
    {
        $fields = [
            'karu_qc' => 'karu_qc_approved_at',
            'kashift_plating' => 'kashift_plating_approved_at',
            'supervisor_plating' => 'supervisor_plating_approved_at',
            'asst_manager_plating' => 'asst_manager_plating_approved_at',
            'supervisor' => 'supervisor_approved_at',
            'asst_manager' => 'asst_manager_approved_at',
            'manager_plating' => 'manager_plating_approved_at',
            'manager' => 'manager_approved_at',
        ];
        return $fields[$type] ?? "{$type}_approved_at";
    }

    private function getApprovalLabel($type)
    {
        $labels = [
            'karu_qc' => 'Karu QC',
            'kashift_plating' => 'Kashift Painting',
            'supervisor_plating' => 'SPV Painting',
            'asst_manager_plating' => 'Asst Manager Painting',
            'supervisor' => 'SPV Quality',
            'asst_manager' => 'Asst Manager QC',
        ];
        return $labels[$type] ?? ucfirst($type);
    }

    private function checkSequentialApproval($checksheet, $currentType)
    {
        $sequence = [
            'karu_qc',
            'kashift_plating',
            'supervisor', 
            'supervisor_plating',
            'asst_manager_plating',
            'asst_manager',
        ];

        $currentIndex = array_search($currentType, $sequence);
        
        if ($currentIndex > 0) {
            for ($i = $currentIndex - 1; $i >= 0; $i--) {
                $prevType = $sequence[$i];
                $prevField = $this->getApprovalField($prevType);
                if (empty($checksheet->$prevField) || $checksheet->$prevField === 'REJECTED') {
                    $prevLabel = $this->getApprovalLabel($prevType);
                    // ponytail: manual exception thrown if preceding roles haven't approved yet
                    throw new \Exception("Tidak bisa approve loncat. {$prevLabel} harus approve terlebih dahulu.");
                }
            }
        }
    }
}
