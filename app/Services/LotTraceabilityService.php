<?php

namespace App\Services;

use App\Helpers\AppMenu;
use App\Models\CrossCutChecksheet;
use App\Models\DurabilityThicknessReport;
use App\Models\GeneralSetting;
use App\Models\Plant;
use App\Models\PlatingBalanceUsage;
use App\Models\PlatingChecksheet;
use App\Models\PlatingPartBalance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Service terpusat untuk Traceability No Lot antara
 * Plating Checksheet, Cross Cut Plating, Durability Plating Report, dan Balance Part.
 *
 * Pencocokan menggunakan 3-tuple ketat:
 * (tanggal_produksi, shift_produksi, no_lot)
 */
class LotTraceabilityService
{
    private array $connectedIdsCache = [];
    private ?string $configuredPerformanceScope = null;

    /**
     * Ambil pengaturan global sumber data Performance Test untuk Lot Traceability:
     * 'aktual' | 'trial' | 'both'.
     */
    public function getConfiguredPerformanceScope(): string
    {
        if ($this->configuredPerformanceScope === null) {
            $this->configuredPerformanceScope = GeneralSetting::getTraceabilityPerformanceScope();
        }

        return $this->configuredPerformanceScope;
    }

    private function applyPerformanceScopeConstraint($query, string $scope, string $tablePrefix = ''): void
    {
        $col = $tablePrefix . 'is_trial';
        if ($scope === 'aktual') {
            $query->where($col, false);
        } elseif ($scope === 'trial') {
            $query->where($col, true);
        }
        // 'both' tidak memfilter kolom is_trial sehingga Aktual & Trial tampil bersama
    }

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
     * Membuat kunci normalisasi 3-tuple (tanggal, shift, no_lot) untuk pencocokan lot.
     * Parameter partName & partNumber bersifat opsional untuk kompatibilitas pemanggil lama.
     */
    public function makeKey($date, $shift, $lotNo, $partName = null, $partNumber = null): ?string
    {
        return $this->makeLotBaseKey($date, $shift, $lotNo);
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
     * Batch lookup jumlah Checksheet Plating yang terhubung untuk koleksi laporan Durability.
     * Menjalankan maksimal 1 query ringan berbasis composite index untuk baris halaman aktif.
     * Menggunakan withoutGlobalScope('plant') + plant_id Karawang eksplisit agar konsisten lintas plant user.
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchPlatingLinksForDurability(iterable $reports): array
    {
        $targetKeys = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($reports as $report) {
            $baseKey = $this->makeLotBaseKey(
                $report->production_date,
                $report->shift,
                $report->lot_no
            );

            if ($baseKey !== null) {
                $targetKeys[$baseKey] = true;
                $dates[$this->normalizeDate($report->production_date)] = true;
                $shifts[$this->normalizeShift($report->shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($report->lot_no))] = true;
            }
        }

        if (empty($targetKeys)) {
            return [];
        }

        $karawangPlantId = Plant::resolveId('karawang');

        $rows = PlatingChecksheet::withoutGlobalScope('plant')
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->whereIn('plating_date', array_keys($dates))
            ->whereIn('plating_shift', array_keys($shifts))
            ->whereIn('no_lot', array_keys($lots))
            ->select([
                'plating_date',
                'plating_shift',
                'no_lot',
            ])
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $baseKey = $this->makeLotBaseKey(
                $row->plating_date,
                $row->plating_shift,
                $row->no_lot
            );

            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
            }
        }

        // Sertakan kecocokan ke Cross Cut Plating (koneksi 3 arah)
        $this->accumulateCrossCutMatches($targetKeys, $dates, $shifts, $lots, $karawangPlantId, $counts);

