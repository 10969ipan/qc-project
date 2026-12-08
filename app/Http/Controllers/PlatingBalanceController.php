<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Http\Requests\StorePlatingBalanceRequest;
use App\Models\Plant;
use App\Services\PlatingBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatingBalanceController extends Controller
{
    public function __construct(
        private readonly PlatingBalanceService $balanceService
    ) {
    }

    private function resolveKarawangPlantId(): string
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            $plant = $user->plant;
            if (!$plant || strtolower($plant->code) !== 'karawang') {
                abort(403, 'Akses terbatas untuk Plant Karawang saja.');
            }
        }

        return (string) Plant::resolveId('karawang');
    }

    private function canManageBalance(): bool
    {
        return PlatingBalanceService::canManageBalance(auth()->user());
    }

    private function canEditBalanceQty(): bool
    {
        return PlatingBalanceService::canEditBalanceQty(auth()->user());
    }

    public function getOpenByItem(Request $request): JsonResponse
    {
        $plantId = $this->resolveKarawangPlantId();
        $itemId = trim((string) $request->query('item_id', ''));

        if ($itemId === '') {
            return response()->json(['balances' => []]);
        }

        $balances = $this->balanceService->getOpenBalancesForItem($plantId, $itemId)
            ->map(fn ($b) => [
                'id' => (int) $b->id,
                'item_id' => (string) $b->item_id,
                'source_checksheet_id' => $b->source_checksheet_id ? (int) $b->source_checksheet_id : null,
                'plating_date' => $b->plating_date ? $b->plating_date->format('Y-m-d') : '',
                'display_date' => $b->plating_date ? $b->plating_date->format('d/m/Y') : '-',
                'plating_shift' => (string) $b->plating_shift,
                'no_lot' => (string) $b->no_lot,
                'qty_awal_sisa' => (int) $b->qty_awal_sisa,
                'qty_sisa' => (int) $b->qty_sisa,
            ])
            ->values();

        return response()->json([
            'balances' => $balances,
        ]);
    }

    public function indexOpen(Request $request): JsonResponse
    {
        $plantId = $this->resolveKarawangPlantId();
        $perPage = max(10, min(100, (int) $request->query('per_page', 10)));
        $search = $request->query('search');
        $allBalances = $this->balanceService->getAllOpenBalances($plantId, is_string($search) ? $search : null);
        $total = $allBalances->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $offset = ($page - 1) * $perPage;

        $balances = $allBalances->slice($offset, $perPage)
            ->map(fn ($b) => [
                'id' => (int) $b->id,
                'item_id' => (string) $b->item_id,
                'item_name' => $b->item?->name ?? '-',
                'part_number' => $b->item?->part_number ?? '-',
                'customer' => $b->item?->customer ?? '-',
                'plating_date' => $b->plating_date ? $b->plating_date->format('d/m/Y') : '-',
                'plating_shift' => (string) $b->plating_shift,
                'no_lot' => (string) $b->no_lot,
                'qty_awal_sisa' => (int) $b->qty_awal_sisa,
                'qty_sisa' => (int) $b->qty_sisa,
                'is_manual' => $b->source_checksheet_id === null,
                'updated_at' => $b->updated_at ? $b->updated_at->format('d/m/Y H:i') : '-',
                'remarks' => filled($b->remarks) ? $b->remarks : '-',
            ])
            ->values();

        return response()->json([
            'success' => true,
            'balances' => $balances,
            'can_manage' => $this->canManageBalance(),
            'can_edit_qty' => $this->canEditBalanceQty(),
            'current_page' => $page,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => $total > 0 ? $offset + $balances->count() : 0,
            'total' => $total,
        ]);
    }

    public function storeManual(StorePlatingBalanceRequest $request): JsonResponse
    {
        $plantId = $this->resolveKarawangPlantId();

        try {
            $balance = $this->balanceService->createManualBalance($request->validated(), $plantId);
            ActivityLogger::log(
                'created',
                $balance,
                "Menambahkan saldo awal Balance Part Plating manual Lot {$balance->no_lot} ({$balance->qty_sisa} pcs)"
            );

            return response()->json([
                'success' => true,
                'message' => "Saldo Balance Part Lot {$balance->no_lot} ({$balance->qty_sisa} pcs) berhasil ditambahkan.",
                'balance' => [
                    'id' => (int) $balance->id,
                    'no_lot' => (string) $balance->no_lot,
                    'qty_sisa' => (int) $balance->qty_sisa,
                ],
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function updateOrVoid(Request $request, int $id): JsonResponse
    {
        $plantId = $this->resolveKarawangPlantId();
        $action = strtolower(trim((string) $request->input('action', 'adjust')));
        if ($action === 'void') {
            abort_unless($this->canManageBalance(), 403, 'Hanya Karu/Kashift QC ke atas yang dapat melakukan void saldo part sisa.');
        } else {
            abort_unless($this->canEditBalanceQty(), 403, 'Anda tidak memiliki akses untuk mengubah Balance Qty.');
        }

        $validated = $request->validate([
            'action' => 'required|in:adjust,void',
            'qty_sisa' => 'required_if:action,adjust|nullable|integer|min:0|max:1000000',
            'remarks' => 'required_if:action,adjust|nullable|string|min:3|max:255',
        ], [
            'remarks.required_if' => 'Alasan perubahan Balance Qty wajib diisi.',
            'remarks.min' => 'Alasan perubahan minimal 3 karakter.',
        ]);

        try {
            $result = $this->balanceService->adjustOrVoidBalance($id, $validated, $plantId);
            $noLot = $result['no_lot'] ?? '-';
            $reason = trim((string) ($validated['remarks'] ?? ''));
            $reasonSuffix = $reason !== '' ? " — {$reason}" : '';
            ActivityLogger::log(
                $result['deleted'] ? 'deleted' : 'updated',
                $result['balance'],
                $result['deleted']
                    ? "Menghapus saldo Balance Part Plating Lot {$noLot} (qty 0){$reasonSuffix}"
                    : "Koreksi saldo Balance Part Plating Lot {$noLot}{$reasonSuffix}"
            );

            $message = $result['deleted']
                ? "Saldo Balance Part Lot {$noLot} berhasil dihapus."
                : ($validated['action'] === 'void'
                    ? 'Saldo Balance Part berhasil di-void.'
                    : 'Saldo Balance Part berhasil diperbarui.');

            return response()->json([
                'success' => true,
                'deleted' => (bool) $result['deleted'],
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function printView()
    {
        $plantId = $this->resolveKarawangPlantId();
        $balances = $this->balanceService->getAllOpenBalances($plantId);
        $totalSisa = (int) $balances->sum('qty_sisa');

        return view('plating.balance_print', compact('balances', 'totalSisa'));
    }

    public function logs(Request $request): JsonResponse
    {
        $plantId = $this->resolveKarawangPlantId();
        $paginated = $this->balanceService->getBalanceLogs($plantId, $request->only(['action_type', 'search', 'per_page']));

        $logs = collect($paginated->items())->map(fn ($log) => [
            'id' => $log->id,
            'created_at' => $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-',
            'user_name' => $log->user_name ?? 'System',
            'item_name' => $log->item_name ?? '-',
            'part_number' => $log->part_number ?? '-',
            'plating_date' => $log->plating_date ? $log->plating_date->format('d/m/Y') : '-',
            'plating_shift' => $log->plating_shift ?? '-',
            'no_lot' => $log->no_lot ?? '-',
            'action_type' => $log->action_type,
            'qty_before' => number_format($log->qty_before),
            'qty_change_raw' => $log->qty_change,
            'qty_change' => ($log->qty_change > 0 ? '+' : '') . number_format($log->qty_change),
            'qty_after' => number_format($log->qty_after),
            'description' => $log->description ?? '-',
        ]);

        return response()->json([
            'success' => true,
            'logs' => $logs,
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'from' => $paginated->firstItem() ?? 0,
            'to' => $paginated->lastItem() ?? 0,
            'total' => $paginated->total(),
        ]);
    }
}
