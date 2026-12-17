<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingSubPartRequest extends FormRequest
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
            'tanggal_datang' => 'required|date',
            'date' => 'required|date',
            'lot_batch_number' => 'required|string',
            'quantity' => 'required|integer',
            'sampling_size_pcs' => 'required|integer',
            'check_dimensi' => 'nullable|string',
            'dimensions' => 'nullable|array',
            'dimensions.*' => 'nullable',
            'judgment' => 'required|in:OK,NG',
            'total_ng' => 'nullable|integer|min:0',
            'remarks' => 'nullable|string',
            'operator_initials' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            ...$this->defectRules(),
            'qrcode' => 'nullable|string',
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'unique_code_id' => \Illuminate\Support\Facades\Schema::hasColumn('incoming_sub_parts', 'unique_code_id')
                ? [
                    'nullable',
                    'string',
                    \Illuminate\Validation\Rule::unique('incoming_sub_parts', 'unique_code_id')->where(function ($query) {
                        if ($this->filled('sap_code')) {
                            $query->where('sap_code', $this->sap_code);
                        }
                        return $query;
                    }),
                ]
                : 'nullable|string',
            'sap_code' => 'nullable|string',
            'scan_method' => 'nullable|string|in:manual,hardware,camera',
        ];
    }
}
