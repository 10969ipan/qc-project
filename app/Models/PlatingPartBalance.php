<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatingPartBalance extends Model
{
    use HasFactory, \App\Traits\HasPlantFilter;

    protected $table = 'plating_part_balances';

    protected $fillable = [
        'plant_id',
        'item_id',
        'source_checksheet_id',
        'plating_date',
        'plating_shift',
        'no_lot',
        'injection_date',
        'injection_shift',
        'qty_awal_sisa',
        'qty_sisa',
        'status',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'plating_date' => 'date:Y-m-d',
        'injection_date' => 'date:Y-m-d',
        'qty_awal_sisa' => 'integer',
        'qty_sisa' => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function sourceChecksheet()
    {
        return $this->belongsTo(PlatingChecksheet::class, 'source_checksheet_id');
    }

    public function usages()
    {
        return $this->hasMany(PlatingBalanceUsage::class, 'balance_id');
    }

    public function logs()
    {
        return $this->hasMany(PlatingPartBalanceLog::class, 'balance_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
