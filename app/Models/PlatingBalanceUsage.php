<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatingBalanceUsage extends Model
{
    use HasFactory;

    protected $table = 'plating_balance_usages';

    protected $fillable = [
        'balance_id',
        'source_checksheet_id',
        'source_no_lot',
        'source_plating_date',
        'source_plating_shift',
        'target_checksheet_id',
        'qty_used',
        'qty_before',
        'qty_after',
        'created_by',
    ];

    protected $casts = [
        'source_plating_date' => 'date:Y-m-d',
        'qty_used' => 'integer',
        'qty_before' => 'integer',
        'qty_after' => 'integer',
    ];

    public function balance()
    {
        return $this->belongsTo(PlatingPartBalance::class, 'balance_id');
    }

    public function sourceChecksheet()
    {
        return $this->belongsTo(PlatingChecksheet::class, 'source_checksheet_id');
    }

    public function targetChecksheet()
    {
        return $this->belongsTo(PlatingChecksheet::class, 'target_checksheet_id');
    }
}