        return $counts;
    }

    /**
     * Batch lookup jumlah Laporan Durability, Cross Cut, dan Verifikasi QR (Opsi A) untuk Checksheet Plating Manual.
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchDurabilityLinksForPlating(iterable $checksheets): array
    {
        [$targetKeys, $dates, $shifts, $lots] = $this->collectPlatingTupleKeys($checksheets);
        if (empty($targetKeys)) {
            return [];
        }

        $counts = [];
        $karawangPlantId = Plant::resolveId('karawang');

        $this->accumulateDurabilityMatches($targetKeys, $dates, $shifts, $lots, $counts);
        $this->accumulateCrossCutMatches($targetKeys, $dates, $shifts, $lots, $karawangPlantId, $counts);
        $this->accumulatePlatingRowsMatches($targetKeys, $dates, $shifts, $lots, $karawangPlantId, 1, $counts);

        return $counts;
    }

    /**
     * Batch lookup jumlah Checksheet Manual, Durability, dan Cross Cut untuk baris Verifikasi QR Code.
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchTraceLinksForQr(iterable $qrChecksheets): array
    {
        [$targetKeys, $dates, $shifts, $lots] = $this->collectPlatingTupleKeys($qrChecksheets);
        if (empty($targetKeys)) {
            return [];
        }

        $counts = [];
        $karawangPlantId = Plant::resolveId('karawang');

        $this->accumulatePlatingRowsMatches($targetKeys, $dates, $shifts, $lots, $karawangPlantId, 0, $counts);
        $this->accumulateDurabilityMatches($targetKeys, $dates, $shifts, $lots, $counts);
        $this->accumulateCrossCutMatches($targetKeys, $dates, $shifts, $lots, $karawangPlantId, $counts);

        return $counts;
    }

    /**
     * @return array{0: array<string, bool>, 1: array<string, bool>, 2: array<string, bool>, 3: array<string, bool>}
     */
    private function collectPlatingTupleKeys(iterable $checksheets): array
    {
        $targetKeys = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($checksheets as $checksheet) {
            $baseKey = $this->makeLotBaseKey(
                $checksheet->plating_date,
                $checksheet->plating_shift,
                $checksheet->no_lot
            );

            if ($baseKey !== null) {
                $targetKeys[$baseKey] = true;
                $dates[$this->normalizeDate($checksheet->plating_date)] = true;
                $shifts[$this->normalizeShift($checksheet->plating_shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($checksheet->no_lot))] = true;
            }
        }

        return [$targetKeys, $dates, $shifts, $lots];
    }

    private function accumulateDurabilityMatches(
        array $targetKeys,
        array $dates,
        array $shifts,
        array $lots,
        array &$counts
    ): void {
        $query = DurabilityThicknessReport::query()
            ->whereIn('production_date', array_keys($dates))
            ->whereIn('shift', array_keys($shifts))
            ->whereIn('lot_no', array_keys($lots));

        $this->applyPerformanceScopeConstraint($query, $this->getConfiguredPerformanceScope());
        $this->applyHasAnyMeasurementConstraint($query);

        $rows = $query->select(['production_date', 'shift', 'lot_no'])->get();
        foreach ($rows as $row) {
            $baseKey = $this->makeLotBaseKey($row->production_date, $row->shift, $row->lot_no);
            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
            }
        }
    }

    private function accumulatePlatingRowsMatches(
        array $targetKeys,
        array $dates,
        array $shifts,
        array $lots,
        ?string $karawangPlantId,
        int $isQrFlag,
        array &$counts
    ): void {
        $rows = PlatingChecksheet::withoutGlobalScope('plant')
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->where('is_qr_verification', $isQrFlag)
            ->whereIn('plating_date', array_keys($dates))
            ->whereIn('plating_shift', array_keys($shifts))
            ->whereIn('no_lot', array_keys($lots))
            ->select(['plating_date', 'plating_shift', 'no_lot'])
            ->get();

        foreach ($rows as $row) {
            $baseKey = $this->makeLotBaseKey($row->plating_date, $row->plating_shift, $row->no_lot);
            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
            }
        }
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

        if ($normDate === '' || $normShift === '' || $normLot === '') {
            return [
                'meta' => compact('date', 'shift', 'lotNo', 'partName', 'partNumber', 'scope'),
                'plating_checksheets' => [],
                'qr_verifications' => ['summary' => null, 'items' => []],
                'cross_cut_checksheets' => [],
                'durability_reports' => [],
                'upstream_balances' => [],
                'downstream_usages' => [],
            ];
        }

        $karawangPlantId = Plant::resolveId('karawang');

        // SARGable query pada composite index idx_plating_lot_trace (plating_date, plating_shift, no_lot)
        // Diurutkan id ASC agar lot bertahap tampil urut Tahap 1 -> Tahap 2 -> dst.
        $rawAllPlating = PlatingChecksheet::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($karawangPlantId, fn ($q) => $q->where('plating_checksheets.plant_id', $karawangPlantId))
            ->where('plating_checksheets.plating_date', $normDate)
            ->where('plating_checksheets.plating_shift', $normShift)
            ->where('plating_checksheets.no_lot', $normLot)
            ->orderBy('plating_checksheets.id', 'asc')
            ->get()
            ->values();

        [$rawPlating, $rawQrPlating] = $rawAllPlating->partition(fn (PlatingChecksheet $row) => !$row->is_qr_verification);
        $rawPlating = $rawPlating->values();
        $rawQrPlating = $rawQrPlating->values();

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
            ->values();

        $canOpenPlating = $this->canAccessPlatingMenu($user);
        $canOpenCrossCut = $this->canAccessCrossCutMenu($user);
        $canOpenDurabilityAktual = $this->canAccessDurabilityMenu($user, false);
        $canOpenDurabilityTrial = $this->canAccessDurabilityMenu($user, true);

        $operatorNameMap = $this->resolveOperatorNameMap(
            array_merge(
                $rawPlating->pluck('operator_initials')->all(),
                $rawQrPlating->pluck('operator_initials')->all(),
                $rawCrossCut->pluck('operator_initials')->all()
            ),
            $karawangPlantId
        );

        $totalPlatingStages = $rawPlating->count();
        $platingChecksheets = $rawPlating
            ->map(fn (PlatingChecksheet $row, int $idx) => $this->formatPlatingRow($row, $canOpenPlating, $idx + 1, $totalPlatingStages, $operatorNameMap))
            ->values();

        $qrVerifications = $this->formatQrVerificationSection(
            $rawPlating,
            $rawQrPlating,
            $canOpenPlating,
            $operatorNameMap,
            $normDate,
            $normShift,
            $normLot
        );

        $crossCutChecksheets = $rawCrossCut
            ->map(fn (CrossCutChecksheet $row) => $this->formatCrossCutRow($row, $canOpenCrossCut, $operatorNameMap))
            ->values();

        $effectiveScope = in_array($scope, ['aktual', 'trial', 'both'], true)
            ? $scope
            : $this->getConfiguredPerformanceScope();

        // SARGable query pada composite index idx_durability_lot_trace (production_date, shift, lot_no)
        $durabilityQuery = DurabilityThicknessReport::with('standard')
            ->where('production_date', $normDate)
            ->where('shift', $normShift)
            ->where('lot_no', $normLot);

        $this->applyPerformanceScopeConstraint($durabilityQuery, $effectiveScope);
        $this->applyHasAnyMeasurementConstraint($durabilityQuery);

        $durabilityReports = $durabilityQuery
            ->orderBy('is_trial', 'asc')
            ->orderBy('id', 'desc')
            ->get()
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
                'usages.targetChecksheet:id,date,plating_date,plating_shift,no_lot,operator_initials,judgment',
            ])
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->where('plating_date', $normDate)
            ->where('plating_shift', $normShift)
            ->where('no_lot', $normLot)
            ->get()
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
            'qr_verifications' => $qrVerifications,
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
        $targetKeys = [];
        $dates = [];
        $shifts = [];
        $lots = [];

        foreach ($checksheets as $cs) {
            if (empty($cs->production_datetime) || empty($cs->production_shift) || empty($cs->no_lot)) {
                continue;
            }

            $baseKey = $this->makeLotBaseKey($cs->production_datetime, $cs->production_shift, $cs->no_lot);

            if ($baseKey !== null) {
                $targetKeys[$baseKey] = true;
                $dates[$this->normalizeDate($cs->production_datetime)] = true;
                $shifts[$this->normalizeShift($cs->production_shift)] = true;
                $lots[mb_strtoupper($this->normalizeText($cs->no_lot))] = true;
            }
        }

        if (empty($targetKeys)) {
            return [];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $counts = [];

        // 1. Cek kecocokan ke Plating Checksheet
        $platingRows = PlatingChecksheet::withoutGlobalScope('plant')
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->whereIn('plating_date', array_keys($dates))
            ->whereIn('plating_shift', array_keys($shifts))
            ->whereIn('no_lot', array_keys($lots))
            ->select([
                'plating_date as prod_date',
                'plating_shift as prod_shift',
                'no_lot',
            ])
            ->get();

        foreach ($platingRows as $row) {
            $baseKey = $this->makeLotBaseKey($row->prod_date, $row->prod_shift, $row->no_lot);
            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
            }
        }

        // 2. Cek kecocokan ke Durability Plating sesuai pengaturan
        $durQuery = DurabilityThicknessReport::query()
            ->whereIn('production_date', array_keys($dates))
            ->whereIn('shift', array_keys($shifts))
            ->whereIn('lot_no', array_keys($lots));
        $this->applyPerformanceScopeConstraint($durQuery, $this->getConfiguredPerformanceScope());
        $this->applyHasAnyMeasurementConstraint($durQuery);

        $durRows = $durQuery->select([
            'production_date as prod_date',
            'shift as prod_shift',
            'lot_no as no_lot',
        ])->get();

        foreach ($durRows as $row) {
            $baseKey = $this->makeLotBaseKey($row->prod_date, $row->prod_shift, $row->no_lot);
            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * Akumulasi jumlah baris Cross Cut Plating yang cocok ke dalam map $counts menggunakan idx_cross_cut_lot_trace.
     */
    private function accumulateCrossCutMatches(
        array $targetKeys,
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
            ->when($karawangPlantId, fn ($q) => $q->where('plant_id', $karawangPlantId))
            ->whereIn('no_lot', array_keys($lots))
            ->whereIn('production_shift', array_keys($shifts))
            ->whereBetween('production_datetime', [$minDate, $maxDate])
            ->select([
                'production_datetime',
                'production_shift',
                'no_lot',
            ])
            ->get();

        foreach ($ccRows as $row) {
            $rowDate = $this->normalizeDate($row->production_datetime);
            if (!isset($dates[$rowDate])) {
                continue;
            }

            $baseKey = $this->makeLotBaseKey($rowDate, $row->production_shift, $row->no_lot);
            if ($baseKey !== null && isset($targetKeys[$baseKey])) {
                $counts[$baseKey] = ($counts[$baseKey] ?? 0) + 1;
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

    private function resolveConnectedDurabilityIds(): array
    {
        if (isset($this->connectedIdsCache['durability'])) {
            return $this->connectedIdsCache['durability'];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $idSet = [];

        $pcIds = DB::table('plating_checksheets as pc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', 'pc.plating_date')
                  ->on('dtr.shift', '=', 'pc.plating_shift')
                  ->on('dtr.lot_no', '=', 'pc.no_lot');
            })
            ->when($karawangPlantId, fn ($q) => $q->where('pc.plant_id', $karawangPlantId))
            ->whereNotNull('pc.no_lot')
            ->where('pc.no_lot', '!=', '')
            ->distinct()
            ->pluck('dtr.id');
        foreach ($pcIds as $id) {
            $idSet[(int) $id] = true;
        }

        $ccIds = DB::table('cross_cut_checksheets as cc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('dtr.shift', '=', 'cc.production_shift')
                  ->on('dtr.lot_no', '=', 'cc.no_lot');
            })
            ->when($karawangPlantId, fn ($q) => $q->where('cc.plant_id', $karawangPlantId))
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->distinct()
            ->pluck('dtr.id');
        foreach ($ccIds as $id) {
            $idSet[(int) $id] = true;
        }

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
            ->when($karawangPlantId, fn ($q) => $q->where('pc.plant_id', $karawangPlantId))
            ->where('pc.is_qr_verification', 0)
            ->whereNotNull('pc.no_lot')
            ->where('pc.no_lot', '!=', '');
        $this->applyPerformanceScopeConstraint($dtrQuery, $this->getConfiguredPerformanceScope(), 'dtr.');
        $this->applyHasAnyMeasurementConstraint($dtrQuery, 'dtr.');

        foreach ($dtrQuery->distinct()->pluck('pc.id') as $id) {
            $idSet[(int) $id] = true;
        }

        $ccIds = DB::table('cross_cut_checksheets as cc')
            ->join('plating_checksheets as pc', function ($j) {
                $j->on('pc.plating_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('pc.plating_shift', '=', 'cc.production_shift')
                  ->on('pc.no_lot', '=', 'cc.no_lot');
            })
            ->when($karawangPlantId, function ($q) use ($karawangPlantId) {
                $q->where('cc.plant_id', $karawangPlantId)
                  ->where('pc.plant_id', $karawangPlantId);
            })
            ->where('pc.is_qr_verification', 0)
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->distinct()
            ->pluck('pc.id');
        foreach ($ccIds as $id) {
            $idSet[(int) $id] = true;
        }

        $qrLinkedIds = DB::table('plating_checksheets as pc')
            ->join('plating_checksheets as qr', function ($j) {
                $j->on('qr.plating_date', '=', 'pc.plating_date')
                  ->on('qr.plating_shift', '=', 'pc.plating_shift')
                  ->on('qr.no_lot', '=', 'pc.no_lot');
            })
            ->when($karawangPlantId, function ($q) use ($karawangPlantId) {
                $q->where('pc.plant_id', $karawangPlantId)
                  ->where('qr.plant_id', $karawangPlantId);
            })
            ->where('pc.is_qr_verification', 0)
            ->where('qr.is_qr_verification', 1)
            ->whereNotNull('pc.no_lot')
            ->where('pc.no_lot', '!=', '')
            ->distinct()
            ->pluck('pc.id');
        foreach ($qrLinkedIds as $id) {
            $idSet[(int) $id] = true;
        }

        return $this->connectedIdsCache['plating'] = array_keys($idSet);
    }

    private function resolveConnectedCrossCutIds(): array
    {
        if (isset($this->connectedIdsCache['cross_cut'])) {
            return $this->connectedIdsCache['cross_cut'];
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $idSet = [];

        $pcIds = DB::table('cross_cut_checksheets as cc')
            ->join('plating_checksheets as pc', function ($j) {
                $j->on('pc.plating_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('pc.plating_shift', '=', 'cc.production_shift')
                  ->on('pc.no_lot', '=', 'cc.no_lot');
            })
            ->when($karawangPlantId, function ($q) use ($karawangPlantId) {
                $q->where('cc.plant_id', $karawangPlantId)
                  ->where('pc.plant_id', $karawangPlantId);
            })
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '')
            ->distinct()
            ->pluck('cc.id');
        foreach ($pcIds as $id) {
            $idSet[(int) $id] = true;
        }

        $dtrQuery = DB::table('cross_cut_checksheets as cc')
            ->join('durability_thickness_reports as dtr', function ($j) {
                $j->on('dtr.production_date', '=', DB::raw('DATE(cc.production_datetime)'))
                  ->on('dtr.shift', '=', 'cc.production_shift')
                  ->on('dtr.lot_no', '=', 'cc.no_lot');
            })
            ->when($karawangPlantId, fn ($q) => $q->where('cc.plant_id', $karawangPlantId))
            ->whereNotNull('cc.no_lot')
            ->where('cc.no_lot', '!=', '');
        $this->applyPerformanceScopeConstraint($dtrQuery, $this->getConfiguredPerformanceScope(), 'dtr.');
        $this->applyHasAnyMeasurementConstraint($dtrQuery, 'dtr.');

        foreach ($dtrQuery->distinct()->pluck('cc.id') as $id) {
            $idSet[(int) $id] = true;
        }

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

    /**
     * Batch-resolve nama lengkap user dari daftar inisial operator dalam 1 query.
     *
     * @param array<int, string|null> $initialsList
     * @return array<string, string> Map [UPPER(INITIALS) => Full Name]
     */
    public function resolveOperatorNameMap(array $initialsList, ?string $plantId): array
    {
        $normalized = [];
        foreach ($initialsList as $raw) {
            $clean = strtoupper(trim((string) ($raw ?? '')));
            if ($clean === '') {
                continue;
            }
            $normalized[$clean] = true;

            $collapsed = preg_replace('/[^A-Z0-9]/', '', $clean);
            if ($collapsed !== '') {
                $normalized[$collapsed] = true;
            }

            if (str_contains($clean, '/')) {
                foreach (explode('/', $clean) as $part) {
                    $p = trim($part);
                    if ($p !== '') {
                        $normalized[$p] = true;
                    }
                }
            }
        }

        if (empty($normalized)) {
            return [];
        }

        $keys = array_keys($normalized);
        $users = User::query()
            ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
            ->whereNotNull('initials')
            ->where('initials', '!=', '')
            ->whereIn(DB::raw('UPPER(TRIM(initials))'), $keys)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get(['name', 'initials']);

        $map = [];
        foreach ($users as $u) {
            if (!filled($u->name)) {
                continue;
            }
            $name = trim((string) $u->name);
            $k = strtoupper(trim((string) $u->initials));
            if ($k !== '' && !isset($map[$k])) {
                $map[$k] = $name;
            }
            $kCollapsed = preg_replace('/[^A-Z0-9]/', '', $k);
            if ($kCollapsed !== '' && !isset($map[$kCollapsed])) {
                $map[$kCollapsed] = $name;
            }
        }

        return $map;
    }

    /**
     * Resolve pasangan [initials, full_name] untuk tampilan checksheet.
     *
     * @return array{0: string, 1: string}
     */
    public function resolveOperatorDisplay(?string $rawInitials, array $operatorNameMap): array
    {
        $initials = strtoupper(trim((string) ($rawInitials ?? '')));
        if ($initials === '') {
            return ['', ''];
        }

        if (isset($operatorNameMap[$initials])) {
            return [$initials, $operatorNameMap[$initials]];
        }

        // Handle formatters like ChecksheetHelper::formatInitials('ADM') -> 'AD / M'
        $collapsed = preg_replace('/[^A-Z0-9]/', '', $initials);
        if ($collapsed !== '' && isset($operatorNameMap[$collapsed])) {
            return [$initials, $operatorNameMap[$collapsed]];
        }

        if (str_contains($initials, '/')) {
            $resolvedParts = [];
            $anyResolved = false;
            foreach (explode('/', $initials) as $part) {
                $p = trim($part);
                if ($p === '') {
                    continue;
                }
                if (isset($operatorNameMap[$p])) {
                    $resolvedParts[] = $operatorNameMap[$p];
                    $anyResolved = true;
                } else {
                    $resolvedParts[] = $p;
                }
            }
            if ($anyResolved) {
                return [$initials, implode(' / ', $resolvedParts)];
            }
        }

        return [$initials, $initials];
    }

    private function formatPlatingRow(
        PlatingChecksheet $row,
        bool $canOpenMenu = true,
        int $stage = 1,
        int $totalStages = 1,
        array $operatorNameMap = []
    ): array {
        [$initials, $operatorName] = $this->resolveOperatorDisplay($row->operator_initials, $operatorNameMap);

        return [
            'id' => $row->id,
            'stage' => $stage,
            'total_stages' => $totalStages,
            'part_name' => $row->item?->name ?? '-',
            'part_number' => $row->item?->part_number ?? '-',
            'check_date' => $row->date ? Carbon::parse($row->date)->format('d/m/Y') : '-',
            'qc_shift' => $row->shift ?? '-',
            'operator_initials' => $initials,
            'operator_name' => $operatorName,
            'total_qty' => (int) ($row->total_qty ?? 0),
            'total_ok' => (int) ($row->total_ok ?? 0),
            'total_ng' => (int) ($row->total_ng ?? 0),
            'judgment' => $row->judgment ?? '-',
            'next_proses' => $row->next_proses ?? '-',
            'defects' => is_array($row->defects) ? $row->defects : [],
            'detail_url' => $canOpenMenu ? route('plating.index', ['id' => $row->id]) : null,
        ];
    }

    /**
     * Format daftar Verifikasi QR Code dan ringkasan rekonsiliasi terhadap Target Packing Manual.
     */
    private function formatQrVerificationSection(
        iterable $manualRows,
        iterable $qrRows,
        bool $canOpenMenu,
        array $operatorNameMap,
        string $normDate,
        string $normShift,
        string $normLot
    ): array {
        $hasManualTarget = false;
        $targetPackingRaw = 0;
        foreach ($manualRows as $mRow) {
            $hasManualTarget = true;
            $okVal = (int) ($mRow->total_ok ?? 0);
            $balIn = (int) ($mRow->qty_from_balance ?? 0);
            $rawCheckOk = max(0, (int) ($mRow->total_qty ?? 0) - (int) ($mRow->total_ng ?? 0));
            $targetPackingRaw += ($balIn > 0 && $okVal === ($rawCheckOk + $balIn))
                ? $okVal
                : ($okVal + $balIn);
        }
        $targetPackingQty = max(0, $targetPackingRaw);

        $verifiedBoxes = 0;
        $verifiedQty = 0;
        $items = [];

        foreach ($qrRows as $row) {
            $verifiedBoxes++;
            $qty = (int) ($row->total_qty ?? 0);
            $verifiedQty += $qty;
            [$initials, $operatorName] = $this->resolveOperatorDisplay($row->operator_initials, $operatorNameMap);

            $items[] = [
                'id' => $row->id,
                'part_name' => $row->item?->name ?? '-',
                'part_number' => $row->item?->part_number ?? '-',
                'unique_code_id' => $row->unique_code_id ?: '-',
                'sap_code' => $row->sap_code ?: '-',
                'qrcode' => $row->qrcode ?: '-',
                'qty' => $qty,
                'check_date' => $row->date ? Carbon::parse($row->date)->format('d/m/Y') : '-',
                'qc_shift' => (string) ($row->shift ?? '-'),
                'operator_initials' => $initials,
                'operator_name' => $operatorName,
                'scan_time' => $row->created_at ? Carbon::parse($row->created_at)->format('H:i') : '-',
                'detail_url' => $canOpenMenu ? route('plating.index', [
                    'plant' => 'karawang',
                    'view_mode' => 'verifikasi',
                    'entry_method' => 'verification',
                    'id' => $row->id,
                ]) : null,
            ];
        }

        $listUrl = ($canOpenMenu && $verifiedBoxes > 0)
            ? route('plating.index', [
                'plant' => 'karawang',
                'view_mode' => 'verifikasi',
                'entry_method' => 'verification',
                'date_type' => 'plating',
                'start_date' => $normDate,
                'end_date' => $normDate,
                'shift' => $normShift,
                'no_lot' => $normLot,
            ])
            : null;

        return [
            'summary' => [
                'verified_boxes' => $verifiedBoxes,
                'verified_qty' => $verifiedQty,
                'has_manual_target' => $hasManualTarget,
                'target_packing_qty' => $targetPackingQty,
                'variance_qty' => $hasManualTarget ? ($verifiedQty - $targetPackingQty) : null,
                'list_url' => $listUrl,
            ],
            'items' => $items,
        ];
    }

    private function formatCrossCutRow(
        CrossCutChecksheet $row,
        bool $canOpenMenu = true,
        array $operatorNameMap = []
    ): array {
        [$initials, $operatorName] = $this->resolveOperatorDisplay($row->operator_initials, $operatorNameMap);

        return [
            'id' => $row->id,
            'part_name' => $row->item?->name ?? '-',
            'part_number' => $row->item?->part_number ?? '-',
            'check_date' => $row->qc_datetime ? Carbon::parse($row->qc_datetime)->format('d/m/Y') : '-',
            'qc_shift' => $row->qc_shift ?? '-',
            'operator_initials' => $initials,
            'operator_name' => $operatorName,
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
            'part_name' => $row->standard?->part_name ?? '-',
            'part_number' => $row->standard?->part_number ?? '-',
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
