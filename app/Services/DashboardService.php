<?php

namespace App\Services;

use App\Models\InProcessChecksheet;
use App\Models\FirstPieceApproval;
use App\Models\SubAssyChecksheet;
use App\Models\CrossCutChecksheet;
use App\Models\CrossCutPaintingChecksheet;
use App\Models\SortirChecksheet;
use App\Models\MachineStatus;
use App\Models\MonthlyReport;
use App\Models\CustomerClaim;
use App\Models\CustomerClaimRecord;
use App\Models\DoubleTapeChecksheet;
use App\Models\PlatingChecksheet;
use App\Models\Plant;
use App\Models\User;
use App\Helpers\ShiftHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService extends BaseService
{
    private const OPERATOR_MAP_CACHE_KEY = 'dashboard_operator_map_v2';
    private const FIELD_OPERATOR_ROLES = ['inspector', 'operator', 'leader', 'kashift', 'kashift_qc', 'karu_qc'];

    protected static array $tableColumnsCache = [];

    private function getTableColumns(string $table): array
    {
        if (!isset(self::$tableColumnsCache[$table])) {
            self::$tableColumnsCache[$table] = Cache::remember("table_cols_{$table}", 86400, function () use ($table) {
                return Schema::getColumnListing($table);
            });
        }
        return self::$tableColumnsCache[$table];
    }

    private function hasColumnCached(string $table, string $column): bool
    {
        return in_array($column, $this->getTableColumns($table), true);
    }

    /**
     * Ambil kolom tanda tangan verifikasi & validasi operasional yang AKTUAL sesuai halaman index checksheet masing-masing.
     * Level Verifikasi: Kashift/Karu QC, Level Validasi: Supervisor QC.
     */
    private function getOperationalApprovalColumns(string $modelClass, array $tableCols): array
    {
        $cols = match ($modelClass) {
            CrossCutChecksheet::class,
            CrossCutPaintingChecksheet::class => ['karu_qc', 'supervisor_qc'],
            default => ['kashift_qc', 'supervisor_qc'],
        };

        return array_values(array_intersect($cols, $tableCols));
    }

    /**
     * Get lightweight live data for TV real-time polling.
     * Only returns production monitoring data (station cards) — no heavy stats.
     */
    public function getLiveDashboardData(): array
    {
        $karawangPlantId = $this->resolvePlantId('karawang');
        $productionMonitoring = $this->getProductionMonitoring('karawang');
        $operatorMaps = $this->getOperatorMaps();

        // Build a compact, serializable structure for the station cards
        $serializeStation = function ($item) use ($operatorMaps, $karawangPlantId) {
            if (!$item) return null;
            return [
                'item_name'         => optional($item->item)->name,
                'part_number'       => optional($item->item)->part_number,
                'judgment'          => $item->judgment,
                'operator_initials' => $item->operator_initials,
                'operator_name'     => $this->resolveOperatorName($item->operator_initials, $item->plant_id ?: $karawangPlantId, $operatorMaps),
                'created_at'        => $item->created_at?->format('H:i'),
            ];
        };

        $activeLines    = $productionMonitoring['activeLines']->map($serializeStation);
        $activeMachines = $productionMonitoring['activeMachines']->map($serializeStation);

        $serializeStatus = fn ($s) => $s ? ['status' => $s->status, 'description' => $s->description] : null;
        $lineStatuses    = $productionMonitoring['lineStatuses']->map($serializeStatus);
        $machineStatuses = $productionMonitoring['machineStatuses']->map($serializeStatus);

        $operatorMap = $this->buildFlatOperatorMapForPlant($karawangPlantId, $operatorMaps);

        return [
            'timestamp'      => now()->toIso8601String(),
            'activeLines'    => $activeLines,
            'activeMachines' => $activeMachines,
            'lineStatuses'   => $lineStatuses,
            'machineStatuses'=> $machineStatuses,
            'operatorMap'    => $operatorMap,
        ];
    }

    /**
     * Get all dashboard data
     * 
     * @return array
     */
    public function getDashboardData($month = null, $year = null, array $dashboardLayout = []): array
    {
        $month = is_numeric($month) ? (int)$month : date('n');
        $year = is_numeric($year) ? (int)$year : date('Y');

        $authRole = auth()->user()->role;
        $plantId = auth()->user()->plant_id;
        $plantReq = request('plant');
        $plantCode = Plant::resolveCode($plantReq ?: $plantId) ?: 'karawang';

        $dualViewRoles = ['admin', 'manager', 'asst_manager', 'manager_qc', 'asst_manager_qc'];
        $isDualView = in_array($authRole, $dualViewRoles);

        $cacheKey = $isDualView 
            ? "dashboard_stats_dual_{$plantCode}_{$year}_{$month}"
            : "dashboard_stats_single_{$authRole}_{$plantCode}_{$year}_{$month}";

        self::trackDashboardCacheKey($cacheKey);
        // 1. Ringkasan Statistik Approval (Ter-cache 1 jam)
        $cachedStats = Cache::remember($cacheKey, now()->addHours(1), function () use ($authRole, $month, $year, $dashboardLayout, $plantCode, $isDualView) {
            $allStats = $this->calculateAllApprovalStatsConsolidated($month, $year, $plantCode, $authRole);

            if ($isDualView) {
                $combinedStats      = $allStats['combinedStats'];
                $dailyCombinedStats = $allStats['dailyCombinedStats'];
                $statsJakarta       = $allStats['statsJakarta'];
                $statsKarawang      = $allStats['statsKarawang'];
                $dailyStatsJakarta  = $allStats['dailyStatsJakarta'];
                $dailyStatsKarawang = $allStats['dailyStatsKarawang'];
                $dailyStatsSubAssy  = $allStats['dailyStatsSubAssy'];
                $dailyStatsInProcess= $allStats['dailyStatsInProcess'];
            } else {
                // Di Single View, tampilkan data yang spesifik untuk plant user/filter tersebut
                // Aturan: Jakarta hanya mencakup sub_assy, in_process, dan painting (sudah diisolasi di calculateAllApprovalStatsConsolidated)
                if ($plantCode === 'jakarta') {
                    $combinedStats      = $allStats['statsJakarta'];
                    $dailyCombinedStats = $allStats['dailyStatsJakarta'];
                } elseif ($plantCode === 'karawang') {
                    $combinedStats      = $allStats['statsKarawang'];
                    $dailyCombinedStats = $allStats['dailyStatsKarawang'];
                } else {
                    $combinedStats      = $allStats['combinedStats'];
                    $dailyCombinedStats = $allStats['dailyCombinedStats'];
                }
                $statsJakarta       = null;
                $statsKarawang      = null;
                $dailyStatsJakarta  = null;
                $dailyStatsKarawang = null;
                $dailyStatsSubAssy  = $allStats['dailyStatsSubAssy'];
                $dailyStatsInProcess= $allStats['dailyStatsInProcess'];
            }

            $activeReport = MonthlyReport::where('is_active', true)->first();

            $showNgChart = ($dashboardLayout['chartNgJakarta'] ?? true) 
                        || ($dashboardLayout['chartNgKarawang'] ?? true) 
                        || ($dashboardLayout['chartNgSingle'] ?? true);

            $ngRateData = $showNgChart ? $this->getNgRateData() : ['labels' => [], 'jakarta' => [], 'karawang' => []];
            $claimFrequency = $this->getClaimFrequencyData();

            return compact('combinedStats', 'statsJakarta', 'statsKarawang', 'dailyCombinedStats', 'dailyStatsJakarta', 'dailyStatsKarawang', 'dailyStatsSubAssy', 'dailyStatsInProcess', 'activeReport', 'ngRateData', 'claimFrequency');
        });

        // 2. Kartu Monitoring Stasiun/Meja (Ter-cache 10 menit)
        $targetPlantForMonitoring = request('plant') ?? auth()->user()->plant_id;
        if (!$targetPlantForMonitoring || $targetPlantForMonitoring == 'total' || $targetPlantForMonitoring == \App\Models\Plant::resolveId('total')) {
            $targetPlantForMonitoring = 'karawang';
        }
        $resolvedMonitoringPlantId = $this->resolvePlantId($targetPlantForMonitoring);

        $monitoringKey = $isDualView
            ? "dashboard_monitoring_dual_{$targetPlantForMonitoring}"
            : "dashboard_monitoring_single_{$resolvedMonitoringPlantId}_{$targetPlantForMonitoring}";

        self::trackDashboardCacheKey($monitoringKey);
        $monitoringData = Cache::remember($monitoringKey, now()->addMinutes(10), function () use ($isDualView, $targetPlantForMonitoring) {
            $productionJakarta = [];
            $productionKarawang = [];

            if ($isDualView) {
                $productionJakarta = $this->getProductionMonitoring('jakarta');
                $productionKarawang = $this->getProductionMonitoring('karawang');
            }

            $productionMonitoring = $this->getProductionMonitoring($targetPlantForMonitoring);
            $activeMonitoringOther = $this->getOtherProductionMonitoring($targetPlantForMonitoring);

            return array_merge(
                compact('productionJakarta', 'productionKarawang'),
                $productionMonitoring,
                $activeMonitoringOther
            );
        });

        $currentPlant = auth()->user()->plant?->name ?? 'unknown';
        $monitoringPlantName = Plant::resolveName($resolvedMonitoringPlantId) ?: 'Karawang';

        $operatorMaps = $this->getOperatorMaps();
        $monitoringData = $this->attachResolvedOperatorNames($monitoringData, $operatorMaps, $resolvedMonitoringPlantId);
        $operatorMap = $this->buildFlatOperatorMapForPlant($resolvedMonitoringPlantId, $operatorMaps);

        return array_merge(
            $cachedStats,
            $monitoringData,
            compact('currentPlant', 'monitoringPlantName', 'operatorMap', 'isDualView')
        );
    }

    /**
     * Build plant-scoped operator lookup maps so identical initials across different plants never collide.
     */
    private function getOperatorMaps(): array
    {
        self::trackDashboardCacheKey(self::OPERATOR_MAP_CACHE_KEY);

        return Cache::remember(self::OPERATOR_MAP_CACHE_KEY, now()->addHours(1), function () {
            $totalPlantId = Plant::resolveId('total');
            $users = User::select(['id', 'name', 'initials', 'plant_id', 'role', 'is_active'])
                ->orderBy('id')
                ->get();

            $byPlant = [];
            $byPlantScores = [];
            $shared = [];
            $sharedScores = [];
            $global = [];
            $globalScores = [];

            $putWithPriority = function (array &$bucket, array &$scores, string $key, string $name, int $priority): void {
                if (!isset($scores[$key]) || $priority >= $scores[$key]) {
                    $bucket[$key] = $name;
                    $scores[$key] = $priority;
                }
            };

            foreach ($users as $u) {
                $name = trim((string) ($u->name ?? ''));
                if ($name === '') {
                    continue;
                }

                $rawInitials = trim((string) ($u->getRawOriginal('initials') ?? ''));
                $hasExplicitInitials = $rawInitials !== '';
                $effectiveInitials = trim((string) ($u->initials ?? ''));

                $basePriority = ($u->is_active ? 100 : 0)
                    + (in_array($u->role, self::FIELD_OPERATOR_ROLES, true) ? 20 : 0);

                $entries = [];
                if ($effectiveInitials !== '') {
                    $entries[strtoupper($effectiveInitials)] = $basePriority + ($hasExplicitInitials ? 50 : 10);
                }

                $upperName = strtoupper($name);
                if (!isset($entries[$upperName])) {
                    $entries[$upperName] = $basePriority + 5;
                }

                $nameParts = preg_split('/\s+/', $name);
                if ($nameParts && count($nameParts) > 1) {
                    $shortName = strtoupper($nameParts[0] . ' ' . substr(end($nameParts), 0, 1));
                    if (!isset($entries[$shortName])) {
                        $entries[$shortName] = $basePriority + 5;
                    }
                }

                $isSharedPlant = empty($u->plant_id) || ($totalPlantId && $u->plant_id === $totalPlantId);

                foreach ($entries as $key => $priority) {
                    if ($isSharedPlant) {
                        $putWithPriority($shared, $sharedScores, $key, $name, $priority);
                    } else {
                        $plantKey = (string) $u->plant_id;
                        if (!isset($byPlant[$plantKey])) {
                            $byPlant[$plantKey] = [];
                            $byPlantScores[$plantKey] = [];
                        }
                        $putWithPriority($byPlant[$plantKey], $byPlantScores[$plantKey], $key, $name, $priority);
                    }

                    $putWithPriority($global, $globalScores, $key, $name, $priority);
                }
            }

            return [
                'by_plant' => $byPlant,
                'shared'   => $shared,
                'global'   => $global,
            ];
        });
    }

    private function resolveOperatorName(?string $initials, ?string $plantId, array $operatorMaps): string
    {
        $raw = trim((string) ($initials ?? ''));
        if ($raw === '') {
            return '-';
        }

        $key = strtoupper($raw);

        if (!empty($plantId)) {
            $plantKey = (string) $plantId;
            if (isset($operatorMaps['by_plant'][$plantKey][$key])) {
                return $operatorMaps['by_plant'][$plantKey][$key];
            }
            if (isset($operatorMaps['shared'][$key])) {
                return $operatorMaps['shared'][$key];
            }
            return $raw;
        }

        return $operatorMaps['global'][$key] ?? $raw;
    }

    private function buildFlatOperatorMapForPlant(?string $plantId, array $operatorMaps): array
    {
        $source = !empty($plantId)
            ? array_merge($operatorMaps['shared'] ?? [], $operatorMaps['by_plant'][(string) $plantId] ?? [])
            : ($operatorMaps['global'] ?? []);

        $flat = [];
        foreach ($source as $upperKey => $name) {
            $flat[$upperKey] = $name;
            $flat[strtolower($upperKey)] = $name;
            $flat[ucfirst(strtolower($upperKey))] = $name;
        }

        return $flat;
    }

    private function attachResolvedOperatorNames(array $monitoringData, array $operatorMaps, ?string $defaultPlantId): array
    {
        $applyToCollection = function ($items, ?string $fallbackPlantId) use ($operatorMaps): void {
            if (!$items instanceof Collection) {
                return;
            }
            foreach ($items as $record) {
                if (is_object($record)) {
                    $record->resolved_operator_name = $this->resolveOperatorName(
                        $record->operator_initials ?? null,
                        $record->plant_id ?? $fallbackPlantId,
                        $operatorMaps
                    );
                }
            }
        };

        $jakartaPlantId = $this->resolvePlantId('jakarta');
        $karawangPlantId = $this->resolvePlantId('karawang');

        if (!empty($monitoringData['productionJakarta'])) {
            $applyToCollection($monitoringData['productionJakarta']['activeLines'] ?? null, $jakartaPlantId);
            $applyToCollection($monitoringData['productionJakarta']['activeMachines'] ?? null, $jakartaPlantId);
        }

        if (!empty($monitoringData['productionKarawang'])) {
            $applyToCollection($monitoringData['productionKarawang']['activeLines'] ?? null, $karawangPlantId);
            $applyToCollection($monitoringData['productionKarawang']['activeMachines'] ?? null, $karawangPlantId);
        }

        foreach (['activeLines', 'activeMachines', 'activePlating', 'activePainting', 'activeCrossCutPlating', 'activeCrossCutPainting'] as $key) {
            $applyToCollection($monitoringData[$key] ?? null, $defaultPlantId);
        }

        if (!empty($monitoringData['latestDoubleTape']) && is_object($monitoringData['latestDoubleTape'])) {
            $record = $monitoringData['latestDoubleTape'];
            $record->resolved_operator_name = $this->resolveOperatorName(
                $record->operator_initials ?? null,
                $record->plant_id ?? $defaultPlantId,
                $operatorMaps
            );
        }

        return $monitoringData;
    }

    /**
     * Get the numeric approval rate (%) for a specific plant
     * Based on Karu & Kashift approval on H-1 and Today's data
     */
    public function getDailyApprovalRate($plantId): float
    {
        return Cache::remember("daily_approval_rate_{$plantId}", 120, function () use ($plantId) {
            $stats = $this->calculateApprovalStats($plantId, true);
            
            $total = $stats['approved'] + $stats['rejected'] + $stats['pending'];
            if ($total === 0) return 100.0; // If no data, consider it 100% (not blocking)
            
            return round((($stats['approved'] + $stats['rejected']) / $total) * 100, 2);
        });
    }

    /**
     * Calculate all approval statistics in a single consolidated pass (9 DB queries total instead of 54)
     */
    private function calculateAllApprovalStatsConsolidated($month, $year, $plantCode, $authRole): array
    {
        $jakartaPlantId  = Plant::resolveId('jakarta');
        $karawangPlantId = Plant::resolveId('karawang');

        $targetPlantId = ($plantCode === 'jakarta') ? $jakartaPlantId : (($plantCode === 'karawang') ? $karawangPlantId : null);

        $carbon = \Carbon\Carbon::create($year, $month, 1);
        $monthStartDate = $carbon->copy()->startOfMonth()->toDateString();
        $monthEndDate   = $carbon->copy()->endOfMonth()->toDateString();

        $monthStartStart = $monthStartDate . ' 00:00:00';
        $monthEndEnd     = $monthEndDate . ' 23:59:59';

        $targetDate     = now()->subDay()->toDateString();
        $targetDateStart= $targetDate . ' 00:00:00';
        $targetDateEnd  = $targetDate . ' 23:59:59';

        $lateThreshold = now()->subHours(24);

        $combinedStats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $dailyCombinedStats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $statsJakarta = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $statsKarawang = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $dailyStatsJakarta = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $dailyStatsKarawang = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $dailyStatsSubAssy = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        $dailyStatsInProcess = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];

        $models = [
            [SubAssyChecksheet::class, 'sub_assy', null],
            [SortirChecksheet::class, 'sub_assy', 'sub_assy'],
            [InProcessChecksheet::class, 'in_process', null],
            [FirstPieceApproval::class, 'in_process', null],
            [\App\Models\PaintingChecksheet::class, 'general', null],
            [CrossCutChecksheet::class, 'general', null],
            [CrossCutPaintingChecksheet::class, 'general', null],
            [DoubleTapeChecksheet::class, 'general', null],
            [PlatingChecksheet::class, 'general', null],
        ];

        foreach ($models as [$modelClass, $category, $sourceTypeFilter]) {
            $table = (new $modelClass)->getTable();
            $tableCols = $this->getTableColumns($table);
            $sigCols = $this->getOperationalApprovalColumns($modelClass, $tableCols);
            if (empty($sigCols)) continue;

            $dateColumn = 'date';
            if (in_array('check_date', $tableCols, true)) {
                $dateColumn = 'check_date';
            } elseif (in_array('production_datetime', $tableCols, true)) {
                $dateColumn = 'production_datetime';
            }
            $isDateTime = ($dateColumn === 'production_datetime');

            $query = DB::table($table);

            if ($sourceTypeFilter && in_array('source_type', $tableCols, true)) {
                $query->where('source_type', $sourceTypeFilter);
            }

            if (in_array('qrcode', $tableCols, true)) {
                $query->where(function ($q) use ($tableCols) {
                    $q->where(function ($sub) {
                        $sub->whereNull('qrcode')->orWhere('qrcode', '');
                    });
                    if (in_array('unique_code_id', $tableCols, true)) {
                        $q->where(function ($sub) {
                            $sub->whereNull('unique_code_id')->orWhere('unique_code_id', '');
                        });
                    }
                    if (in_array('scan_method', $tableCols, true)) {
                        $q->where(function ($sub) {
                            $sub->whereNull('scan_method')->orWhere('scan_method', 'manual');
                        });
                    }
                });
            } elseif (in_array('entry_method', $tableCols, true)) {
                $query->whereIn('entry_method', ['regular', 'manual']);
            }

            if ($isDateTime) {
                $monthCond = "{$dateColumn} >= '{$monthStartStart}' AND {$dateColumn} <= '{$monthEndEnd}'";
                $dailyCond = "{$dateColumn} >= '{$targetDateStart}' AND {$dateColumn} <= '{$targetDateEnd}'";
            } else {
                $monthCond = "{$dateColumn} >= '{$monthStartDate}' AND {$dateColumn} <= '{$monthEndDate}'";
                $dailyCond = "{$dateColumn} = '{$targetDate}'";
            }

            $query->whereRaw("(({$monthCond}) OR ({$dailyCond}))");

            $selects = [];

            $jktCond = "plant_id = " . DB::getPdo()->quote($jakartaPlantId);
            $krwCond = "plant_id = " . DB::getPdo()->quote($karawangPlantId);

            foreach ($sigCols as $col) {
                $isRej = "{$col} = 'REJECTED'";
                $isApp = "({$col} IS NOT NULL AND {$col} != '' AND {$col} != 'REJECTED')";
                $isPnd = "({$col} IS NULL OR {$col} = '')";
                $isLat = "({$col} IS NULL OR {$col} = '') AND created_at < '{$lateThreshold}'";

                // Combined Monthly (All plants)
                $selects[] = "SUM(CASE WHEN {$monthCond} AND {$isRej} THEN 1 ELSE 0 END) as m_all_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$monthCond} AND {$isApp} THEN 1 ELSE 0 END) as m_all_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$monthCond} AND {$isPnd} THEN 1 ELSE 0 END) as m_all_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$monthCond} AND {$isLat} THEN 1 ELSE 0 END) as m_all_{$col}_lat";

                // Combined Daily (All plants)
                $selects[] = "SUM(CASE WHEN {$dailyCond} AND {$isRej} THEN 1 ELSE 0 END) as d_all_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$dailyCond} AND {$isApp} THEN 1 ELSE 0 END) as d_all_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$dailyCond} AND {$isPnd} THEN 1 ELSE 0 END) as d_all_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$dailyCond} AND {$isLat} THEN 1 ELSE 0 END) as d_all_{$col}_lat";

                // Jakarta Monthly
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$monthCond} AND {$isRej} THEN 1 ELSE 0 END) as m_jkt_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$monthCond} AND {$isApp} THEN 1 ELSE 0 END) as m_jkt_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$monthCond} AND {$isPnd} THEN 1 ELSE 0 END) as m_jkt_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$monthCond} AND {$isLat} THEN 1 ELSE 0 END) as m_jkt_{$col}_lat";

                // Jakarta Daily
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$dailyCond} AND {$isRej} THEN 1 ELSE 0 END) as d_jkt_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$dailyCond} AND {$isApp} THEN 1 ELSE 0 END) as d_jkt_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$dailyCond} AND {$isPnd} THEN 1 ELSE 0 END) as d_jkt_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$jktCond} AND {$dailyCond} AND {$isLat} THEN 1 ELSE 0 END) as d_jkt_{$col}_lat";

                // Karawang Monthly
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$monthCond} AND {$isRej} THEN 1 ELSE 0 END) as m_krw_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$monthCond} AND {$isApp} THEN 1 ELSE 0 END) as m_krw_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$monthCond} AND {$isPnd} THEN 1 ELSE 0 END) as m_krw_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$monthCond} AND {$isLat} THEN 1 ELSE 0 END) as m_krw_{$col}_lat";

                // Karawang Daily
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$dailyCond} AND {$isRej} THEN 1 ELSE 0 END) as d_krw_{$col}_rej";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$dailyCond} AND {$isApp} THEN 1 ELSE 0 END) as d_krw_{$col}_app";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$dailyCond} AND {$isPnd} THEN 1 ELSE 0 END) as d_krw_{$col}_pnd";
                $selects[] = "SUM(CASE WHEN {$krwCond} AND {$dailyCond} AND {$isLat} THEN 1 ELSE 0 END) as d_krw_{$col}_lat";
            }

            $row = $query->selectRaw(implode(', ', $selects))->first();
            if (!$row) continue;

            foreach ($sigCols as $col) {
                // Combined Monthly
                $combinedStats['rejected']     += (int) ($row->{"m_all_{$col}_rej"} ?? 0);
                $combinedStats['approved']     += (int) ($row->{"m_all_{$col}_app"} ?? 0);
                $combinedStats['pending']      += (int) ($row->{"m_all_{$col}_pnd"} ?? 0);
                $combinedStats['pending_late'] += (int) ($row->{"m_all_{$col}_lat"} ?? 0);

                // Combined Daily
                $dailyCombinedStats['rejected']     += (int) ($row->{"d_all_{$col}_rej"} ?? 0);
                $dailyCombinedStats['approved']     += (int) ($row->{"d_all_{$col}_app"} ?? 0);
                $dailyCombinedStats['pending']      += (int) ($row->{"d_all_{$col}_pnd"} ?? 0);
                $dailyCombinedStats['pending_late'] += (int) ($row->{"d_all_{$col}_lat"} ?? 0);

                // Jakarta Monthly & Daily (Jakarta only shows sub_assy, in_process, painting)
                if ($category === 'sub_assy' || $category === 'in_process' || $modelClass === \App\Models\PaintingChecksheet::class) {
                    $statsJakarta['rejected']     += (int) ($row->{"m_jkt_{$col}_rej"} ?? 0);
                    $statsJakarta['approved']     += (int) ($row->{"m_jkt_{$col}_app"} ?? 0);
                    $statsJakarta['pending']      += (int) ($row->{"m_jkt_{$col}_pnd"} ?? 0);
                    $statsJakarta['pending_late'] += (int) ($row->{"m_jkt_{$col}_lat"} ?? 0);

                    $dailyStatsJakarta['rejected']     += (int) ($row->{"d_jkt_{$col}_rej"} ?? 0);
                    $dailyStatsJakarta['approved']     += (int) ($row->{"d_jkt_{$col}_app"} ?? 0);
                    $dailyStatsJakarta['pending']      += (int) ($row->{"d_jkt_{$col}_pnd"} ?? 0);
                    $dailyStatsJakarta['pending_late'] += (int) ($row->{"d_jkt_{$col}_lat"} ?? 0);
                }

                // Karawang Monthly & Daily
                $statsKarawang['rejected']     += (int) ($row->{"m_krw_{$col}_rej"} ?? 0);
                $statsKarawang['approved']     += (int) ($row->{"m_krw_{$col}_app"} ?? 0);
                $statsKarawang['pending']      += (int) ($row->{"m_krw_{$col}_pnd"} ?? 0);
                $statsKarawang['pending_late'] += (int) ($row->{"m_krw_{$col}_lat"} ?? 0);

                $dailyStatsKarawang['rejected']     += (int) ($row->{"d_krw_{$col}_rej"} ?? 0);
                $dailyStatsKarawang['approved']     += (int) ($row->{"d_krw_{$col}_app"} ?? 0);
                $dailyStatsKarawang['pending']      += (int) ($row->{"d_krw_{$col}_pnd"} ?? 0);
                $dailyStatsKarawang['pending_late'] += (int) ($row->{"d_krw_{$col}_lat"} ?? 0);

                // Daily Stats Sub-Assy / In-Process for target plant
                if ($category === 'sub_assy') {
                    $targetPrefix = ($targetPlantId === $jakartaPlantId) ? 'd_jkt' : (($targetPlantId === $karawangPlantId) ? 'd_krw' : 'd_all');
                    $dailyStatsSubAssy['rejected']     += (int) ($row->{"{$targetPrefix}_{$col}_rej"} ?? 0);
                    $dailyStatsSubAssy['approved']     += (int) ($row->{"{$targetPrefix}_{$col}_app"} ?? 0);
                    $dailyStatsSubAssy['pending']      += (int) ($row->{"{$targetPrefix}_{$col}_pnd"} ?? 0);
                    $dailyStatsSubAssy['pending_late'] += (int) ($row->{"{$targetPrefix}_{$col}_lat"} ?? 0);
                } elseif ($category === 'in_process') {
                    $targetPrefix = ($targetPlantId === $jakartaPlantId) ? 'd_jkt' : (($targetPlantId === $karawangPlantId) ? 'd_krw' : 'd_all');
                    $dailyStatsInProcess['rejected']     += (int) ($row->{"{$targetPrefix}_{$col}_rej"} ?? 0);
                    $dailyStatsInProcess['approved']     += (int) ($row->{"{$targetPrefix}_{$col}_app"} ?? 0);
                    $dailyStatsInProcess['pending']      += (int) ($row->{"{$targetPrefix}_{$col}_pnd"} ?? 0);
                    $dailyStatsInProcess['pending_late'] += (int) ($row->{"{$targetPrefix}_{$col}_lat"} ?? 0);
                }
            }
        }

        return compact('combinedStats', 'statsJakarta', 'statsKarawang', 'dailyCombinedStats', 'dailyStatsJakarta', 'dailyStatsKarawang', 'dailyStatsSubAssy', 'dailyStatsInProcess');
    }

    /**
     * Calculate global approval statistics
     */
    private function calculateApprovalStats($plantOverride = null, bool $dailyOnly = false, ?string $type = null, $month = null, $year = null): array
    {
        $stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'pending_late' => 0];
        
        // Use override if provided, otherwise check request or auth user
        // If plantOverride is 'all', we want global stats (no plant filtering)
        $plantIdentifier = $plantOverride === 'all' ? null : ($plantOverride ?? request('plant') ?? auth()->user()->plant_id);
        $plantId = $plantIdentifier ? $this->resolvePlantId($plantIdentifier) : null;

        // Determine plant code for conditional filtering
        $plantCode = null;
        if ($plantId) {
            $plantCode = Plant::where('id', $plantId)->value('code');
        }

        if (!$type || $type === 'sub_assy') {
            $this->processModelStats(SubAssyChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
            $this->processModelStats(SortirChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year, 'sub_assy');
        }

        if (!$type || $type === 'in_process') {
            $this->processModelStats(InProcessChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
            $this->processModelStats(FirstPieceApproval::class, $stats, $plantId, $dailyOnly, $month, $year);
        }

        if (!$type) {
            $this->processModelStats(\App\Models\PaintingChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
            
            // Jakarta only shows Sub Assy and In Process per user request
            if ($plantCode !== 'jakarta') {
                $this->processModelStats(CrossCutChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
                $this->processModelStats(CrossCutPaintingChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
                $this->processModelStats(DoubleTapeChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
                $this->processModelStats(PlatingChecksheet::class, $stats, $plantId, $dailyOnly, $month, $year);
            }
        }

        return $stats;
    }

    private function processModelStats(string $modelClass, array &$stats, ?string $plantId = null, bool $dailyOnly = false, $month = null, $year = null, ?string $sourceType = null): void
    {
        $table = (new $modelClass)->getTable();
        $tableCols = $this->getTableColumns($table);

        $columns = $this->getOperationalApprovalColumns($modelClass, $tableCols);
        if (empty($columns)) return;

        // Default column names are 'date' or 'check_date' depending on model implementation
        $dateColumn = 'date';
        if ($this->hasColumnCached($table, 'check_date')) {
            $dateColumn = 'check_date';
        } elseif ($this->hasColumnCached($table, 'production_datetime')) {
            $dateColumn = 'production_datetime';
        }

        // Define what is considered "Late" (more than 24 hours since creation)
        $lateThreshold = now()->subHours(24);

        $query = DB::table($table);
        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        if ($sourceType && $this->hasColumnCached($table, 'source_type')) {
            $query->where('source_type', $sourceType);
        }

        // Hanya hitung data regular (bukan verification) untuk seluruh modul
        if ($this->hasColumnCached($table, 'qrcode')) {
            $query->where(function ($q) use ($table) {
                $q->where(function ($sub) {
                    $sub->whereNull('qrcode')->orWhere('qrcode', '');
                });
                if ($this->hasColumnCached($table, 'unique_code_id')) {
                    $q->where(function ($sub) {
                        $sub->whereNull('unique_code_id')->orWhere('unique_code_id', '');
                    });
                }
                if ($this->hasColumnCached($table, 'scan_method')) {
                    $q->where(function ($sub) {
                        $sub->whereNull('scan_method')->orWhere('scan_method', 'manual');
                    });
                }
            });
        } elseif ($this->hasColumnCached($table, 'entry_method')) {
            $query->whereIn('entry_method', ['regular', 'manual']);
        }

        // Filter data H-1 saja (Hari ini tidak termasuk) per user request
        if ($dailyOnly) {
            $targetDate = now()->subDay()->toDateString();
            if ($dateColumn === 'production_datetime') {
                $query->whereBetween($dateColumn, [$targetDate . ' 00:00:00', $targetDate . ' 23:59:59']);
            } else {
                $query->where($dateColumn, $targetDate);
            }
        } elseif ($month && $year) {
            // Apply Month and Year filtering using a date range to allow index usage
            $carbon = \Carbon\Carbon::create($year, $month, 1);
            if ($dateColumn === 'production_datetime') {
                $startDate = $carbon->startOfMonth()->toDateTimeString();
                $endDate = $carbon->endOfMonth()->toDateTimeString();
            } else {
                $startDate = $carbon->startOfMonth()->toDateString();
                $endDate = $carbon->endOfMonth()->toDateString();
            }
            $query->whereBetween($dateColumn, [$startDate, $endDate]);
        }

        // Build a single aggregated query for all columns to ensure atomicity and performance
        $selects = [];
        foreach ($columns as $column) {
            $selects[] = "SUM(CASE WHEN $column = 'REJECTED' THEN 1 ELSE 0 END) as {$column}_rejected";
            $selects[] = "SUM(CASE WHEN $column IS NOT NULL AND $column != '' AND $column != 'REJECTED' THEN 1 ELSE 0 END) as {$column}_approved";
            $selects[] = "SUM(CASE WHEN ($column IS NULL OR $column = '') THEN 1 ELSE 0 END) as {$column}_pending";
            $selects[] = "SUM(CASE WHEN ($column IS NULL OR $column = '') AND created_at < '{$lateThreshold}' THEN 1 ELSE 0 END) as {$column}_pending_late";
        }

        // Add total row count to help with debugging if needed
        $selects[] = "COUNT(*) as total_rows";

        $results = $query->selectRaw(implode(', ', $selects))->first();

        if ($results && $results->total_rows > 0) {
            foreach ($columns as $column) {
                $stats['rejected'] += (int) ($results->{"{$column}_rejected"} ?? 0);
                $stats['approved'] += (int) ($results->{"{$column}_approved"} ?? 0);
                $stats['pending'] += (int) ($results->{"{$column}_pending"} ?? 0);
                $stats['pending_late'] = ($stats['pending_late'] ?? 0) + (int) ($results->{"{$column}_pending_late"} ?? 0);
            }
        }
    }

    private function updateStat(array &$stats, $value): void
    {
        if ($value === 'REJECTED') {
            $stats['rejected']++;
        } elseif (!empty($value)) {
            $stats['approved']++;
        } else {
            $stats['pending']++;
        }
    }

    /**
     * Get production monitoring data
     */
    private function getProductionMonitoring(?string $plantIdentifier = null): array
    {
        $now = now();
        $plantId = $this->resolvePlantId($plantIdentifier ?? request('plant') ?? auth()->user()->plant_id);

        $currentProductionDate = ShiftHelper::getProductionDate($now);
        $currentShift = ShiftHelper::getShift($now);
        $shiftStartTime = ShiftHelper::getShiftStartTime($currentProductionDate, $currentShift, $now->dayOfWeek);

        $activeLines = $this->fetchActiveLines($currentProductionDate, $currentShift, $plantId);
        $activeMachines = $this->fetchActiveMachines($currentProductionDate, $currentShift, $plantId);

        $manualStatuses = $this->fetchManualStatuses($shiftStartTime, $plantId);
        $lineStatuses = $manualStatuses->where('type', 'line')->keyBy('number');
        $machineStatuses = $manualStatuses->where('type', 'machine')->keyBy('number');

        $runningLinesCount = max(0, $activeLines->count() - $activeLines->keys()->intersect($lineStatuses->whereIn('status', ['stopped', 'trouble', 'maintenance', 'standby'])->keys())->count());
        $runningMachinesCount = max(0, $activeMachines->count() - $activeMachines->keys()->intersect($machineStatuses->whereIn('status', ['stopped', 'trouble', 'maintenance', 'standby'])->keys())->count());

        return compact('activeLines', 'activeMachines', 'lineStatuses', 'machineStatuses', 'runningLinesCount', 'runningMachinesCount');
    }

    /**
     * Track active dashboard cache keys to enable selective flushing.
     */
    private static function trackDashboardCacheKey(string $key): void
    {
        try {
            $activeKeys = Cache::get('active_dashboard_cache_keys', []);
            if (!in_array($key, $activeKeys, true)) {
                $activeKeys[] = $key;
                Cache::put('active_dashboard_cache_keys', $activeKeys, now()->addDays(7));
            }
        } catch (\Throwable $e) {}
    }

    public static function clearOperatorMapCache(): void
    {
        Cache::forget('dashboard_operator_map');
        Cache::forget(self::OPERATOR_MAP_CACHE_KEY);
    }

    /**
     * Clear all cached dashboard statistics and monitoring data on-demand.
     */
    public static function clearDashboardCache(): void
    {
        Cache::forget('dashboard_ng_rate_data_30d');
        self::clearOperatorMapCache();
        
        try {
            $activeKeys = Cache::get('active_dashboard_cache_keys', []);
            foreach ($activeKeys as $key) {
                Cache::forget($key);
            }
            Cache::forget('active_dashboard_cache_keys');
        } catch (\Throwable $e) {
            Cache::flush();
        }
    }

    /**
     * Get monitoring data for Plating, Painting, Cross Cut, Double Tape
     */
    private function getOtherProductionMonitoring(?string $plantIdentifier = null): array
    {
        $now = now();
        $plantId = $this->resolvePlantId($plantIdentifier ?? request('plant') ?? auth()->user()->plant_id);

        $currentProductionDate = ShiftHelper::getProductionDate($now);
        $currentShift = ShiftHelper::getShift($now);

        $activePlating = $this->fetchActivePlating($currentProductionDate, $currentShift, $plantId);
        $activePainting = $this->fetchActivePainting($currentProductionDate, $currentShift, $plantId);
        
        $activeCrossCutPlating = $this->fetchActiveCrossCutPlating($currentProductionDate, $currentShift, $plantId);
        $activeCrossCutPainting = $this->fetchActiveCrossCutPainting($currentProductionDate, $currentShift, $plantId);
        $latestDoubleTape = $this->fetchLatestRecord(\App\Models\DoubleTapeChecksheet::class, $plantId, $currentProductionDate, $currentShift);

        return compact('activePlating', 'activePainting', 'activeCrossCutPlating', 'activeCrossCutPainting', 'latestDoubleTape');
    }

    private function fetchLatestRecord(string $modelClass, $plantId, $date, $shift)
    {
        $query = $modelClass::withoutGlobalScope('plant')->with('item:id,name,part_number')->orderBy('created_at', 'desc');
        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        if ($modelClass === \App\Models\CrossCutChecksheet::class || $modelClass === \App\Models\CrossCutPaintingChecksheet::class) {
            $query->whereBetween('qc_datetime', [$date . ' 00:00:00', $date . ' 23:59:59'])
                  ->where('qc_shift', $shift);
        } else {
            $query->where('date', $date)
                  ->where('shift', $shift);
        }

        return $query->first();
    }

    private function fetchActivePlating($date, $shift, $plantId)
    {
        $query = PlatingChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        return $query->limit(30)->get()
            ->unique('line')
            ->mapWithKeys(fn($item) => [(int) $item->line => $item]);
    }

    private function fetchActivePainting($date, $shift, $plantId)
    {
        $query = \App\Models\PaintingChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        return $query->limit(30)->get()
            ->unique('line')
            ->mapWithKeys(fn($item) => [(int) $item->line => $item]);
    }

    private function fetchActiveCrossCutPlating($date, $shift, $plantId)
    {
        $query = \App\Models\CrossCutChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->whereBetween('qc_datetime', [$date . ' 00:00:00', $date . ' 23:59:59'])
            ->where('qc_shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        return $query->limit(30)->get()
            ->unique('line')
            ->mapWithKeys(fn($item) => [(int) $item->line => $item]);
    }

    private function fetchActiveCrossCutPainting($date, $shift, $plantId)
    {
        $query = \App\Models\CrossCutPaintingChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->whereBetween('qc_datetime', [$date . ' 00:00:00', $date . ' 23:59:59'])
            ->where('qc_shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        return $query->limit(30)->get()
            ->unique('line')
            ->mapWithKeys(fn($item) => [(int) $item->line => $item]);
    }

    private function fetchActiveLines($date, $shift, $plantId)
    {
        // Fetch LATEST record for each line with lightweight item columns
        $query = SubAssyChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        $subAssyItems = $query->limit(50)->get();

        $sortirQuery = SortirChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('source_type', 'sub_assy')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('line')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $sortirQuery->where('plant_id', $plantId);
        }

        $sortirItems = $sortirQuery->limit(50)->get();

        return $subAssyItems->concat($sortirItems)
            ->sortByDesc('created_at')
            ->unique('line')
            ->mapWithKeys(fn($item) => [(int) $item->line => $item]);
    }

    private function fetchActiveMachines($date, $shift, $plantId)
    {
        // Fetch LATEST record for each machine with lightweight item columns
        $inProcessQuery = InProcessChecksheet::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('code_machine')
            ->where('code_machine', '!=', '')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $inProcessQuery->where('plant_id', $plantId);
        }

        $fpaQuery = FirstPieceApproval::withoutGlobalScope('plant')
            ->with('item:id,name,part_number')
            ->where('date', $date)
            ->where('shift', $shift)
            ->whereNotNull('code_machine')
            ->where('code_machine', '!=', '')
            ->orderBy('created_at', 'desc');

        if ($plantId) {
            $fpaQuery->where('plant_id', $plantId);
        }

        return $inProcessQuery->limit(50)->get()
            ->concat($fpaQuery->limit(50)->get())
            ->sortByDesc('created_at')
            ->unique('code_machine')
            ->mapWithKeys(fn($item) => [(int) $item->code_machine => $item]);
    }

    private function fetchManualStatuses($shiftStartTime, $plantId)
    {
        $query = MachineStatus::withoutGlobalScope('plant')
            ->whereIn('status', ['maintenance', 'stopped', 'trouble', 'standby']);

        // Pertahankan status manual aktif dalam 24 jam terakhir agar status (trouble, maintenance, dll)
        // tidak hilang otomatis saat pergantian shift, sampai direset ke normal atau ada checksheet baru
        $query->where('updated_at', '>=', now()->subHours(24));

        if ($plantId) {
            $query->where('plant_id', $plantId);
        }

        return $query->get();
    }

    /**
     * Get Customer Claim data for CanvasJS chart
     * 
     * @param int|null $year
     * @return array
     */
    public function getCustomerClaimData($year = null)
    {
        if (!$year || $year === 'combined') {
            return $this->getCombinedClaimData();
        }

        if ($year === 'all') {
            return $this->getYearlyClaimTrend();
        }

        $year = $year ?? date('Y');
        $claims = CustomerClaim::withoutGlobalScope('plant')
            ->where('year', $year)
            ->orderBy('month', 'asc')
            ->get();

        $jakartaPlantId = Plant::resolveId('jakarta');
        $karawangPlantId = Plant::resolveId('karawang');
        $totalPlantId = Plant::resolveId('total');

        $labels = [];
        $jakartaPpm = [];
        $karawangPpm = [];
        $jakartaClaims = [];
        $karawangClaims = [];
        $combinedTotal = [];
        $targets = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = \Carbon\Carbon::createFromDate($year, $m, 1)->format('M');
            $jkt = $claims->where('month', $m)->where('plant_id', $jakartaPlantId)->first();
            $krw = $claims->where('month', $m)->where('plant_id', $karawangPlantId)->first();
            $totalData = $claims->where('month', $m)->where('plant_id', $totalPlantId)->first();

            // Get target from any record in that month, or default to 0
            $target = ($jkt ? $jkt->target_value : ($krw ? $krw->target_value : 0));

            $jakartaPpm[] = (float) ($jkt->ppm_value ?? 0);
            $karawangPpm[] = (float) ($krw->ppm_value ?? 0);
            $jakartaClaims[] = (int) ($jkt->total_claims ?? 0);
            $karawangClaims[] = (int) ($krw->total_claims ?? 0);
            $combinedTotal[] = (int) ($totalData->total_claims ?? 0);
            $targets[] = (float) $target;
        }

        return [
            'year' => $year,
            'labels' => $labels,
            'jakarta' => $jakartaPpm,
            'karawang' => $karawangPpm,
            'jakarta_claims' => $jakartaClaims,
            'karawang_claims' => $karawangClaims,
            'combined_total' => $combinedTotal,
            'target' => $targets,
            'is_yearly' => false
        ];
    }

    /**
     * Get yearly average trend for customer claims
     */
    private function getYearlyClaimTrend()
    {
        // Get last 5 years
        $currentYear = (int) date('Y');
        $years = range($currentYear - 4, $currentYear);

        $jakartaPlantId = Plant::where('code', 'jakarta')->value('id');
        $karawangPlantId = Plant::where('code', 'karawang')->value('id');
        $totalPlantId = Plant::where('code', 'total')->value('id');

        $labels = [];
        $jakartaPpm = [];
        $karawangPpm = [];
        $jakartaClaims = [];
        $karawangClaims = [];
        $combinedTotal = [];
        $targets = [];

        foreach ($years as $year) {
            $labels[] = (string) $year;

            // Jakarta average for the year
            $jktData = CustomerClaim::withoutGlobalScope('plant')
                ->where('plant_id', $jakartaPlantId)
                ->where('year', $year)
                ->selectRaw('AVG(ppm_value) as avg_ppm, AVG(target_value) as avg_target, SUM(total_claims) as sum_claims')
                ->first();

            $jakartaPpm[] = $jktData->avg_ppm ? round($jktData->avg_ppm, 2) : 0;
            $jakartaClaims[] = (int) ($jktData->sum_claims ?? 0);

            // Karawang average for the year
            $krwData = CustomerClaim::withoutGlobalScope('plant')
                ->where('plant_id', $karawangPlantId)
                ->where('year', $year)
                ->selectRaw('AVG(ppm_value) as avg_ppm, AVG(target_value) as avg_target, SUM(total_claims) as sum_claims')
                ->first();

            $karawangPpm[] = $krwData->avg_ppm ? round($krwData->avg_ppm, 2) : 0;
            $karawangClaims[] = (int) ($krwData->sum_claims ?? 0);

            // Total claims from plant 'total' (Month 0 for yearly summary)
            $totalYearlyData = CustomerClaim::withoutGlobalScope('plant')
                ->where('plant_id', $totalPlantId)
                ->where('year', $year)
                ->where('month', 0)
                ->first();

            $combinedTotal[] = (float) ($totalYearlyData->total_claims ?? 0);

            // Use average target between plants or from one if other is missing
            $target = 0;
            if ($jktData->avg_target && $krwData->avg_target) {
                $target = ($jktData->avg_target + $krwData->avg_target) / 2;
            } else {
                $target = $jktData->avg_target ?: ($krwData->avg_target ?: 0);
            }
            $targets[] = round($target, 2);
        }

        return [
            'year' => 'all',
            'labels' => $labels,
            'jakarta' => $jakartaPpm,
            'karawang' => $karawangPpm,
            'jakarta_claims' => $jakartaClaims,
            'karawang_claims' => $karawangClaims,
            'combined_total' => $combinedTotal,
            'target' => $targets,
            'is_yearly' => true
        ];
    }

    /**
     * Get combined historical (yearly) and current (monthly) data.
     */
    public function getCombinedClaimData()
    {
        $currentYear = (int) date('Y');
        $monthlyYear = $currentYear;

        // Smart detect: If current year is empty and it's early (Jan-Mar), 
        // use previous year for the monthly section
        $hasCurrentYearData = CustomerClaim::withoutGlobalScope('plant')
            ->where('year', $currentYear)
            ->exists();

        if (!$hasCurrentYearData && date('n') <= 3) {
            $hasPrevYearData = CustomerClaim::withoutGlobalScope('plant')
                ->where('year', $currentYear - 1)
                ->exists();
            if ($hasPrevYearData) {
                $monthlyYear = $currentYear - 1;
            }
        }

        $historicalYears = range(2022, $monthlyYear - 1);

        $jakartaPlantId = Plant::where('code', 'jakarta')->value('id');
        $karawangPlantId = Plant::where('code', 'karawang')->value('id');
        $totalPlantId = Plant::where('code', 'total')->value('id');

        $labels = [];
        $jakartaPpm = [];
        $karawangPpm = [];
        $jakartaClaims = [];
        $karawangClaims = [];
        $combinedTotal = [];
        $targets = [];

        // 1. Get Historical Yearly Data (Month = 0)
        foreach ($historicalYears as $year) {
            $labels[] = (string) $year;

            $jkt = CustomerClaim::withoutGlobalScope('plant')
                ->where('year', $year)
                ->where('month', 0)
                ->where('plant_id', $jakartaPlantId)
                ->first();

            $krw = CustomerClaim::withoutGlobalScope('plant')
                ->where('year', $year)
                ->where('month', 0)
                ->where('plant_id', $karawangPlantId)
                ->first();

            $totalData = CustomerClaim::withoutGlobalScope('plant')
                ->where('year', $year)
                ->where('month', 0)
                ->where('plant_id', $totalPlantId)
                ->first();

            $jakartaPpm[] = (float) ($jkt->ppm_value ?? 0);
            $karawangPpm[] = (float) ($krw->ppm_value ?? 0);
            $jakartaClaims[] = (int) ($jkt->total_claims ?? 0);
            $karawangClaims[] = (int) ($krw->total_claims ?? 0);
            $combinedTotal[] = (float) ($totalData->total_claims ?? 0);
            $targets[] = (float) ($jkt ? $jkt->target_value : ($krw ? $krw->target_value : 0));
        }

        // 2. Get Current Year Monthly Data (Month 1-12)
        $monthlyYearClaims = CustomerClaim::withoutGlobalScope('plant')
            ->where('year', $monthlyYear)
            ->where('month', '>', 0)
            ->get();

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = \Carbon\Carbon::createFromDate($monthlyYear, $m, 1)->format('M');

            $jkt = $monthlyYearClaims->where('month', $m)->where('plant_id', $jakartaPlantId)->first();
            $krw = $monthlyYearClaims->where('month', $m)->where('plant_id', $karawangPlantId)->first();
            $totalData = $monthlyYearClaims->where('month', $m)->where('plant_id', $totalPlantId)->first();

            $jakartaPpm[] = (float) ($jkt->ppm_value ?? 0);
            $karawangPpm[] = (float) ($krw->ppm_value ?? 0);
            $jakartaClaims[] = (int) ($jkt->total_claims ?? 0);
            $karawangClaims[] = (int) ($krw->total_claims ?? 0);
            $combinedTotal[] = (float) ($totalData->total_claims ?? 0);
            $targets[] = (float) ($jkt ? $jkt->target_value : ($krw ? $krw->target_value : 0));
        }

        return [
            'year' => 'combined',
            'active_year' => $monthlyYear,
            'labels' => $labels,
            'jakarta' => $jakartaPpm,
            'karawang' => $karawangPpm,
            'jakarta_claims' => $jakartaClaims,
            'karawang_claims' => $karawangClaims,
            'combined_total' => $combinedTotal,
            'target' => $targets,
            'is_yearly' => false // Using monthly-style rendering but with custom labels
        ];
    }

    /**
     * Get Claim Frequency Data from CustomerClaimRecord (list claim)
     * Counts how many claim records per month per plant
     *
     * @param int|null $year
     * @return array
     */
    public function getClaimFrequencyData($year = null): array
    {
        $year = $year ?? (int) date('Y');

        $jakartaPlantId = Plant::resolveId('jakarta');
        $karawangPlantId = Plant::resolveId('karawang');

        // Query claim records grouped by month and plant
        $records = CustomerClaimRecord::withoutGlobalScope('plant')
            ->whereYear('tanggal_claim', $year)
            ->selectRaw('MONTH(tanggal_claim) as month, plant_id, COUNT(*) as total')
            ->groupBy('month', 'plant_id')
            ->get();

        $labels = [];
        $jakartaCounts = [];
        $karawangCounts = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = \Carbon\Carbon::createFromDate($year, $m, 1)->format('M');

            $jkt = $records->where('month', $m)->where('plant_id', $jakartaPlantId)->first();
            $krw = $records->where('month', $m)->where('plant_id', $karawangPlantId)->first();

            $jakartaCounts[] = (int) ($jkt->total ?? 0);
            $karawangCounts[] = (int) ($krw->total ?? 0);
        }

        return [
            'year' => $year,
            'labels' => $labels,
            'jakarta' => $jakartaCounts,
            'karawang' => $karawangCounts,
        ];
    }

    /**
     * Get Daily NG Rate Data for Spline Charts
     */
    public function getNgRateData(): array
    {
        return Cache::remember('dashboard_ng_rate_data_30d', now()->addDays(1), function () {
            $days = 30;
            $endDate = now()->endOfDay();
            $startDate = now()->subDays($days - 1)->startOfDay();

            $dates = [];
            for ($i = 0; $i < $days; $i++) {
                $dates[] = now()->subDays($days - 1 - $i)->format('Y-m-d');
            }

            $jakartaPlantId = Plant::resolveId('jakarta');
            $karawangPlantId = Plant::resolveId('karawang');

            return [
                'labels' => $dates,
                'jakarta' => $this->getPlantNgRate($jakartaPlantId, $startDate, $endDate, $dates, ['sub_assy', 'in_process', 'fpa', 'painting']),
                'karawang' => $this->getPlantNgRate($karawangPlantId, $startDate, $endDate, $dates, ['sub_assy', 'in_process', 'fpa', 'cross_cut_plating', 'cross_cut_painting', 'double_tape', 'plating', 'painting']),
            ];
        });
    }

    private function getPlantNgRate($plantId, $start, $end, $dates, $types): array
    {
        $result = [];
        foreach ($types as $type) {
            $data = [];
            $records = collect();

            if ($type === 'sub_assy') {
                $saRecords = SubAssyChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');

                $sortirRecords = SortirChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->where('source_type', 'sub_assy')
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(COALESCE(total_qty, sampling_qty, 0)) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');

                $allDates = $saRecords->keys()->merge($sortirRecords->keys())->unique();
                $records = collect();
                foreach ($allDates as $gDate) {
                    $sa = $saRecords->get($gDate);
                    $so = $sortirRecords->get($gDate);
                    $ng = ($sa ? $sa->ng : 0) + ($so ? $so->ng : 0);
                    $tot = ($sa ? $sa->total : 0) + ($so ? $so->total : 0);
                    $records->put($gDate, (object)['group_date' => $gDate, 'ng' => $ng, 'total' => $tot]);
                }
            } elseif ($type === 'in_process') {
                $records = InProcessChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'fpa') {
                $records = FirstPieceApproval::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'cross_cut_plating') {
                $records = CrossCutChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('production_datetime', [$start, $end])
                    ->selectRaw('DATE(production_datetime) as group_date, SUM(total_ng) as ng, SUM(sampling_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'cross_cut_painting') {
                $records = CrossCutPaintingChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('production_datetime', [$start, $end])
                    ->selectRaw('DATE(production_datetime) as group_date, SUM(total_ng) as ng, SUM(sampling_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'sortir') {
                $records = SortirChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(sampling_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'double_tape') {
                $records = DoubleTapeChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'plating') {
                $records = PlatingChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            } elseif ($type === 'painting') {
                $records = \App\Models\PaintingChecksheet::withoutGlobalScope('plant')
                    ->where('plant_id', $plantId)
                    ->whereBetween('date', [$start, $end])
                    ->selectRaw('DATE(date) as group_date, SUM(total_ng) as ng, SUM(total_qty) as total')
                    ->groupBy('group_date')
                    ->get()
                    ->keyBy('group_date');
            }

            foreach ($dates as $date) {
                $rec = $records->get($date);
                if ($rec && $rec->total > 0) {
                    $data[] = round(($rec->ng / $rec->total) * 100, 2);
                } else {
                    $data[] = 0;
                }
            }
            $result[$type] = $data;
        }

        return $result;
    }
}
