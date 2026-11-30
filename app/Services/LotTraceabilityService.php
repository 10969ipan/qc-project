<?php

namespace App\Services;

use App\Helpers\AppMenu;
use App\Models\DurabilityThicknessReport;
use App\Models\Plant;
use App\Models\PlatingChecksheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
     * Cek apakah user minimal berhak membuka modal Traceability (read-only maupun penuh).
     */
    public function canViewTraceabilityModal($user): bool
    {
        if (!$user) {
            return false;
        }

        if (
            $this->canAccessPlatingMenu($user)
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
     * Membuat kunci normalisasi 4-tuple dasar (tanpa part_number) untuk pengelompokan batch.
     */
    private function makeBaseKey($date, $shift, $lotNo, $partName): ?string
    {
        $normDate = $this->normalizeDate($date);
        $normShift = $this->normalizeShift($shift);
        $normLot = mb_strtoupper($this->normalizeText($lotNo));
        $normPartName = mb_strtoupper($this->normalizeText($partName));

        if ($normDate === '' || $normShift === '' || $normLot === '' || $normPartName === '') {
            return null;
        }

        return "{$normDate}|{$normShift}|{$normLot}|{$normPartName}";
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
            $baseKey = $this->makeBaseKey(
                $report->production_date,
                $report->shift,
                $report->lot_no,
                $std->part_name
            );

            if ($fullKey !== null && $baseKey !== null) {
                $targetsByBase[$baseKey][$fullKey] = $std->part_number;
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
            $baseKey = $this->makeBaseKey(
                $row->plating_date,
                $row->plating_shift,
                $row->no_lot,
                $row->part_name
            );

            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }

            foreach ($targetsByBase[$baseKey] as $fullKey => $targetPartNumber) {
                if ($this->isPartNumberMatch($targetPartNumber, $row->part_number)) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    /**
     * Batch lookup jumlah Laporan Durability yang terhubung untuk koleksi Checksheet Plating.
     * Hanya menghitung record Durability yang benar-benar memiliki hasil uji (bukan placeholder kosong).
     *
     * @return array<string, int> Map [key => count]
     */
    public function getBatchDurabilityLinksForPlating(iterable $checksheets, bool $includeTrial = false): array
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
            $baseKey = $this->makeBaseKey(
                $checksheet->plating_date,
                $checksheet->plating_shift,
                $checksheet->no_lot,
                $item->name
            );

            if ($fullKey !== null && $baseKey !== null) {
                $targetsByBase[$baseKey][$fullKey] = $item->part_number;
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
            ->whereIn('durability_thickness_reports.lot_no', array_keys($lots));

        if (!$includeTrial) {
            $query->where('durability_thickness_reports.is_trial', false);
        }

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
            $baseKey = $this->makeBaseKey(
                $row->production_date,
                $row->shift,
                $row->lot_no,
                $row->part_name
            );

            if ($baseKey === null || !isset($targetsByBase[$baseKey])) {
                continue;
            }

            foreach ($targetsByBase[$baseKey] as $fullKey => $targetPartNumber) {
                if ($this->isPartNumberMatch($targetPartNumber, $row->part_number)) {
                    $counts[$fullKey] = ($counts[$fullKey] ?? 0) + 1;
                }
            }
        }

        return $counts;
    }

    /**
     * Mengambil detail lengkap untuk modal traceability (dipanggil on-demand via AJAX).
     *
     * @param string $scope 'aktual' | 'trial' | 'all'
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
        $rawPlating = PlatingChecksheet::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
            ->when($karawangPlantId, fn ($q) => $q->where('plating_checksheets.plant_id', $karawangPlantId))
            ->where('plating_checksheets.plating_date', $normDate)
            ->where('plating_checksheets.plating_shift', $normShift)
            ->where('plating_checksheets.no_lot', $normLot)
            ->whereExists(function ($sub) use ($normPartName) {
                $sub->select(DB::raw(1))
                    ->from('items')
                    ->whereColumn('items.id', 'plating_checksheets.item_id')
                    ->whereRaw('UPPER(TRIM(items.name)) = ?', [$normPartName]);
            })
            ->orderBy('plating_checksheets.date', 'desc')
            ->orderBy('plating_checksheets.id', 'desc')
            ->get()
            ->filter(fn (PlatingChecksheet $row) => $this->isPartNumberMatch($partNumber, $row->item?->part_number))
            ->values();

        $userNameMap = $this->resolveOperatorNameMap($rawPlating);
        $canOpenPlating = $this->canAccessPlatingMenu($user);
        $canOpenDurabilityAktual = $this->canAccessDurabilityMenu($user, false);
        $canOpenDurabilityTrial = $this->canAccessDurabilityMenu($user, true);

        $platingChecksheets = $rawPlating
            ->map(fn (PlatingChecksheet $row) => $this->formatPlatingRow($row, $userNameMap, $canOpenPlating))
            ->values();

        // SARGable query pada composite index idx_durability_lot_trace (production_date, shift, lot_no)
        $durabilityQuery = DurabilityThicknessReport::with([
                'standard',
                'analis',
                'analisCorrodkote',
                'analisCass',
                'analisSaltSpray',
                'analisPorecount',
            ])
            ->where('production_date', $normDate)
            ->where('shift', $normShift)
            ->where('lot_no', $normLot)
            ->whereHas('standard', function ($q) use ($normPartName) {
                $q->whereRaw('UPPER(TRIM(part_name)) = ?', [$normPartName]);
            });

        if ($scope === 'aktual') {
            $durabilityQuery->where('is_trial', false);
        } elseif ($scope === 'trial') {
            $durabilityQuery->where('is_trial', true);
        }

        $this->applyHasAnyMeasurementConstraint($durabilityQuery);

        $durabilityReports = $durabilityQuery
            ->orderBy('is_trial', 'asc')
            ->orderBy('id', 'desc')
            ->get()
            ->filter(fn (DurabilityThicknessReport $row) => $this->isPartNumberMatch($partNumber, $row->standard?->part_number))
            ->map(function (DurabilityThicknessReport $row) use ($canOpenDurabilityAktual, $canOpenDurabilityTrial) {
                $canOpenThisRow = $row->is_trial ? $canOpenDurabilityTrial : $canOpenDurabilityAktual;
                return $this->formatDurabilityRow($row, $canOpenThisRow);
            })
            ->filter(fn (array $formatted) => !empty($formatted['tests']))
            ->values();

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
            'durability_reports' => $durabilityReports,
        ];
    }

    /**
     * Filter query DurabilityThicknessReport berdasarkan status koneksi traceability ke Checksheet Plating.
     * Menggunakan EXISTS/NOT EXISTS pada composite index idx_plating_lot_trace.
     */
    public function applyDurabilityTraceStatusFilter(Builder $query, string $traceStatus): void
    {
        if (!in_array($traceStatus, ['connected', 'unconnected'], true)) {
            return;
        }

        $karawangPlantId = Plant::resolveId('karawang');
        $method = $traceStatus === 'connected' ? 'whereExists' : 'whereNotExists';

        $query->{$method}(function ($sub) use ($karawangPlantId) {
            $sub->select(DB::raw(1))
                ->from('plating_checksheets as pc')
                ->join('items as i', 'i.id', '=', 'pc.item_id')
                ->join('standard_performance_tests as spt_match', 'spt_match.id', '=', 'durability_thickness_reports.standard_performance_test_id')
                ->when($karawangPlantId, fn ($q) => $q->where('pc.plant_id', $karawangPlantId))
                ->whereColumn('pc.plating_date', 'durability_thickness_reports.production_date')
                ->whereColumn('pc.plating_shift', 'durability_thickness_reports.shift')
                ->whereColumn('pc.no_lot', 'durability_thickness_reports.lot_no')
                ->whereNotNull('pc.no_lot')
                ->where('pc.no_lot', '!=', '')
                ->whereRaw('UPPER(TRIM(i.name)) = UPPER(TRIM(spt_match.part_name))')
                ->whereRaw($this->buildSqlPartNumberMatchClause('i.part_number', 'spt_match.part_number'));
        });
    }

    /**
     * Filter query PlatingChecksheet berdasarkan status koneksi traceability ke Durability Plating.
     * Menggunakan EXISTS/NOT EXISTS pada composite index idx_durability_lot_trace.
     */
    public function applyPlatingTraceStatusFilter(Builder $query, string $traceStatus, bool $includeTrial = false): void
    {
        if (!in_array($traceStatus, ['connected', 'unconnected'], true)) {
            return;
        }

        $method = $traceStatus === 'connected' ? 'whereExists' : 'whereNotExists';

        $query->{$method}(function ($sub) use ($includeTrial) {
            $sub->select(DB::raw(1))
                ->from('durability_thickness_reports as dtr')
                ->join('standard_performance_tests as spt', 'spt.id', '=', 'dtr.standard_performance_test_id')
                ->join('items as i_match', 'i_match.id', '=', 'plating_checksheets.item_id')
                ->whereColumn('dtr.production_date', 'plating_checksheets.plating_date')
                ->whereColumn('dtr.shift', 'plating_checksheets.plating_shift')
                ->whereColumn('dtr.lot_no', 'plating_checksheets.no_lot')
                ->whereNotNull('dtr.lot_no')
                ->where('dtr.lot_no', '!=', '')
                ->whereRaw('UPPER(TRIM(spt.part_name)) = UPPER(TRIM(i_match.name))')
                ->whereRaw($this->buildSqlPartNumberMatchClause('i_match.part_number', 'spt.part_number'))
                ->when(!$includeTrial, fn ($q) => $q->where('dtr.is_trial', false));

            $this->applyHasAnyMeasurementConstraint($sub, 'dtr.');
        });
    }

    /**
     * Ekspresi SQL pencocokan part_number (exact atau prefix >= 6 char setelah hapus tanda '-' & spasi).
     */
    private function buildSqlPartNumberMatchClause(string $colA, string $colB): string
    {
        $normA = "REPLACE(REPLACE(UPPER(TRIM(COALESCE({$colA}, ''))), '-', ''), ' ', '')";
        $normB = "REPLACE(REPLACE(UPPER(TRIM(COALESCE({$colB}, ''))), '-', ''), ' ', '')";

        return "({$normA} != '' AND {$normB} != '' AND ({$normA} = {$normB} OR (CHAR_LENGTH({$normA}) >= 6 AND CHAR_LENGTH({$normB}) >= 6 AND ({$normA} LIKE CONCAT({$normB}, '%') OR {$normB} LIKE CONCAT({$normA}, '%')))))";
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
            'standar_jam_cass',
            'standar_jam_salt_spray',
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

    private function resolveOperatorNameMap(Collection $checksheets): array
    {
        $tokens = [];
        foreach ($checksheets as $row) {
            foreach (explode('/', (string) ($row->operator_initials ?? '')) as $part) {
                $norm = mb_strtoupper(trim($part));
                if ($norm !== '') {
                    $tokens[$norm] = true;
                }
            }
        }

        if (empty($tokens)) {
            return [];
        }

        $keys = array_keys($tokens);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        return User::whereNotNull('initials')
            ->whereRaw("UPPER(TRIM(initials)) IN ({$placeholders})", $keys)
            ->get(['name', 'initials'])
            ->mapWithKeys(fn (User $u) => [mb_strtoupper(trim((string) $u->initials)) => $u->name])
            ->all();
    }

    private function formatOperatorName(?string $initials, array $userNameMap): string
    {
        $raw = trim((string) ($initials ?? ''));
        if ($raw === '') {
            return '-';
        }

        $names = [];
        foreach (explode('/', $raw) as $part) {
            $trimmed = trim($part);
            if ($trimmed === '') {
                continue;
            }
            $key = mb_strtoupper($trimmed);
            $names[] = $userNameMap[$key] ?? $trimmed;
        }

        return !empty($names) ? implode(' / ', $names) : '-';
    }

    private function formatPlatingRow(PlatingChecksheet $row, array $userNameMap = [], bool $canOpenMenu = true): array
    {
        $defects = is_array($row->defects) ? $row->defects : [];

        return [
            'id' => $row->id,
            'check_date' => $row->date ? Carbon::parse($row->date)->format('d/m/Y') : '-',
            'qc_shift' => $row->shift ?? '-',
            'line' => $row->line ?? '-',
            'total_qty' => $row->total_qty,
            'sampling_qty' => $row->sampling_qty,
            'total_ok' => $row->total_ok,
            'total_ng' => $row->total_ng,
            'judgment' => $row->judgment ?? '-',
            'operator_name' => $this->formatOperatorName($row->operator_initials, $userNameMap),
            'next_proses' => $row->next_proses ?? '-',
            'remarks' => $row->remarks ?? '-',
            'defects' => $defects,
            'approval_status' => $row->approval_status ?? 'Pending',
            'detail_url' => $canOpenMenu ? route('plating.index', ['id' => $row->id]) : null,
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
                'pic' => $row->analis?->name ?? '-',
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report", ['report_id' => $row->id]) : null,
            ];
        }

        if ($this->hasValue($row->standar_jam_corrodkote)) {
            $corrosion = $this->hasValue($row->aktual_corrosion) ? "{$row->aktual_corrosion}%" : '-';
            $tests[] = [
                'type' => 'Corrodkote',
                'detail' => "Jam: {$row->actual_corrodkote_waktu}/{$row->standar_jam_corrodkote} | Corrosion: {$corrosion}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_corrodkote, $row->result_judgment),
                'pic' => $row->analisCorrodkote?->name ?? $row->analis?->name ?? '-',
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.corrodkote", ['report_id' => $row->id]) : null,
            ];
        }

        if ($this->hasValue($row->standar_jam_cass)) {
            $rn = $this->hasValue($row->aktual_rn) ? $row->aktual_rn : '-';
            $tests[] = [
                'type' => 'Cass Test',
                'detail' => "Jam: {$row->actual_cass_waktu}/{$row->standar_jam_cass} | RN: {$rn}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_cass, $row->result_judgment),
                'pic' => $row->analisCass?->name ?? $row->analis?->name ?? '-',
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.cass", ['report_id' => $row->id]) : null,
            ];
        }

        if ($this->hasValue($row->standar_jam_salt_spray)) {
            $tests[] = [
                'type' => 'Salt Spray',
                'detail' => "Jam: {$row->actual_salt_spray_waktu}/{$row->standar_jam_salt_spray}",
                'check_date' => $row->tgl_keluar ? Carbon::parse($row->tgl_keluar)->format('d/m/Y') : ($row->tanggal_cek ? Carbon::parse($row->tanggal_cek)->format('d/m/Y') : '-'),
                'judgment' => $this->resolveJudgment($row->result_judgment_salt_spray, $row->result_judgment),
                'pic' => $row->analisSaltSpray?->name ?? $row->analis?->name ?? '-',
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
                'pic' => $row->analisPorecount?->name ?? $row->analis?->name ?? '-',
                'detail_url' => $canOpenMenu ? route("{$routePrefix}.report.porecount", ['report_id' => $row->id]) : null,
            ];
        }

        return [
            'id' => $row->id,
            'is_trial' => (bool) $row->is_trial,
            'data_label' => $row->is_trial ? 'UJI COBA' : 'AKTUAL',
            'shift_qc' => $row->shift_qc ?? '-',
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
