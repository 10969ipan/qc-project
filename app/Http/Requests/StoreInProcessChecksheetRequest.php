<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreInProcessChecksheetRequest extends FormRequest
{
    use ValidatesChecksheetDefects;
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        $samplingQty = is_numeric($this->sampling_qty) ? (int) $this->sampling_qty : 0;
        $totalNg = is_numeric($this->total_ng) ? (int) $this->total_ng : 0;
        $totalOk = is_numeric($this->total_ok) ? (int) $this->total_ok : max(0, $samplingQty - $totalNg);
        $judgment = in_array($this->judgment, ['OK', 'NG']) ? $this->judgment : ($totalNg > 0 ? 'NG' : 'OK');

        $remarks = !empty($this->remarks) ? $this->remarks : (!empty($this->description) ? $this->description : null);

        $dimensions = $this->dimensions;
        if (is_string($dimensions)) {
            $decoded = json_decode($dimensions, true);
            if (is_array($decoded)) {
                $dimensions = $decoded;
            }
        }

        $this->merge([
            'unique_code_id' => !empty($this->unique_code_id) ? $this->unique_code_id : null,
            'qrcode' => !empty($this->qrcode) ? $this->qrcode : null,
            'part_code' => !empty($this->part_code) ? $this->part_code : null,
            'supplier_id' => !empty($this->supplier_id) ? $this->supplier_id : null,
            'sap_code' => !empty($this->sap_code) ? $this->sap_code : null,
            'sampling_qty' => $samplingQty,
            'total_ok' => $totalOk,
            'total_ng' => $totalNg,
            'judgment' => $judgment,
            'remarks' => $remarks,
            'dimensions' => $dimensions,
        ]);
    }

    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'exists:items,id',
                function ($attribute, $value, $fail) {
                    $plantRaw = request('plant_id') ?? request('plant') ?? $this->plant_id ?? $this->plant ?? auth()->user()->plant_id;
                    $plantId = \App\Models\Plant::resolveId($plantRaw);
                    $item = \App\Models\Item::find($value);

                    if ($item && $item->plant_id && $plantId && $item->plant_id != $plantId) {
                        $fail('Item yang dipilih tidak terdaftar untuk plant ini.');
                    }
                },
            ],
            'qrcode' => 'nullable|string',
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'quantity' => 'nullable|integer',
            'unique_code_id' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::unique('in_process_checksheets', 'unique_code_id')->where(function ($query) {
                    if ($this->filled('sap_code')) {
                        $query->where('sap_code', $this->sap_code);
                    }
                    return $query;
                }),
            ],
            'sap_code' => 'nullable|string',
            'plant' => 'required', // Can be Name, Code, or UUID
            'date' => 'required|date',
            'shift' => 'required|string',
            'code_machine' => 'required|string',
            'total_qty' => 'required|integer|min:0',
            'sampling_qty' => 'required|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'operator_initials' => 'nullable|string',
            'remarks' => 'nullable|string',
            'description' => 'nullable|string',
            'dimensions' => 'nullable',
            'alat_ukur' => 'nullable',
            'part_weight' => 'nullable|array',
            'part_weight.*' => 'nullable|numeric|min:0',
            'cycle_time' => 'nullable|integer',
            ...$this->defectRules(),
            'next_proses' => [
                'nullable',
                'string',
                function ($attribute, $value, $fail) {
                    if ($this->judgment !== 'NG') return;
                    $types = array_filter((array) $this->defect_types, fn($t) => !empty($t));
                    $quantities = (array) $this->defect_quantities;
                    $hasNonDimensiDefect = false;
                    $hasAnyDefect = false;
                    foreach ($types as $i => $type) {
                        $qty = (int) ($quantities[$i] ?? 0);
                        if ($qty > 0) {
                            $hasAnyDefect = true;
                            if (!preg_match('/dimensi|dimension/i', trim($type))) {
                                $hasNonDimensiDefect = true;
                            }
                        }
                    }
                    $isOnlyDimensi = $hasAnyDefect && !$hasNonDimensiDefect;
                    if (!$isOnlyDimensi && empty($value)) {
                        $fail('Untuk hasil NG, Next Proses wajib dipilih.');
                    }
                },
            ],
            'tujuan' => 'nullable|string',
            'scan_method' => 'nullable|string|in:manual,hardware,camera',
        ];
    }

    public function messages(): array
    {
        return [
            'item_id.required' => 'Item wajib dipilih.',
            'date.required' => 'Tanggal wajib diisi.',
            'shift.required' => 'Shift wajib dipilih.',
            'code_machine.required' => 'Kode mesin wajib diisi.',
            'total_qty.required' => 'Total Qty wajib diisi.',
            'sampling_qty.required' => 'Sampling Qty wajib diisi.',
            'total_ok.required' => 'Total OK wajib diisi.',
            'total_ng.required' => 'Total NG wajib diisi.',
            'judgment.required' => 'Result Judgment (OK/NG) wajib ditentukan.',
            'judgment.in' => 'Judgment harus OK atau NG.',
            'unique_code_id.unique' => 'QR Code / Label ini sudah pernah di-scan dan disimpan sebelumnya. Gunakan label yang berbeda.',
        ];
    }
}
