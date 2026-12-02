<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatingPartBalanceLog extends Model
{
    use HasFactory;

    protected $table = 'plating_part_balance_logs';

    protected $fillable = [
        'balance_id',
        'plant_id',
        'user_id',
        'user_name',
        'item_name',
        'part_number',
        'plating_date',
        'plating_shift',
        'no_lot',
        'action_type',
        'qty_before',
        'qty_change',
        'qty_after',
        'description',
    ];

    protected $casts = [
        'plating_date' => 'date:Y-m-d',
        'qty_before' => 'integer',
        'qty_change' => 'integer',
        'qty_after' => 'integer',
    ];

    public function balance()
    {
        return $this->belongsTo(PlatingPartBalance::class, 'balance_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function buildLogRow(
        ?PlatingPartBalance $balance,
        string $actionType,
        int $qtyBefore,
        int $qtyChange,
        int $qtyAfter,
        ?string $description = null,
        ?Item $item = null
    ): array {
        $user = auth()->user();
        $now = now();
        $resolvedItem = $item ?: ($balance ? $balance->item : null);

        return [
            'balance_id' => $balance?->id,
            'plant_id' => $balance?->plant_id ?? ($user?->plant_id ? (string) $user->plant_id : null),
            'user_id' => $user?->id,
            'user_name' => $user ? ($user->name ?? $user->username ?? 'User #' . $user->id) : 'System',
            'item_name' => $resolvedItem?->name ?? '-',
            'part_number' => $resolvedItem?->part_number ?? '-',
            'plating_date' => $balance?->plating_date ? $balance->plating_date->format('Y-m-d') : null,
            'plating_shift' => $balance?->plating_shift,
            'no_lot' => $balance?->no_lot,
            'action_type' => strtoupper($actionType),
            'qty_before' => $qtyBefore,
            'qty_change' => $qtyChange,
            'qty_after' => $qtyAfter,
            'description' => $description,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
