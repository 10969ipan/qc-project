<?php

namespace App\Services;

use App\Models\Item;
use App\Models\PlatingBalanceUsage;
use App\Models\PlatingChecksheet;
use App\Models\PlatingPartBalance;
use App\Models\PlatingPartBalanceLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlatingBalanceService
{
    public const MANAGE_ROLES = [
        'admin',
        'karu_qc',
        'kashift',
        'kashift_qc',
        'kashift_plating',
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

    public static function canManageBalance(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $role = strtolower(trim((string) ($user->role ?? '')));
        return in_array($role, self::MANAGE_ROLES, true);
    }

    public static function canEditBalanceQty(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $role = strtolower(trim((string) ($user->role ?? '')));
        return $role === 'inspector' || in_array($role, self::MANAGE_ROLES, true);
    }

    public function getOpenBalancesForItem(string $plantId, string $itemId): Collection
    {
        return PlatingPartBalance::withoutGlobalScope('plant')
            ->where('plant_id', $plantId)
            ->where('item_id', $itemId)
            ->where('status', 'OPEN')
            ->where('qty_sisa', '>', 0)
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(1)
            ->get([
                'id',
                'item_id',
                'source_checksheet_id',
                'plating_date',
                'plating_shift',
                'no_lot',
                'qty_awal_sisa',
                'qty_sisa',
                'status',
                'updated_at',
            ]);
    }

    public function getAllOpenBalances(string $plantId, ?string $search = null): Collection
    {
        $balances = PlatingPartBalance::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number', 'customer')])
            ->where('plant_id', $plantId)
            ->where('status', 'OPEN')
            ->where('qty_sisa', '>', 0)
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->get([
                'id',
                'plant_id',
                'item_id',
                'source_checksheet_id',
                'plating_date',
                'plating_shift',
                'no_lot',
                'qty_awal_sisa',
                'qty_sisa',
                'status',
                'remarks',
                'updated_at',
            ])
            ->unique('item_id')
            ->values();

        $needle = mb_strtolower(trim((string) ($search ?? '')));
        if ($needle !== '') {
            $balances = $balances->filter(function (PlatingPartBalance $b) use ($needle) {
                $haystacks = [
                    $b->item?->name ?? '',
                    $b->item?->part_number ?? '',
                    $b->item?->customer ?? '',
                    $b->no_lot ?? '',
                    $b->remarks ?? '',
                ];
                foreach ($haystacks as $val) {
                    if ($val !== '' && str_contains(mb_strtolower((string) $val), $needle)) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        return $balances;
    }

    public function createManualBalance(array $data, string $plantId): PlatingPartBalance
    {
        return DB::transaction(function () use ($data, $plantId) {
            $item = Item::withoutGlobalScope('plant')
                ->with('category:id,name')
                ->where('id', $data['item_id'])
                ->where(function ($q) use ($plantId) {
                    $q->where('plant_id', $plantId)->orWhereNull('plant_id');
                })
                ->first();

            if (!$item) {
                throw new \RuntimeException('Item Part tidak ditemukan untuk Plant Karawang.');
            }

            if ($item->category && strtolower(trim((string) $item->category->name)) !== 'plating') {
                throw new \RuntimeException('Item Part yang dipilih bukan kategori Plating.');
            }

            $normDate = Carbon::parse($data['plating_date'])->format('Y-m-d');
            $shift = trim((string) $data['plating_shift']);
            $noLot = trim((string) $data['no_lot']);
            $qtySisa = (int) $data['qty_sisa'];
            $remarks = trim((string) ($data['remarks'] ?? ''));

            $existingOpen = PlatingPartBalance::withoutGlobalScope('plant')
                ->where('plant_id', $plantId)
                ->where('item_id', $item->id)
                ->where('plating_date', $normDate)
                ->where('plating_shift', $shift)
                ->where('no_lot', $noLot)
                ->where('status', 'OPEN')
                ->where('qty_sisa', '>', 0)
                ->lockForUpdate()
                ->first();

            if ($existingOpen) {
                throw new \RuntimeException("Saldo OPEN untuk Item ini pada Lot {$noLot} ({$normDate} • Shift {$shift}) sudah ada ({$existingOpen->qty_sisa} pcs). Silakan koreksi langsung pada kolom Balance Qty.");
            }

            $existingChecksheet = PlatingChecksheet::withoutGlobalScope('plant')
                ->where('plant_id', $plantId)
                ->where('item_id', $item->id)
                ->where('plating_date', $normDate)
                ->where('plating_shift', $shift)
                ->where('no_lot', $noLot)
                ->whereNull('qrcode')
                ->exists();

            if ($existingChecksheet) {
                throw new \RuntimeException("Data Checksheet Plating untuk Item ini pada Lot {$noLot} ({$normDate} • Shift {$shift}) sudah tercatat di sistem. Silakan isi Qty Balance Part melalui tombol Edit pada baris Checksheet tersebut agar tetap terhubung ke Lot Traceability.");
            }

            $balance = PlatingPartBalance::create([
                'plant_id' => $plantId,
                'item_id' => $item->id,
                'source_checksheet_id' => null,
                'plating_date' => $normDate,
                'plating_shift' => $shift,
                'no_lot' => $noLot,
                'qty_awal_sisa' => $qtySisa,
                'qty_sisa' => $qtySisa,
                'status' => 'OPEN',
                'remarks' => $remarks !== '' ? $remarks : 'Saldo awal / sisa fisik manual',
                'created_by' => auth()->id(),
            ]);

            $this->closeSupersededOpenBalances(
                $plantId,
                (string) $item->id,
                (int) $balance->id,
                "Digantikan oleh Input Manual terbaru Lot {$noLot} ({$qtySisa} pcs)",
                $item
            );

            PlatingPartBalanceLog::insert([
                PlatingPartBalanceLog::buildLogRow(
                    $balance,
                    'IN_MANUAL',
                    0,
                    $qtySisa,
                    $qtySisa,
                    "Input manual saldo awal/sisa fisik Lot {$noLot} ({$qtySisa} pcs)" . ($remarks !== '' ? " — {$remarks}" : ''),
                    $item
                ),
            ]);

            return $balance->load(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number', 'customer')]);
        });
    }

    public function adjustOrVoidBalance(int $id, array $data, string $plantId): array
    {
        return DB::transaction(function () use ($id, $data, $plantId) {
            $balance = PlatingPartBalance::withoutGlobalScope('plant')
                ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number')])
                ->where('plant_id', $plantId)
                ->lockForUpdate()
                ->findOrFail($id);

            $qtyBefore = $balance->qty_sisa;
            $noLot = $balance->no_lot;
            $action = strtolower((string) ($data['action'] ?? 'adjust'));
            $reason = trim((string) ($data['remarks'] ?? ''));

            if ($action === 'void') {
                if ($balance->usages()->exists()) {
                    throw new \RuntimeException('Saldo lot ini sudah pernah digabungkan ke Lot Baru sehingga tidak dapat di-void.');
                }

                $balance->qty_sisa = 0;
                $balance->status = 'VOID';
                $balance->remarks = $data['remarks'] ?? 'Dibatalkan manual';
                $balance->save();

                $this->closeSupersededOpenBalances(
                    $plantId,
                    (string) $balance->item_id,
                    (int) $balance->id,
                    "Ditutup otomatis karena saldo terbaru Lot {$noLot} di-void",
                    $balance->item
                );

                PlatingPartBalanceLog::insert([
                    PlatingPartBalanceLog::buildLogRow(
                        $balance,
                        'VOID',
                        $qtyBefore,
                        -$qtyBefore,
                        0,
                        'Void saldo Balance Part: ' . ($balance->remarks ?: '-'),
                        $balance->item
                    ),
                ]);

                return ['deleted' => false, 'no_lot' => $noLot, 'balance' => $balance];
            }

            $newSisa = (int) $data['qty_sisa'];
            $usedSoFar = max(0, $balance->qty_awal_sisa - $qtyBefore);
            $diff = $newSisa - $qtyBefore;

            if ($newSisa === 0 && !$balance->usages()->exists()) {
                $itemId = (string) $balance->item_id;
                $itemModel = $balance->item;
                $deletedId = (int) $balance->id;

                $this->closeSupersededOpenBalances(
                    $plantId,
                    $itemId,
                    $deletedId,
                    "Ditutup otomatis karena saldo terbaru Lot {$noLot} dihapus (qty 0)",
                    $itemModel
                );

                PlatingPartBalanceLog::insert([
                    PlatingPartBalanceLog::buildLogRow(
                        $balance,
                        'VOID',
                        $qtyBefore,
                        -$qtyBefore,
                        0,
                        "Hapus saldo Balance Part lot {$noLot} (qty diubah menjadi 0)" . ($reason !== '' ? " — {$reason}" : ''),
                        $itemModel
                    ),
                ]);

                if ($balance->source_checksheet_id) {
                    PlatingChecksheet::withoutGlobalScope('plant')
                        ->where('id', $balance->source_checksheet_id)
                        ->update(['qty_leftover_out' => 0]);
                }

                $balance->delete();

                return ['deleted' => true, 'no_lot' => $noLot, 'balance' => null];
            }

            $newAwalSisa = $usedSoFar + $newSisa;

            $balance->qty_sisa = $newSisa;
            $balance->qty_awal_sisa = $newAwalSisa;
            $balance->status = $newSisa <= 0 ? 'COMPLETED' : 'OPEN';
            $balance->remarks = null;
            $balance->save();

            if ($balance->source_checksheet_id) {
                PlatingChecksheet::withoutGlobalScope('plant')
                    ->where('id', $balance->source_checksheet_id)
                    ->update(['qty_leftover_out' => $balance->qty_awal_sisa]);
            }

            $this->closeSupersededOpenBalances(
                $plantId,
                (string) $balance->item_id,
                (int) $balance->id,
                $newSisa === 0
                    ? "Ditutup otomatis karena saldo terbaru Lot {$noLot} diubah menjadi 0 pcs"
                    : "Digantikan oleh koreksi saldo terbaru Lot {$noLot} ({$newSisa} pcs)",
                $balance->item
            );

            PlatingPartBalanceLog::insert([
                PlatingPartBalanceLog::buildLogRow(
                    $balance,
                    'ADJUST_MANUAL',
                    $qtyBefore,
                    $diff,
                    $newSisa,
                    ($newSisa === 0
                        ? "Tutup saldo Balance Part lot {$noLot} ({$qtyBefore} -> 0 pcs)"
                        : "Koreksi inline saldo Balance Part lot {$noLot} ({$qtyBefore} -> {$newSisa} pcs)")
                    . ($reason !== '' ? " — {$reason}" : ''),
                    $balance->item
                ),
            ]);

            return ['deleted' => $newSisa === 0, 'no_lot' => $noLot, 'balance' => $balance];
        });
    }

    public function getBalanceLogs(string $plantId, array $filters)
    {
        $query = PlatingPartBalanceLog::query()
            ->where('plant_id', $plantId)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if (!empty($filters['action_type'])) {
            $query->where('action_type', strtoupper($filters['action_type']));
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('part_number', 'like', "%{$search}%")
                    ->orWhere('no_lot', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query->paginate(10);
    }

    /**
     * Potong saldo lot sisa secara atomik menggunakan ordered pessimistic lock.
     */
    public function consumeBalances(PlatingChecksheet $targetChecksheet, array $usages, string $plantId): int
    {
        $normalized = $this->normalizeUsagesInput($usages);
        if (empty($normalized)) {
            return 0;
        }

        $balanceIds = array_keys($normalized);
        sort($balanceIds);

        $balances = PlatingPartBalance::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number')])
            ->whereIn('id', $balanceIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $targetDate = $targetChecksheet->plating_date ? $targetChecksheet->plating_date->format('Y-m-d') : '';
        $targetShift = trim((string) ($targetChecksheet->plating_shift ?? ''));
        $targetLot = trim((string) ($targetChecksheet->no_lot ?? ''));

        $usageRows = [];
        $logRows = [];
        $totalUsed = 0;
        $now = now();
        $userId = auth()->id();

        foreach ($normalized as $balanceId => $qtyUsed) {
            $balance = $balances->get($balanceId);
            if (!$balance || (string) $balance->plant_id !== (string) $plantId) {
                throw new \RuntimeException("Saldo part sisa (#{$balanceId}) tidak ditemukan untuk plant ini.");
            }
            if ((string) $balance->item_id !== (string) $targetChecksheet->item_id) {
                throw new \RuntimeException("Saldo lot {$balance->no_lot} tidak sesuai dengan Item Part yang dipilih.");
            }
            if ($balance->status !== 'OPEN' || $balance->qty_sisa <= 0) {
                throw new \RuntimeException("Saldo part sisa lot {$balance->no_lot} sudah tidak tersedia (tersisa {$balance->qty_sisa} pcs). Silakan periksa kembali saldo terbaru.");
            }
            if ($qtyUsed !== (int) $balance->qty_sisa) {
                throw new \RuntimeException("Sesuai aturan FIFO, saldo Balance Part lot {$balance->no_lot} ({$balance->qty_sisa} pcs) wajib digabung penuh dan tidak boleh diambil sebagian (diminta {$qtyUsed} pcs).");
            }

            $srcDate = $balance->plating_date ? $balance->plating_date->format('Y-m-d') : '';
            $srcShift = trim((string) $balance->plating_shift);
            $srcLot = trim((string) $balance->no_lot);

            if ($srcDate === $targetDate && $srcShift === $targetShift && $srcLot === $targetLot) {
                throw new \RuntimeException("Lot {$srcLot} tidak dapat digabungkan dengan lot yang sama. Gunakan fitur Lanjutkan Lot.");
            }

            $qtyBefore = $balance->qty_sisa;
            $qtyAfter = $qtyBefore - $qtyUsed;

            $balance->qty_sisa = $qtyAfter;
            $balance->status = $qtyAfter <= 0 ? 'COMPLETED' : 'OPEN';
            $balance->save();

            $usageRows[] = [
                'balance_id' => $balance->id,
                'source_checksheet_id' => $balance->source_checksheet_id,
                'source_no_lot' => $srcLot,
                'source_plating_date' => $srcDate,
                'source_plating_shift' => $srcShift,
                'target_checksheet_id' => $targetChecksheet->id,
                'qty_used' => $qtyUsed,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $logRows[] = PlatingPartBalanceLog::buildLogRow(
                $balance,
                'OUT_USED',
                $qtyBefore,
                -$qtyUsed,
                $qtyAfter,
                "Digabungkan {$qtyUsed} pcs ke Lot Baru {$targetLot} ({$targetDate} • Shift {$targetShift})",
                $balance->item
            );

            $totalUsed += $qtyUsed;
        }

        PlatingBalanceUsage::insert($usageRows);
        PlatingPartBalanceLog::insert($logRows);

        return $totalUsed;
    }

    /**
     * Simpan output part sisa dari checksheet ke saldo OPEN (1-to-1 per source_checksheet_id).
     */
    public function recordLeftoverOutput(PlatingChecksheet $sourceChecksheet, int $qtyLeftoverOut, string $plantId): ?PlatingPartBalance
    {
        if ($qtyLeftoverOut <= 0 || !$sourceChecksheet->plating_date || empty($sourceChecksheet->no_lot)) {
            return null;
        }

        $normDate = $sourceChecksheet->plating_date->format('Y-m-d');
        $shift = trim((string) $sourceChecksheet->plating_shift);
        $noLot = trim((string) $sourceChecksheet->no_lot);
        $item = $sourceChecksheet->item ?: Item::withoutGlobalScope('plant')->find($sourceChecksheet->item_id);

        $existing = PlatingPartBalance::withoutGlobalScope('plant')
            ->where('source_checksheet_id', $sourceChecksheet->id)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            $qtyBefore = $existing->qty_sisa;
            $existing->qty_awal_sisa += $qtyLeftoverOut;
            $existing->qty_sisa += $qtyLeftoverOut;
            $existing->status = 'OPEN';
            $existing->remarks = null;
            $existing->save();

            $this->closeSupersededOpenBalances(
                $plantId,
                (string) $sourceChecksheet->item_id,
                (int) $existing->id,
                "Digantikan oleh saldo terbaru Checksheet #{$sourceChecksheet->id} Lot {$noLot} ({$existing->qty_sisa} pcs)",
                $item
            );

            PlatingPartBalanceLog::insert([
                PlatingPartBalanceLog::buildLogRow(
                    $existing,
                    'IN_CHECK',
                    $qtyBefore,
                    $qtyLeftoverOut,
                    $existing->qty_sisa,
                    "Tambahan part sisa dari Checksheet #{$sourceChecksheet->id} (+{$qtyLeftoverOut} pcs)",
                    $item
                ),
            ]);

            return $existing;
        }

        $balance = PlatingPartBalance::create([
            'plant_id' => $plantId,
            'item_id' => $sourceChecksheet->item_id,
            'source_checksheet_id' => $sourceChecksheet->id,
            'plating_date' => $normDate,
            'plating_shift' => $shift,
            'no_lot' => $noLot,
            'injection_date' => $sourceChecksheet->injection_date ? $sourceChecksheet->injection_date->format('Y-m-d') : null,
            'injection_shift' => $sourceChecksheet->injection_shift,
            'qty_awal_sisa' => $qtyLeftoverOut,
            'qty_sisa' => $qtyLeftoverOut,
            'status' => 'OPEN',
            'created_by' => auth()->id(),
        ]);

        $this->closeSupersededOpenBalances(
            $plantId,
            (string) $sourceChecksheet->item_id,
            (int) $balance->id,
            "Digantikan oleh saldo terbaru Checksheet #{$sourceChecksheet->id} Lot {$noLot} ({$qtyLeftoverOut} pcs)",
            $item
        );

        PlatingPartBalanceLog::insert([
            PlatingPartBalanceLog::buildLogRow(
                $balance,
                'IN_CHECK',
                0,
                $qtyLeftoverOut,
                $qtyLeftoverOut,
                "Part sisa disimpan dari Checksheet #{$sourceChecksheet->id} Lot {$noLot} ({$qtyLeftoverOut} pcs)",
                $item
            ),
        ]);

        return $balance;
    }

    /**
     * Sinkronisasi perubahan saldo & identitas lot saat edit checksheet (delta adjustment).
     */
    public function syncOnUpdate(PlatingChecksheet $checksheet, int $oldLeftoverOut, int $newLeftoverOut, ?array $newUsages, string $plantId): void
    {
        if ($newUsages !== null) {
            $this->restoreUsagesForChecksheet($checksheet, 'Koreksi edit checksheet');
            $qtyFromBalance = $this->consumeBalances($checksheet, $newUsages, $plantId);
            $checksheet->qty_from_balance = $qtyFromBalance;
        }

        $balance = PlatingPartBalance::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number')])
            ->where('source_checksheet_id', $checksheet->id)
            ->lockForUpdate()
            ->first();

        $deltaOut = $newLeftoverOut - $oldLeftoverOut;

        if ($balance) {
            $qtyBefore = $balance->qty_sisa;
            $newDate = $checksheet->plating_date ? $checksheet->plating_date->format('Y-m-d') : null;
            $oldDate = $balance->plating_date ? $balance->plating_date->format('Y-m-d') : null;
            $oldShift = trim((string) $balance->plating_shift);
            $newShift = trim((string) ($checksheet->plating_shift ?? ''));
            $oldNoLot = trim((string) $balance->no_lot);
            $newNoLot = trim((string) ($checksheet->no_lot ?? ''));

            $itemChanged = (string) $balance->item_id !== (string) $checksheet->item_id;
            $lotIdentityChanged = $oldDate !== $newDate
                || $oldShift !== $newShift
                || $oldNoLot !== $newNoLot;
            $identityChanged = $itemChanged || $lotIdentityChanged;

            $hasUsages = $balance->usages()->exists();
            if ($itemChanged && $hasUsages) {
                throw new \RuntimeException('Item Part tidak dapat diubah karena part sisa dari lot ini sudah digabungkan ke Lot Baru.');
            }

            if ($deltaOut !== 0) {
                $newSisa = $balance->qty_sisa + $deltaOut;
                $newAwal = $balance->qty_awal_sisa + $deltaOut;
                if ($newSisa < 0 || $newAwal < 0) {
                    $usedQty = max(0, $balance->qty_awal_sisa - $balance->qty_sisa);
                    throw new \RuntimeException("Qty Part Sisa tidak dapat dikurangi di bawah {$usedQty} pcs karena sudah digabungkan ke Lot Baru.");
                }

                if ($newAwal === 0 && !$balance->usages()->exists()) {
                    if ($qtyBefore > 0) {
                        PlatingPartBalanceLog::insert([
                            PlatingPartBalanceLog::buildLogRow(
                                $balance,
                                'VOID',
                                $qtyBefore,
                                -$qtyBefore,
                                0,
                                "Hapus saldo Balance Part via edit Checksheet #{$checksheet->id} ({$qtyBefore} -> 0 pcs)",
                                $balance->item
                            ),
                        ]);
                    }
                    $balance->delete();
                    $balance = null;
                } else {
                    $balance->qty_awal_sisa = $newAwal;
                    $balance->qty_sisa = $newSisa;
                    $balance->status = $newSisa <= 0 ? 'COMPLETED' : 'OPEN';
                }
            }

            if ($balance) {
                $syncItem = null;
                if ($identityChanged) {
                    $balance->item_id = $checksheet->item_id;
                    $balance->plating_date = $newDate;
                    $balance->plating_shift = trim((string) ($checksheet->plating_shift ?? ''));
                    $balance->no_lot = trim((string) ($checksheet->no_lot ?? ''));
                    $balance->injection_date = $checksheet->injection_date ? $checksheet->injection_date->format('Y-m-d') : null;
                    $balance->injection_shift = $checksheet->injection_shift;
                    $syncItem = Item::withoutGlobalScope('plant')->find($checksheet->item_id);
                }

                if ($deltaOut !== 0 || $identityChanged) {
                    $balance->remarks = null;
                    $balance->save();
                }

                if ($lotIdentityChanged && $hasUsages) {
                    PlatingBalanceUsage::where('balance_id', $balance->id)->update([
                        'source_no_lot' => $newNoLot,
                        'source_plating_date' => $newDate,
                        'source_plating_shift' => $newShift,
                    ]);
                }

                if ($balance->status === 'OPEN' && $balance->qty_sisa > 0 && ($deltaOut !== 0 || $identityChanged)) {
                    $this->closeSupersededOpenBalances(
                        $plantId,
                        (string) $balance->item_id,
                        (int) $balance->id,
                        "Digantikan oleh update Checksheet #{$checksheet->id} Lot {$balance->no_lot} ({$balance->qty_sisa} pcs)",
                        $syncItem ?: $balance->item
                    );
                }

                if ($deltaOut !== 0) {
                    PlatingPartBalanceLog::insert([
                        PlatingPartBalanceLog::buildLogRow(
                            $balance,
                            'ADJUST_MANUAL',
                            $qtyBefore,
                            $deltaOut,
                            $balance->qty_sisa,
                            "Update Qty Part Sisa via edit Checksheet #{$checksheet->id} ({$qtyBefore} -> {$balance->qty_sisa} pcs)",
                            $syncItem ?: $balance->item
                        ),
                    ]);
                } elseif ($lotIdentityChanged) {
                    $syncedNote = $hasUsages ? ' (termasuk sinkronisasi pemakaian Lot Baru)' : '';
                    PlatingPartBalanceLog::insert([
                        PlatingPartBalanceLog::buildLogRow(
                            $balance,
                            'ADJUST_MANUAL',
                            $qtyBefore,
                            0,
                            $balance->qty_sisa,
                            "Koreksi identitas lot via edit Checksheet #{$checksheet->id}: {$oldNoLot} ({$oldDate} Shift {$oldShift}) -> {$newNoLot} ({$newDate} Shift {$newShift}){$syncedNote}",
                            $syncItem ?: $balance->item
                        ),
                    ]);
                }
            }
        } elseif ($newLeftoverOut > 0) {
            $this->recordLeftoverOutput($checksheet, $newLeftoverOut, $plantId);
        }

        $checksheet->qty_leftover_out = $newLeftoverOut;
        $checksheet->save();
    }

    /**
     * Validasi dan pulihkan saldo saat checksheet dihapus.
     */
    public function handleChecksheetDelete(PlatingChecksheet $checksheet): void
    {
        $producedBalances = PlatingPartBalance::withoutGlobalScope('plant')
            ->with([
                'usages.targetChecksheet:id,no_lot',
                'item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number'),
            ])
            ->where('source_checksheet_id', $checksheet->id)
            ->lockForUpdate()
            ->get();

        foreach ($producedBalances as $balance) {
            if ($balance->usages->isNotEmpty()) {
                $targetLots = $balance->usages
                    ->map(fn ($u) => $u->targetChecksheet?->no_lot ?? "#{$u->target_checksheet_id}")
                    ->unique()
                    ->implode(', ');
                throw new \RuntimeException("Checksheet Lot {$checksheet->no_lot} tidak dapat dihapus karena part sisanya sudah digabungkan ke Lot Baru ({$targetLots}).");
            }

            $qtyBefore = $balance->qty_sisa;
            if ($qtyBefore > 0) {
                PlatingPartBalanceLog::insert([
                    PlatingPartBalanceLog::buildLogRow(
                        $balance,
                        'VOID',
                        $qtyBefore,
                        -$qtyBefore,
                        0,
                        "Hapus saldo sisa karena Checksheet #{$checksheet->id} dihapus",
                        $balance->item
                    ),
                ]);
            }
            $balance->delete();
        }

        $this->restoreUsagesForChecksheet($checksheet, "Hapus Checksheet #{$checksheet->id}");
    }

    private function restoreUsagesForChecksheet(PlatingChecksheet $checksheet, string $reason): void
    {
        $usages = PlatingBalanceUsage::where('target_checksheet_id', $checksheet->id)->get();
        if ($usages->isEmpty()) {
            return;
        }

        $balanceIds = $usages->pluck('balance_id')->unique()->sort()->values()->all();
        $balances = PlatingPartBalance::withoutGlobalScope('plant')
            ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')->select('id', 'name', 'part_number')])
            ->whereIn('id', $balanceIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $logRows = [];
        foreach ($usages as $usage) {
            $balance = $balances->get($usage->balance_id);
            if (!$balance) {
                continue;
            }

            $qtyBefore = $balance->qty_sisa;
            $qtyAfter = min($balance->qty_awal_sisa, $qtyBefore + $usage->qty_used);
            $balance->qty_sisa = $qtyAfter;
            $balance->status = $qtyAfter > 0 ? 'OPEN' : 'COMPLETED';
            $balance->save();

            $logRows[] = PlatingPartBalanceLog::buildLogRow(
                $balance,
                'RESTORE_DELETE',
                $qtyBefore,
                $qtyAfter - $qtyBefore,
                $qtyAfter,
                "Pengembalian saldo +{$usage->qty_used} pcs ({$reason})",
                $balance->item
            );
        }

        if (!empty($logRows)) {
            PlatingPartBalanceLog::insert($logRows);
        }

        PlatingBalanceUsage::where('target_checksheet_id', $checksheet->id)->delete();
    }

    /**
     * Tutup seluruh saldo OPEN lama untuk Item Part yang sama agar hanya 1 saldo
     * paling update per Item Part yang aktif.
     */
    private function closeSupersededOpenBalances(
        string $plantId,
        string $itemId,
        ?int $keepBalanceId,
        string $reason,
        ?Item $item = null
    ): void {
        $query = PlatingPartBalance::withoutGlobalScope('plant')
            ->when(!$item, fn ($q) => $q->with(['item' => fn ($iq) => $iq->withoutGlobalScope('plant')->select('id', 'name', 'part_number')]))
            ->where('plant_id', $plantId)
            ->where('item_id', $itemId)
            ->where('status', 'OPEN')
            ->where('qty_sisa', '>', 0);

        if ($keepBalanceId !== null) {
            $query->where('id', '!=', $keepBalanceId);
        }

        $olderBalances = $query->orderBy('id')->lockForUpdate()->get([
            'id',
            'plant_id',
            'item_id',
            'plating_date',
            'plating_shift',
            'no_lot',
            'qty_sisa',
        ]);
        if ($olderBalances->isEmpty()) {
            return;
        }

        $olderIds = $olderBalances->pluck('id')->all();
        PlatingPartBalance::withoutGlobalScope('plant')
            ->whereIn('id', $olderIds)
            ->update([
                'qty_sisa' => 0,
                'status' => 'SUPERSEDED',
                'updated_at' => now(),
            ]);

        $logRows = [];
        foreach ($olderBalances as $oldBalance) {
            $qtyBefore = (int) $oldBalance->qty_sisa;
            $logRows[] = PlatingPartBalanceLog::buildLogRow(
                $oldBalance,
                'SUPERSEDED',
                $qtyBefore,
                -$qtyBefore,
                0,
                $reason,
                $item ?: $oldBalance->item
            );
        }

        if (!empty($logRows)) {
            PlatingPartBalanceLog::insert($logRows);
        }
    }

    private function normalizeUsagesInput(array $usages): array
    {
        $result = [];
        foreach ($usages as $row) {
            $balanceId = (int) ($row['balance_id'] ?? 0);
            $qtyUsed = (int) ($row['qty_used'] ?? 0);
            if ($balanceId > 0 && $qtyUsed > 0) {
                $result[$balanceId] = ($result[$balanceId] ?? 0) + $qtyUsed;
            }
        }
        return $result;
    }
}
