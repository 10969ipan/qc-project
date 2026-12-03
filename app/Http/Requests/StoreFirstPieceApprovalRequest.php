<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreFirstPieceApprovalRequest extends FormRequest
{
    use ValidatesChecksheetDefects;
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    protected function prepareForValidation()
    {
        $samplingQty = is_numeric($this->sampling_qty) ? (int) $this->sampling_qty : 0;
        $totalNg = is_numeric($this->total_ng) ? (int) $this->total_ng : 0;
        $totalOk = is_numeric($this->total_ok) ? (int) $this->total_ok : max(0, $samplingQty - $totalNg);
        $judgment = in_array($this->judgment, ['OK', 'NG']) ? $this->judgment : ($totalNg > 0 ? 'NG' : 'OK');

        $this->merge([
            'sampling_qty' => $samplingQty,
            'total_ok' => $totalOk,
            'total_ng' => $totalNg,
            'judgment' => $judgment,
        ]);
    }

    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'exists:items,id',
                function ($attribute, $value, $fail) {
                    $plantId = \App\Models\Plant::resolveId(request('plant')) ?? auth()->user()->plant_id;
                    $item = \App\Models\Item::find($value);

                    if ($item && $item->plant_id != $plantId) {
                        $fail('Item yang dipilih tidak terdaftar untuk plant ini.');
                    }
                },
            ],
            'plant' => 'required',
            'date' => 'required|date',
            'shift' => 'required|string',
            'code_machine' => 'required|string',
            'category' => 'required|string',
            'total_qty' => 'required|integer|min:0',
            'sampling_qty' => 'required|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'operator_initials' => 'nullable|string',
            'part_weight' => 'nullable|array',
            'part_weight.*' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
            'dimensions' => 'nullable|array',
            'alat_ukur' => 'nullable',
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
            'sap_code' => 'nullable|string',
            'user_id' => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'item_id.required' => 'Item wajib dipilih.',
            'date.required' => 'Tanggal wajib diisi.',
            'shift.required' => 'Shift wajib dipilih.',
            'code_machine.required' => 'Kode mesin wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'judgment.in' => 'Judgment harus OK atau NG.',
        ];
    }
}
