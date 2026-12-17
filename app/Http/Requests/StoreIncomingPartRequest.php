<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingPartRequest extends FormRequest
{
    use ValidatesChecksheetDefects;
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'tanggal_datang' => $this->tanggal_datang ?: ($this->date ?: now()->toDateString()),
            'shift_datang' => $this->shift_datang ?: ($this->shift ?: '1'),
            'qty_datang' => $this->qty_datang ?? ($this->quantity ?? 0),
        ]);
    }

    public function rules(): array
    {
        return [
            'plant_id' => 'nullable|string',
            'plant' => 'nullable|string',
            'item_id' => [
                'required',
                'exists:items,id',
                function ($attribute, $value, $fail) {
                    $plantRaw = request('plant_id') ?? request('plant') ?? $this->plant_id ?? $this->plant ?? auth()->user()->plant_id;
                    $plantId = \App\Models\Plant::resolveId($plantRaw);
                    $item = \App\Models\Item::withoutGlobalScope('plant')->find($value);

                    if ($item && $item->plant_id && $plantId && $item->plant_id != $plantId) {
                        $fail('Item yang dipilih tidak terdaftar untuk plant ini.');
                    }
                },
            ],
            'arrival_id' => 'nullable|exists:incoming_part_arrivals,id',
            'date' => 'required|date',
            'shift' => 'required|string',
            'lot_qty' => 'nullable|integer|min:0',
            'total_check' => 'required|integer|min:0',
            'sampling_qty' => 'nullable|integer|min:0',
            'qty_balance_sisa' => 'nullable|integer|min:0',
            'tanggal_datang' => 'required|date',
            'shift_datang' => 'required|string',
            'qty_datang' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'total_ng' => 'nullable|integer|min:0',
            'remarks' => 'nullable|string',
            'operator_initials' => 'nullable|string',
            ...$this->defectRules(),
            'qrcode' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::unique('incoming_parts', 'qrcode')->where(function ($query) {
                    return $query->whereNotNull('qrcode')->where('qrcode', '!=', '');
                }),
            ],
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'quantity' => 'nullable|integer',
            'unique_code_id' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::unique('incoming_parts', 'unique_code_id')->where(function ($query) {
                    if ($this->filled('sap_code')) {
                        $query->where('sap_code', $this->sap_code);
                    }
                    return $query->whereNotNull('unique_code_id')->where('unique_code_id', '!=', '');
                }),
            ],
            'sap_code' => 'nullable|string',
            'scan_method' => 'nullable|string|in:manual,hardware,camera',
            'cycle_time' => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'unique_code_id.unique' => 'QR Code / Unique Code ID ini sudah pernah dipindai dan disimpan sebelumnya (duplicate).',
            'qrcode.unique'         => 'Data QR Code ini sudah pernah dipindai dan disimpan sebelumnya (duplicate).',
        ];
    }
}
