<?php

namespace App\Services;

use App\Helpers\AppMenu;
use App\Models\CrossCutChecksheet;
use App\Models\DurabilityThicknessReport;
use App\Models\Plant;
use App\Models\PlatingBalanceUsage;
use App\Models\PlatingChecksheet;
use App\Models\PlatingPartBalance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Service terpusat untuk Traceability No Lot antara
 * Plating Checksheet dan Durability Plating Report.
 *
 * Pencocokan menggunakan 5-tuple ketat:
 * (tanggal_produksi, shift_produksi, no_lot, part_name, part_number)
 */
class LotTraceabilityService
{
    private array $connectedIdsCache = [];

    private const SPV_UP_ROLES = [
        'admin',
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

    /**
     * Cek apakah user berstatus Supervisor ke atas.
     */
    public function isSpvOrAbove($user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array(strtolower(trim((string) ($user->role ?? ''))), self::SPV_UP_ROLES, true);
    }

    /**
     * Cek apakah user berhak melihat Data Uji Coba (Data 2 / Trial).
     * Mengizinkan SPV ke atas ATAU user non-SPV yang diberi hak akses di AppMenu::checkPermission.
     */
    public function canViewTrialData($user): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isSpvOrAbove($user)) {
            return true;
        }

        return (bool) AppMenu::checkPermission('standard-performance-tests-trial.index', 'view', $user);
    }

    /**
     * Cek apakah user boleh membuka langsung menu Laporan Durability Plating.
     * Role tanpa izin menu hanya mendapat tampilan read-only di modal.
     */
    public function canAccessDurabilityMenu($user, bool $isTrial = false): bool
    {
        if (!$user) {
            return false;
        }

        if ($isTrial) {
            return $this->canViewTrialData($user);
        }

        if ($this->isSpvOrAbove($user)) {
            return true;
        }

        return (bool) AppMenu::checkPermission('standard-performance-tests.index', 'view', $user);
    }

    /**
     * Cek apakah user boleh membuka langsung menu Checksheet Plating.
     * Menyesuaikan syarat Plant Karawang (restrictToKarawang) + AppMenu::checkPermission.
     */
    public function canAccessPlatingMenu($user): bool
    {
        if (!$user) {
            return false;
        }

        $role = strtolower(trim((string) ($user->role ?? '')));
        if ($role !== 'admin') {
            $plantCode = strtolower(trim((string) ($user->plant?->code ?? '')));
            if ($plantCode !== 'karawang') {
                return false;
            }
        }

        if ($this->isSpvOrAbove($user)) {
            return true;
        }

        return (bool) AppMenu::checkPermission('plating.index', 'view', $user);
    }

    /**
     * Cek apakah user boleh membuka langsung menu Cross Cut Plating.
     */
    public function canAccessCrossCutMenu($user): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->isSpvOrAbove($user)) {
            return true;
        }

        $role = strtolower(trim((string) ($user->role ?? '')));
        $plantCode = strtolower(trim((string) ($user->plant?->code ?? '')));
        if ($plantCode === 'karawang' && in_array($role, ['inspector', 'kashift', 'karu_qc', 'kashift_plating'], true)) {
            return true;
        }

        return (bool) AppMenu::checkPermission('cross_cut.index', 'view', $user);
    }

    /**
     * Cek apakah user minimal berhak membuka modal Traceability (read-only maupun penuh).
     */
    public function canViewTraceabilityModal($user): bool
    {
        if (!$user) {
            return false;
        }

        if (
            $this->canAccessPlatingMenu($user)
            || $this->canAccessCrossCutMenu($user)
            || $this->canAccessDurabilityMenu($user, false)
            || $this->canAccessDurabilityMenu($user, true)
        ) {
            return true;
        }

        // Fallback bagi role Karawang yang diizinkan membuka halaman plating.index via RoleMiddleware
        $role = strtolower(trim((string) ($user->role ?? '')));
        $plantCode = strtolower(trim((string) ($user->plant?->code ?? '')));
        $platingPageRoles = ['inspector', 'kashift', 'karu_qc', 'kashift_plating'];

        return $plantCode === 'karawang' && in_array($role, $platingPageRoles, true);
    }

    /**
     * Membuat kunci normalisasi 5-tuple untuk pencocokan akurat.
     */
    public function makeKey($date, $shift, $lotNo, $partName, $partNumber): ?string
    {
        $normDate = $this->normalizeDate($date);
        $normShift = $this->normalizeShift($shift);
        $normLot = mb_strtoupper($this->normalizeText($lotNo));
        $normPartName = mb_strtoupper($this->normalizeText($partName));
        $normPartNumber = mb_strtoupper($this->normalizeText($partNumber));

        if ($normDate === '' || $normShift === '' || $normLot === '' || $normPartName === '' || $normPartNumber === '') {
            return null;
        }

        return "{$normDate}|{$normShift}|{$normLot}|{$normPartName}|{$normPartNumber}";
    }

    /**
     * Membuat kunci normalisasi 3-tuple dasar (tanggal, shift, no_lot) untuk pengelompokan batch.
     */
    private function makeLotBaseKey($date, $shift, $lotNo): ?string
    {
        $normDate = $this->normalizeDate($date);
        $normShift = $this->normalizeShift($shift);
        $normLot = mb_strtoupper($this->normalizeText($lotNo));

        if ($normDate === '' || $normShift === '' || $normLot === '') {
            return null;
        }

        return "{$normDate}|{$normShift}|{$normLot}";
    }

    /**
     * Cek kecocokan nama part lintas kategori master berbasis kata/prefix (misal "CAP" vs "CAP BEJ"),
     * tanpa salah mencocokkan substring di tengah kata (misal "CAP" tidak cocok ke "ESCAPEMENT").
     */
    private function isPartNameCompatible(?string $nameA, ?string $nameB): bool
    {
        $a = preg_replace('/\s+/', ' ', mb_strtoupper($this->normalizeText($nameA)));
        $b = preg_replace('/\s+/', ' ', mb_strtoupper($this->normalizeText($nameB)));

        if ($a === '' || $b === '') {
            return false;
        }

        return $a === $b
            || str_starts_with($a, $b . ' ')
            || str_starts_with($b, $a . ' ');
    }

    /**
     * Normalisasi part_number menjadi huruf/angka kapital saja (menghapus tanda '-' dan spasi).
     */
    private function normalizePartNumber(?string $partNumber): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper(trim((string) ($partNumber ?? ''))));
    }

    /**
     * Cek kecocokan part_number lintas master (items vs standard_performance_tests).
     * Contoh: "BEJF8349100080" cocok dengan "BEJ-F8349-10".
     */
    private function isPartNumberMatch(?string $pnA, ?string $pnB): bool
    {
        $a = $this->normalizePartNumber($pnA);
        $b = $this->normalizePartNumber($pnB);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        // Prefix match hanya jika panjang minimal 6 karakter agar tidak false-positive
        $minLen = min(strlen($a), strlen($b));
        if ($minLen >= 6) {
            return str_starts_with($a, $b) || str_starts_with($b, $a);
        }

        return false;
    }

    /**
     * Batch lookup jumlah Checksheet Plating yang terhubung untuk koleksi laporan Durability.
     * Menjalankan maksimal 1 query ringan berbasis composite index untuk baris halaman aktif.
     * Menggunakan withoutGlobalScope('plant') + plant_id Karawang eksplisit agar konsisten lintas plant user.
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchPlatingLinksForDurability(iterable $reports): array
    {
        $targetsByBase = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($reports as $report) {
            $std = $report->standard ?? null;
            if (!$std) {
                continue;
            }

            $fullKey = $this->makeKey(
                $report->production_date,
                $report->shift,
                $report->lot_no,
                $std->part_name,
                $std->part_number
            );
            $baseKey = $this->makeLotBaseKey(
                $report->production_date,
                $report->shift,
                $report->lot_no
            );

            if ($fullKey !== null && $baseKey !== null) {
                $targetsByBase[$baseKey][$fullKey] = [
                    'part_name' => $std->part_name,
                    'part_number' => $std->part_number,
                ];
                $dates[$this->normalizeDate($report->production_date)] = true;
                $shifts[$this->normalizeShift($report->shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($report->lot_no))] = true;
            }
        }

        if (empty($targetsByBase)) {
            return [];
        }

        $karawangPlantId = Plant::resolveId('karawang');

        $rows = PlatingChecksheet::withoutGlobalScope('plant')
            ->join('items', 'items.id', '=', 'plating_checksheets.item_id')
            ->when($karawangPlantId, fn ($q) => $q->where('plating_checksheets.plant_id', $karawangPlantId))
            ->whereIn('plating_checksheets.plating_date', array_keys($dates))
            ->whereIn('plating_checksheets.plating_shift', array_keys($shifts))
            ->whereIn('plating_checksheets.no_lot', array_keys($lots))
            ->select([
                'plating_checksheets.plating_date',
                'plating_checksheets.plating_shift',
                'plating_checksheets.no_lot',
                'items.name as part_name',
                'items.part_number',
            ])
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $baseKey = $this->makeLotBaseKey(
                $row->plating_date,
                $row->plating_shift,
                $row->no_lot
            );

            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }

            foreach ($targetsByBase[$baseKey] as $fullKey => $target) {
                if (
                    $this->isPartNameCompatible($target['part_name'], $row->part_name)
                    && $this->isPartNumberMatch($target['part_number'], $row->part_number)
                ) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        // Sertakan kecocokan ke Cross Cut Plating (koneksi 3 arah)
        $this->accumulateCrossCutMatches($targetsByBase, $dates, $shifts, $lots, $karawangPlantId, $counts);

        return $counts;
    }

    /**
     * Batch lookup jumlah Laporan Durability yang terhubung untuk koleksi Checksheet Plating.
     * Hanya menghitung record Durability yang benar-benar memiliki hasil uji (bukan placeholder kosong).
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchDurabilityLinksForPlating(iterable $checksheets): array
    {
        $targetsByBase = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($checksheets as $checksheet) {
            $item = $checksheet->item ?? null;
            if (!$item) {
                continue;
            }

            $fullKey = $this->makeKey(
                $checksheet->plating_date,
                $checksheet->plating_shift,
                $checksheet->no_lot,
                $item->name,
                $item->part_number
            );
            $baseKey = $this->makeLotBaseKey(
                $checksheet->plating_date,
                $checksheet->plating_shift,
                $checksheet->no_lot
            );

            if ($fullKey !== null && $baseKey !== null) {
                $targetsByBase[$baseKey][$fullKey] = [
                    'part_name' => $item->name,
                    'part_number' => $item->part_number,
                ];
                $dates[$this->normalizeDate($checksheet->plating_date)] = true;
                $shifts[$this->normalizeShift($checksheet->plating_shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($checksheet->no_lot))] = true;
            }
        }

        if (empty($targetsByBase)) {
            return [];
        }

        $query = DurabilityThicknessReport::query()
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'durability_thickness_reports.standard_performance_test_id')
            ->whereIn('durability_thickness_reports.production_date', array_keys($dates))
            ->whereIn('durability_thickness_reports.shift', array_keys($shifts))
            ->whereIn('durability_thickness_reports.lot_no', array_keys($lots))
            ->where('durability_thickness_reports.is_trial', false);

        $this->applyHasAnyMeasurementConstraint($query, 'durability_thickness_reports.');

        $rows = $query->select([
            'durability_thickness_reports.production_date',
            'durability_thickness_reports.shift',
            'durability_thickness_reports.lot_no',
            'spt.part_name',
            'spt.part_number',
        ])->get();

        $counts = [];
        foreach ($rows as $row) {
            $baseKey = $this->makeLotBaseKey(
                $row->production_date,
                $row->shift,
                $row->lot_no
            );

            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }

            foreach ($targetsByBase[$baseKey] as $fullKey => $target) {
                if (
                    $this->isPartNameCompatible($target['part_name'], $row->part_name)
                    && $this->isPartNumberMatch($target['part_number'], $row->part_number)
                ) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        // Sertakan kecocokan ke Cross Cut Plating (koneksi 3 arah)
        $karawangPlantId = Plant::resolveId('karawang');
        $this->accumulateCrossCutMatches($targetsByBase, $dates, $shifts, $lots, $karawangPlantId, $counts);

        return $counts;
    }

    /**
     * Mengambil detail lengkap untuk modal traceability (dipanggil on-demand via AJAX).
     *
     * @param string $scope 'aktual' | 'trial'
     */
    public function getLotDetail(
        string $date,
        string $shift,
        string $lotNo,
        string $partName,
        string $partNumber,
        string $scope = 'aktual',
        $user = null
    ): array {
        $normDate = $this->normalizeDate($date);
        $normShift = $this->normalizeShift($shift);
        $normLot = $this->normalizeText($lotNo);
        $normPartName = mb_strtoupper($this->normalizeText($partName));
        $normPartNumber = mb_strtoupper($this->normalizeText($partNumber));

        if ($normDate === '' || $normShift === '' || $normLot === '' || $normPartName === '' || $normPartNumber === '') {
            return [
                'meta' => compact('date', 'shift', 'lotNo', 'partName', 'partNumber', 'scope'),
                'plating_checksheets' => [],
                'durability_reports' => [],
            ];
        }

        $karawangPlantId = Plant::resolveId('karawang');

        // SARGable query pada composite index idx_plating_lot_trace (plating_date, plating_shift, no_lot)
        // Diurutkan id ASC agar lot bertahap tampil urut Tahap 1 -> Tahap 2 -> dst.
        $rawPlating = PlatingChecksheet::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($karawangPlantId, fn ($q) => $q->where('plating_checksheets.plant_id', $karawangPlantId))
            ->where('plating_checksheets.plating_date', $normDate)
            ->where('plating_checksheets.plating_shift', $normShift)
            ->where('plating_checksheets.no_lot', $normLot)
            ->orderBy('plating_checksheets.id', 'asc')
            ->get()
            ->filter(fn (PlatingChecksheet $row) =>
                $this->isPartNameCompatible($partName, $row->item?->name)
                && $this->isPartNumberMatch($partNumber, $row->item?->part_number)
            )
            ->values();

        $canOpenPlating = $this->canAccessPlatingMenu($user);
        $canOpenCrossCut = $this->canAccessCrossCutMenu($user);
        $canOpenDurabilityAktual = $this->canAccessDurabilityMenu($user, false);
        $canOpenDurabilityTrial = $this->canAccessDurabilityMenu($user, true);

        $totalPlatingStages = $rawPlating->count();
        $platingChecksheets = $rawPlating
            ->map(fn (PlatingChecksheet $row, int $idx) => $this->formatPlatingRow($row, $canOpenPlating, $idx + 1, $totalPlatingStages))
            ->values();

        // SARGable query pada composite index idx_cross_cut_lot_trace (no_lot, production_shift, production_datetime)
        $rawCrossCut = CrossCutChecksheet::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($karawangPlantId, fn ($q) => $q->where('cross_cut_checksheets.plant_id', $karawangPlantId))
            ->where('cross_cut_checksheets.no_lot', $normLot)
            ->where('cross_cut_checksheets.production_shift', $normShift)
            ->whereBetween('cross_cut_checksheets.production_datetime', ["{$normDate} 00:00:00", "{$normDate} 23:59:59"])
            ->orderBy('cross_cut_checksheets.qc_datetime', 'desc')
            ->orderBy('cross_cut_checksheets.id', 'desc')
            ->get()
            ->filter(fn (CrossCutChecksheet $row) =>
                $this->isPartNameCompatible($partName, $row->item?->name)
                && $this->isPartNumberMatch($partNumber, $row->item?->part_number)
            )
            ->values();

        $crossCutChecksheets = $rawCrossCut
            ->map(fn (CrossCutChecksheet $row) => $this->formatCrossCutRow($row, $canOpenCrossCut))
            ->values();

        // SARGable query pada composite index idx_durability_lot_trace (production_date, shift, lot_no)
        $durabilityQuery = DurabilityThicknessReport::with('standard')
            ->where('production_date', $normDate)
            ->where('shift', $normShift)
            ->where('lot_no', $normLot)
            ->where('is_trial', $scope === 'trial');

        $this->applyHasAnyMeasurementConstraint($durabilityQuery);

        $durabilityReports = $durabilityQuery
            ->orderBy('id', 'desc')
            ->get()
            ->filter(fn (DurabilityThicknessReport $row) =>
                $this->isPartNameCompatible($partName, $row->standard?->part_name)
                && $this->isPartNumberMatch($partNumber, $row->standard?->part_number)
            )
            ->map(function (DurabilityThicknessReport $row) use ($canOpenDurabilityAktual, $canOpenDurabilityTrial) {
                $canOpenThisRow = $row->is_trial ? $canOpenDurabilityTrial : $canOpenDurabilityAktual;
                return $this->formatDurabilityRow($row, $canOpenThisRow);
            })
            ->filter(fn (array $formatted) => !empty($formatted['tests']))
            ->values();

        $upstreamBalances = [];
        $platingIds = $rawPlating->pluck('id')->all();
        if (!empty($platingIds)) {
            $upstreamBalances = PlatingBalanceUsage::whereIn('target_checksheet_id', $platingIds)
                ->orderBy('id', 'asc')
                ->get()
                ->map(fn (PlatingBalanceUsage $u) => [
                    'source_no_lot' => (string) $u->source_no_lot,
                    'source_plating_date' => $u->source_plating_date ? $u->source_plating_date->format('d/m/Y') : '-',
                    'source_plating_date_iso' => $u->source_plating_date ? $u->source_plating_date->format('Y-m-d') : '',
                    'source_plating_shift' => (string) $u->source_plating_shift,
                    'qty_used' => (int) $u->qty_used,
                    'detail_url' => ($canOpenPlating && $u->source_checksheet_id)
                        ? route('plating.index', ['plant' => 'karawang', 'id' => $u->source_checksheet_id])
                        : null,
                ])
                ->values()
                ->all();
        }

        $downstreamBalances = PlatingPartBalance::withoutGlobalScope('plant')
            ->with([
                'item' => fn ($q) => $q->withoutGlobalScope('plant'),
                'usages.targetChecksheet:id,date,plating_date,plating_shift,no_lot,operator_initials,judgment',
            ])
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->where('plating_date', $normDate)
            ->where('plating_shift', $normShift)
            ->where('no_lot', $normLot)
            ->get()
            ->filter(fn (PlatingPartBalance $b) =>
                $this->isPartNameCompatible($partName, $b->item?->name)
                && $this->isPartNumberMatch($partNumber, $b->item?->part_number)
            )
            ->map(function (PlatingPartBalance $b) use ($canOpenPlating) {
                return [
                    'qty_awal_sisa' => (int) $b->qty_awal_sisa,
                    'qty_sisa' => (int) $b->qty_sisa,
                    'status' => (string) $b->status,
                    'usages' => $b->usages->map(function (PlatingBalanceUsage $u) use ($canOpenPlating) {
                        $tc = $u->targetChecksheet;
                        return [
                            'target_no_lot' => (string) ($tc?->no_lot ?? '-'),
                            'target_plating_date' => $tc?->plating_date ? $tc->plating_date->format('d/m/Y') : '-',
                            'target_plating_date_iso' => $tc?->plating_date ? $tc->plating_date->format('Y-m-d') : '',
                            'target_plating_shift' => (string) ($tc?->plating_shift ?? '-'),
                            'check_date' => $tc?->date ? $tc->date->format('d/m/Y') : '-',
                            'operator_initials' => (string) ($tc?->operator_initials ?? '-'),
                            'qty_used' => (int) $u->qty_used,
                            'judgment' => (string) ($tc?->judgment ?? '-'),
                            'detail_url' => ($canOpenPlating && $tc)
                                ? route('plating.index', ['plant' => 'karawang', 'id' => $tc->id])
                                : null,
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'meta' => [
                'date' => $normDate,
                'shift' => $normShift,
                'lot_no' => $normLot,
                'part_name' => $this->normalizeText($partName),
                'part_number' => $this->normalizeText($partNumber),
                'scope' => $scope,
            ],
            'plating_checksheets' => $platingChecksheets,
            'cross_cut_checksheets' => $crossCutChecksheets,
            'durability_reports' => $durabilityReports,
            'upstream_balances' => $upstreamBalances,
            'downstream_usages' => $downstreamBalances,
        ];
    }

    /**
     * Batch lookup jumlah Checksheet Plating / Durability yang terhubung untuk koleksi Cross Cut Plating.
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchTraceLinksForCrossCut(iterable $checksheets): array
    {
        $targetsByBase = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($checksheets as $cs) {
            $item = $cs->item ?? null;
            if (!$item || empty($cs->production_datetime) || empty($cs->production_shift) || empty($cs->no_lot)) {
                continue;
            }

            $fullKey = $this->makeKey($cs->production_datetime, $cs->production_shift, $cs->no_lot, $item->name, $item->part_number);
            $baseKey = $this->makeLotBaseKey($cs->production_datetime, $cs->production_shift, $cs->no_lot);

            if ($fullKey !== null && $baseKey !== null) {
                $targetsByBase[$baseKey][$fullKey] = [
                    'part_name' => $item->name,
                    'part_number' => $item->part_number,
                ];
                $dates[$this->normalizeDate($cs->production_datetime)] = true;
                $shifts[$this->normalizeShift($cs->production_shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($cs->no_lot))] = true;
            }
        }

        if (empty($targetsByBase)) {
            return [];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $counts = [];

        // 1. Cek kecocokan ke Plating Checksheet
        $platingRows = PlatingChecksheet::withoutGlobalScope('plant')
            ->join('items', 'items.id', '=', 'plating_checksheets.item_id')
            ->when($karawangPlantId, fn ($q) => $q->where('plating_checksheets.plant_id', $karawangPlantId))
            ->whereIn('plating_checksheets.plating_date', array_keys($dates))
            ->whereIn('plating_checksheets.plating_shift', array_keys($shifts))
            ->whereIn('plating_checksheets.no_lot', array_keys($lots))
            ->select([
                'plating_checksheets.plating_date as prod_date',
                'plating_checksheets.plating_shift as prod_shift',
                'plating_checksheets.no_lot',
                'items.name as part_name',
                'items.part_number',
            ])
            ->get();

        foreach ($platingRows as $row) {
            $baseKey = $this->makeLotBaseKey($row->prod_date, $row->prod_shift, $row->no_lot);
            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }
            foreach ($targetsByBase[$baseKey] as $fullKey => $target) {
                if (
                    $this->isPartNameCompatible($target['part_name'], $row->part_name)
                    && $this->isPartNumberMatch($target['part_number'], $row->part_number)
                ) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        // 2. Cek kecocokan ke Durability Plating (Aktual)
        $durQuery = DurabilityThicknessReport::query()
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'durability_thickness_reports.standard_performance_test_id')
            ->whereIn('durability_thickness_reports.production_date', array_keys($dates))
            ->whereIn('durability_thickness_reports.shift', array_keys($shifts))
            ->whereIn('durability_thickness_reports.lot_no', array_keys($lots))
            ->where('durability_thickness_reports.is_trial', false);
        $this->applyHasAnyMeasurementConstraint($durQuery, 'durability_thickness_reports.');

        $durRows = $durQuery->select([
            'durability_thickness_reports.production_date as prod_date',
            'durability_thickness_reports.shift as prod_shift',
            'durability_thickness_reports.lot_no as no_lot',
            'spt.part_name',
            'spt.part_number',
        ])->get();

        foreach ($durRows as $row) {
            $baseKey = $this->makeLotBaseKey($row->prod_date, $row->prod_shift, $row->no_lot);
            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }
            foreach ($targetsByBase[$baseKey] as $fullKey => $target) {
                if (
                    $this->isPartNameCompatible($target['part_name'], $row->part_name)
                    && $this->isPartNumberMatch($target['part_number'], $row->part_number)
                ) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    /**
     * Akumulasi jumlah baris Cross Cut Plating yang cocok ke dalam map $counts menggunakan idx_cross_cut_lot_trace.
     */
    private function accumulateCrossCutMatches(
        array $targetsByBase,
        array $dates,
        array $shifts,
        array $lots,
        ?string $karawangPlantId,
        array &$counts
    ): void {
        $dateKeys = array_keys($dates);
        if (empty($dateKeys)) {
            return;
        }

        $minDate = min($dateKeys) . ' 00:00:00';
        $maxDate = max($dateKeys) . ' 23:59:59';

        $ccRows = CrossCutChecksheet::withoutGlobalScope('plant')
            ->join('items', 'items.id', '=', 'cross_cut_checksheets.item_id')
            ->when($karawangPlantId, fn ($q) => $q->where('cross_cut_checksheets.plant_id', $karawangPlantId))
            ->whereIn('cross_cut_checksheets.no_lot', array_keys($lots))
            ->whereIn('cross_cut_checksheets.production_shift', array_keys($shifts))
            ->whereBetween('cross_cut_checksheets.production_datetime', [$minDate, $maxDate])
            ->select([
                'cross_cut_checksheets.production_datetime',
                'cross_cut_checksheets.production_shift',
                'cross_cut_checksheets.no_lot',
                'items.name as part_name',
                'items.part_number',
            ])
            ->get();

        foreach ($ccRows as $row) {
            $rowDate = $this->normalizeDate($row->production_datetime);
            if (!isset($dates[$rowDate])) {
                continue;
            }

            $baseKey = $this->makeLotBaseKey($rowDate, $row->production_shift, $row->no_lot);
            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }

            foreach ($targetsByBase[$baseKey] as $fullKey => $target) {
                if (
                    $this->isPartNameCompatible($target['part_name'], $row->part_name)
                    && $this->isPartNumberMatch($target['part_number'], $row->part_number)
                ) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }
    }

    /**
     * Filter query DurabilityThicknessReport berdasarkan status koneksi traceability (Checksheet Plating ATAU Cross Cut).
     */
    /**
     * Filter query DurabilityThicknessReport berdasarkan status koneksi traceability (Checksheet Plating ATAU Cross Cut).
     * Menggunakan pre-resolve ID terindeks 1x per request (menggantikan correlated OR EXISTS) agar kloning query tetap < 1 ms.
     */
    public function applyDurabilityTraceStatusFilter(Builder $query, string $traceStatus): void
    {
        if (!in_array($traceStatus, ['connected', 'unconnected'], true)) {
            return;
        }

        $connectedIds = $this->resolveConnectedDurabilityIds();
        $this->applyIdStatusConstraint($query, 'durability_thickness_reports.id', $connectedIds, $traceStatus);
    }

    /**
     * Filter query PlatingChecksheet berdasarkan status koneksi traceability (Performance Test Aktual ATAU Cross Cut).
     */
    public function applyPlatingTraceStatusFilter(Builder $query, string $traceStatus): void
    {
        if (!in_array($traceStatus, ['connected', 'unconnected'], true)) {
            return;
        }

        $connectedIds = $this->resolveConnectedPlatingIds();
        $this->applyIdStatusConstraint($query, 'plating_checksheets.id', $connectedIds, $traceStatus);
    }

    /**
     * Filter query CrossCutChecksheet berdasarkan status koneksi traceability (Checksheet Plating ATAU Performance Test Aktual).
     */
    public function applyCrossCutTraceStatusFilter(Builder $query, string $traceStatus): void
    {
        if (!in_array($traceStatus, ['connected', 'unconnected'], true)) {
            return;
        }

        $connectedIds = $this->resolveConnectedCrossCutIds();
        $this->applyIdStatusConstraint($query, 'cross_cut_checksheets.id', $connectedIds, $traceStatus);
    }

    /**
     * Terapkan klausa WHERE id IN / NOT IN berbasis integer aman tanpa batas placeholder PDO.
     */
    private function applyIdStatusConstraint(Builder $query, string $column, array $connectedIds, string $traceStatus): void
    {
        if ($traceStatus === 'connected') {
            if (empty($connectedIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIntegerInRaw($column, $connectedIds);
            }
        } elseif (!empty($connectedIds)) {
            $query->whereIntegerNotInRaw($column, $connectedIds);
        }
    }

    /**
     * Kumpulkan ID unik dari kumpulan kandidat INNER JOIN setelah divalidasi kesesuaian nama & nomor part.
     */
    private function collectMatchedTargetIds(iterable $candidates, array &$idSet): void
    {
        foreach ($candidates as $row) {
            if (
                $this->isPartNameCompatible($row->name_a ?? null, $row->name_b ?? null)
                && $this->isPartNumberMatch($row->pn_a ?? null, $row->pn_b ?? null)
            ) {
                $idSet[(int) $row->target_id] = true;
            }
        }
    }

    private function resolveConnectedDurabilityIds(): array
    {
        if (isset($this->connectedIdsCache['durability'])) {
            return $this->connectedIdsCache['durability'];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $idSet = [];

        $pcCandidates = DB::table('plating_checksheets as pc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', 'pc.plating_date')
                  ->on('dtr.shift', '=', 'pc.plating_shift')
                  ->on('dtr.lot_no', '=', 'pc.no_lot');
            })
            ->join('items as i', 'i.id', '=', 'pc.item_id')
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'dtr.standard_performance_test_id')
            ->when($karawangPlantId, fn ($q) => $q->where('pc.plant_id', $karawangPlantId))
            ->whereNotNull('pc.no_lot')
            ->where('pc.no_lot', '!=', '')
            ->select([
                'dtr.id as target_id',
                'i.name as name_a',
                'i.part_number as pn_a',
                'spt.part_name as name_b',
                'spt.part_number as pn_b',
            ])
            ->get();
        $this->collectMatchedTargetIds($pcCandidates, $idSet);

        $ccCandidates = DB::table('cross_cut_checksheets as cc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('dtr.shift', '=', 'cc.production_shift')
                  ->on('dtr.lot_no', '=', 'cc.no_lot');
            })
            ->join('items as i', 'i.id', '=', 'cc.item_id')
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'dtr.standard_performance_test_id')
            ->when($karawangPlantId, fn ($q) => $q->where('cc.plant_id', $karawangPlantId))
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->select([
                'dtr.id as target_id',
                'i.name as name_a',
                'i.part_number as pn_a',
                'spt.part_name as name_b',
                'spt.part_number as pn_b',
            ])
            ->get();
        $this->collectMatchedTargetIds($ccCandidates, $idSet);

        return $this->connectedIdsCache['durability'] = array_keys($idSet);
    }

    private function resolveConnectedPlatingIds(): array
    {
        if (isset($this->connectedIdsCache['plating'])) {
            return $this->connectedIdsCache['plating'];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $idSet = [];

        $dtrQuery = DB::table('plating_checksheets as pc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', 'pc.plating_date')
                  ->on('dtr.shift', '=', 'pc.plating_shift')
                  ->on('dtr.lot_no', '=', 'pc.no_lot');
            })
            ->join('items as i', 'i.id', '=', 'pc.item_id')
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'dtr.standard_performance_test_id')
            ->when($karawangPlantId, fn ($q) => $q->where('pc.plant_id', $karawangPlantId))
            ->whereNotNull('pc.no_lot')
            ->where('pc.no_lot', '!=', '')
            ->where('dtr.is_trial', false);
        $this->applyHasAnyMeasurementConstraint($dtrQuery, 'dtr.');

        $dtrCandidates = $dtrQuery->select([
            'pc.id as target_id',
            'i.name as name_a',
            'i.part_number as pn_a',
            'spt.part_name as name_b',
            'spt.part_number as pn_b',
        ])->get();
        $this->collectMatchedTargetIds($dtrCandidates, $idSet);

        $ccCandidates = DB::table('cross_cut_checksheets as cc')
            ->join('plating_checksheets as pc', function ($j) {
                $j->on('pc.plating_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('pc.plating_shift', '=', 'cc.production_shift')
                  ->on('pc.no_lot', '=', 'cc.no_lot');
            })
            ->join('items as i_cc', 'i_cc.id', '=', 'cc.item_id')
            ->join('items as i_pc', 'i_pc.id', '=', 'pc.item_id')
            ->when($karawangPlantId, function ($q) use ($karawangPlantId) {
                $q->where('cc.plant_id', $karawangPlantId)
                  ->where('pc.plant_id', $karawangPlantId);
            })
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->select([
                'pc.id as target_id',
                'i_pc.name as name_a',
                'i_pc.part_number as pn_a',
                'i_cc.name as name_b',
                'i_cc.part_number as pn_b',
            ])
            ->get();
        $this->collectMatchedTargetIds($ccCandidates, $idSet);

        return $this->connectedIdsCache['plating'] = array_keys($idSet);
    }

    private function resolveConnectedCrossCutIds(): array
    {
        if (isset($this->connectedIdsCache['cross_cut'])) {
            return $this->connectedIdsCache['cross_cut'];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $idSet = [];

        $pcCandidates = DB::table('cross_cut_checksheets as cc')
            ->join('plating_checksheets as pc', function ($j) {
                $j->on('pc.plating_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('pc.plating_shift', '=', 'cc.production_shift')
                  ->on('pc.no_lot', '=', 'cc.no_lot');
            })
            ->join('items as i_cc', 'i_cc.id', '=', 'cc.item_id')
            ->join('items as i_pc', 'i_pc.id', '=', 'pc.item_id')
            ->when($karawangPlantId, function ($q) use ($karawangPlantId) {
                $q->where('cc.plant_id', $karawangPlantId)
                  ->where('pc.plant_id', $karawangPlantId);
            })
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->select([
                'cc.id as target_id',
                'i_cc.name as name_a',
                'i_cc.part_number as pn_a',
                'i_pc.name as name_b',
                'i_pc.part_number as pn_b',
            ])
            ->get();
        $this->collectMatchedTargetIds($pcCandidates, $idSet);

        $dtrQuery = DB::table('cross_cut_checksheets as cc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('dtr.shift', '=', 'cc.production_shift')
                  ->on('dtr.lot_no', '=', 'cc.no_lot');
            })
            ->join('items as i', 'i.id', '=', 'cc.item_id')
            ->join('standard_performance_tests as spt', 'spt.id', '=', 'dtr.standard_performance_test_id')
            ->when($karawangPlantId, fn ($q) => $q->where('cc.plant_id', $karawangPlantId))
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->where('dtr.is_trial', false);
        $this->applyHasAnyMeasurementConstraint($dtrQuery, 'dtr.');

        $dtrCandidates = $dtrQuery->select([
            'cc.id as target_id',
            'i.name as name_a',
            'i.part_number as pn_a',
            'spt.part_name as name_b',
            'spt.part_number as pn_b',
        ])->get();
        $this->collectMatchedTargetIds($dtrCandidates, $idSet);

        return $this->connectedIdsCache['cross_cut'] = array_keys($idSet);
    }

    /**
     * Filter hanya baris DurabilityThicknessReport yang memiliki minimal 1 nilai aktual pengujian,
     * sehingga baris placeholder kosong (seperti Data 2 otomatis yang belum diuji) tidak ikut dihitung/ditampilkan.
     */
    private function applyHasAnyMeasurementConstraint($query, string $tablePrefix = ''): void
    {
        $cols = [
            'actual_cu',
            'actual_ni',
            'actual_cr',
            'standar_jam_corrodkote',
            'actual_corrodkote_waktu',
            'aktual_corrosion',
            'standar_jam_cass',
            'actual_cass_waktu',
            'aktual_rn',
            'standar_jam_salt_spray',
            'actual_salt_spray_waktu',
            'actual_porecount',
        ];

        $query->where(function ($q) use ($cols, $tablePrefix) {
            foreach ($cols as $col) {
                $qualified = $tablePrefix . $col;
                $q->orWhere(function ($sub) use ($qualified) {
                    $sub->whereNotNull($qualified)
                        ->where($qualified, '!=', '')
                        ->where($qualified, '!=', '-');
                });
            }
        });
    }

    private function formatPlatingRow(
        PlatingChecksheet $row,
        bool $canOpenMenu = true,
        int $stage = 1,
        int $totalStages = 1
    ): array {
        return [
            'id' => $row->id,
            'stage' => $stage,
            'total_stages' => $totalStages,
            'check_date' => $row->date ? Carbon::parse($row->date)->format('d/m/Y') : '-',
            'qc_shift' => $row->shift ?? '-',
            'operator_initials' => strtoupper(trim((string) ($row->operator_initials ?? ''))),
            'total_qty' => (int) ($row->total_qty ?? 0),
            'total_ok' => (int) ($row->total_ok ?? 0),
            'total_ng' => (int) ($row->total_ng ?? 0),
            'judgment' => $row->judgment ?? '-',
            'next_proses' => $row->next_proses ?? '-',
            'defects' => is_array($row->defects) ? $row->defects : [],
            'detail_url' => $canOpenMenu ? route('plating.index', ['id' => $row->id]) : null,
        ];
    }

    private function formatCrossCutRow(CrossCutChecksheet $row, bool $canOpenMenu = true): array
    {
        return [
            'id' => $row->id,
            'check_date' => $row->qc_datetime ? Carbon::parse($row->qc_datetime)->format('d/m/Y') : '-',
            'qc_shift' => $row->qc_shift ?? '-',
            'judgment' => $row->position_remark_judgment ?? '-',
            'catalyst' => $row->chemical_catalyst ?? '-',
            'copper' => $row->chemical_abu ?? '-',
            'detail_url' => $canOpenMenu ? route('cross_cut.index', ['plant' => 'karawang', 'id' => $row->id]) : null,
        ];
    }

    private function formatDurabilityRow(DurabilityThicknessReport $row, bool $canOpenMenu = true): array
    {
        $tests = [];
        $routePrefix = $row->is_trial
            ? 'standard-performance-tests-trial'
            : 'standard-performance-tests';

        if ($this->hasValue($row->actual_cu) || $this->hasValue($row->actual_ni) || $this->hasValue($row->actual_cr)) {
            $tests[] = [
                'type' => 'Thickness',
                'detail' => "Cr: {$row->actual_cr} | Ni: {$row->actual_ni} | Cu: {$row->actual_cu}",
                'check_date' => $row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-',
                'judgment' => $row->result_judgment ?? '-',
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report", ['report_id' => $row->id]) : null,
            ];
        }

        if (
            $this->hasValue($row->standar_jam_corrodkote)
            || $this->hasValue($row->actual_corrodkote_waktu)
            || $this->hasValue($row->aktual_corrosion)
        ) {
            $corrosion = $this->hasValue($row->aktual_corrosion) ? "{$row->aktual_corrosion}%" : '-';
            $waktu = $this->hasValue($row->actual_corrodkote_waktu) ? $row->actual_corrodkote_waktu : '-';
            $stdJam = $this->hasValue($row->standar_jam_corrodkote) ? $row->standar_jam_corrodkote : '-';
            $tests[] = [
                'type' => 'Corrodkote',
                'detail' => "Jam: {$waktu}/{$stdJam} | Corrosion: {$corrosion}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_corrodkote, $row->result_judgment),
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.corrodkote", ['report_id' => $row->id]) : null,
            ];
        }

        if (
            $this->hasValue($row->standar_jam_cass)
            || $this->hasValue($row->actual_cass_waktu)
            || $this->hasValue($row->aktual_rn)
        ) {
            $rn = $this->hasValue($row->aktual_rn) ? $row->aktual_rn : '-';
            $waktu = $this->hasValue($row->actual_cass_waktu) ? $row->actual_cass_waktu : '-';
            $stdJam = $this->hasValue($row->standar_jam_cass) ? $row->standar_jam_cass : '-';
            $tests[] = [
                'type' => 'Cass Test',
                'detail' => "Jam: {$waktu}/{$stdJam} | RN: {$rn}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_cass, $row->result_judgment),
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.cass", ['report_id' => $row->id]) : null,
            ];
        }

        if (
            $this->hasValue($row->standar_jam_salt_spray)
            || $this->hasValue($row->actual_salt_spray_waktu)
        ) {
            $waktu = $this->hasValue($row->actual_salt_spray_waktu) ? $row->actual_salt_spray_waktu : '-';
            $stdJam = $this->hasValue($row->standar_jam_salt_spray) ? $row->standar_jam_salt_spray : '-';
            $tests[] = [
                'type' => 'Salt Spray',
                'detail' => "Jam: {$waktu}/{$stdJam}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_salt_spray, $row->result_judgment),
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.salt_spray", ['report_id' => $row->id]) : null,
            ];
        }

        if ($this->hasValue($row->actual_porecount)) {
            $pDate = $row->tanggal_cek_porecount ?? $row->tanggal_cek;
            $tests[] = [
                'type' => 'Porecount',
                'detail' => "Actual Pores: {$row->actual_porecount}",
                'check_date' => $pDate ? Carbon::parse($pDate)->format('d/m/Y') : '-',
                'judgment' => $this->resolveJudgment($row->result_judgment_porecount, $row->result_judgment),
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.porecount", ['report_id' => $row->id]) : null,
            ];
        }

        return [
            'id' => $row->id,
            'is_trial' => (bool) $row->is_trial,
            'tests' => $tests,
        ];
    }

    private function resolveJudgment(?string $specific, ?string $fallback): string
    {
        if ($this->hasValue($specific)) {
            return $specific;
        }
        return $this->hasValue($fallback) ? $fallback : '-';
    }

    private function hasValue($value): bool
    {
        if ($value === null) {
            return false;
        }
        $trimmed = trim((string) $value);
        return $trimmed !== '' && $trimmed !== '-';
    }

    private function normalizeDate($date): string
    {
        if (empty($date)) {
            return '';
        }
        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable) {
            return '';
        }
    }

    private function normalizeShift($shift): string
    {
        $raw = trim((string) ($shift ?? ''));
        if ($raw === '') {
            return '';
        }
        // Normalisasi "Shift 2" / "shift 2" -> "2"
        $cleaned = preg_replace('/^shift\s*/i', '', $raw);
        return trim((string) $cleaned);
    }

    private function normalizeText($value): string
    {
        return trim((string) ($value ?? ''));
    }
}
