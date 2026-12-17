<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingExportRequest extends FormRequest
{
    use ValidatesChecksheetDefects;
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plant_id' => 'nullable|string',
            'plant' => 'nullable|string',
            'item_id' => 'required|exists:items,id',
            'standard' => 'nullable|string',
            'date' => 'required|date',
            'tanggal_delivery' => 'required|date',
            'lot_qty' => 'required|integer|min:0',
            'total_check' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'total_ng' => 'nullable|integer|min:0',
            'remarks' => 'nullable|string',
            'operator_initials' => 'nullable|string',
            ...$this->defectRules(),
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'quantity' => 'nullable|integer',
            'unique_code_id' => 'nullable|string',
            'sap_code' => 'nullable|string',
            'scan_method' => 'nullable|string',
            'qrcode' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
        ];
    }
}
