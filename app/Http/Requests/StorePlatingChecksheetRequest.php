<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlatingChecksheetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'unique_code_id' => !empty($this->unique_code_id) ? $this->unique_code_id : null,
            'qrcode' => !empty($this->qrcode) ? $this->qrcode : null,
            'part_code' => !empty($this->part_code) ? $this->part_code : null,
            'supplier_id' => !empty($this->supplier_id) ? $this->supplier_id : null,
            'sap_code' => !empty($this->sap_code) ? $this->sap_code : null,
            'qrcode_verifikasi' => !empty($this->qrcode_verifikasi) ? $this->qrcode_verifikasi : null,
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
            'qrcode' => 'nullable|string',
            'qrcode_verifikasi' => 'nullable|string',
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'quantity' => 'nullable|string',
            'unique_code_id' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::unique('plating_checksheets', 'unique_code_id')->where(function ($query) {
                    if ($this->filled('sap_code')) {
                        $query->where('sap_code', $this->sap_code);
                    }
                    return $query->whereNotNull('unique_code_id');
                }),
            ],
            'sap_code' => 'nullable|string',
            'plant' => 'required',
            'date' => 'required|date',
            'shift' => 'required|string',
            'injection_date' => $this->boolean('is_scanned') ? 'nullable|date' : 'required|date',
            'injection_shift' => $this->boolean('is_scanned') ? 'nullable|string' : 'required|string',
            'injection_initials' => $this->boolean('is_scanned') ? 'nullable|string' : 'required|string',
            'plating_date' => $this->boolean('is_scanned') ? 'nullable|date' : 'required|date',
            'plating_shift' => $this->boolean('is_scanned') ? 'nullable|string' : 'required|string',
            'no_lot' => $this->boolean('is_scanned') ? 'nullable|regex:/^\d+$/' : 'required|regex:/^\d+$/',
            'line' => 'required|string',
            'total_qty' => 'required|integer|min:0',
            'sampling_qty' => 'nullable|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'operator_initials' => 'nullable|string',
            'remarks' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            'defect_types' => 'nullable|array',
            'defect_quantities' => 'nullable|array',
            'next_proses' => [
                Rule::requiredIf(function () {
                    return $this->judgment === 'NG';
                }),
                'nullable',
                'string'
            ],
            'is_scanned' => 'nullable|boolean',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $itemId = $this->input('item_id');
            $platingDate = $this->input('plating_date');
            $platingShift = trim((string) $this->input('plating_shift', ''));
            $noLot = trim((string) $this->input('no_lot', ''));

            if (!$itemId || !$platingDate || $platingShift === '' || $noLot === '') {
                return;
            }

            $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? 'karawang');
            $normDate = \Carbon\Carbon::parse($platingDate)->format('Y-m-d');

            $exists = \App\Models\PlatingChecksheet::withoutGlobalScope('plant')
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->where('item_id', $itemId)
                ->where('plating_date', $normDate)
                ->where('plating_shift', $platingShift)
                ->where('no_lot', $noLot)
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'no_lot',
                    'Data Checksheet Plating untuk Part, Tanggal Produksi, Shift Produksi, dan No Lot ini sudah ada (hanya boleh 1 data).'
                );
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Item wajib dipilih.',
            'item_id.exists' => 'Item yang dipilih tidak valid.',
            'date.required' => 'Tanggal wajib diisi.',
            'shift.required' => 'Shift wajib dipilih.',
            'injection_date.required' => 'Tanggal Lot ID wajib diisi.',
            'injection_shift.required' => 'Shift Lot ID wajib dipilih.',
            'injection_initials.required' => 'Inisial Lot ID wajib diisi.',
            'plating_date.required' => 'Tanggal Plating wajib diisi.',
            'plating_shift.required' => 'Shift Plating wajib dipilih.',
            'no_lot.required' => 'No Lot wajib diisi.',
            'no_lot.regex' => 'No Lot wajib berupa angka, bukan huruf.',
            'line.required' => 'Line wajib diisi.',
            'total_qty.required' => 'Total Qty wajib diisi.',
            // 'sampling_qty.required' => 'Check Qty wajib diisi.',
            'total_ok.required' => 'Total OK wajib diisi.',
            'total_ng.required' => 'Total NG wajib diisi.',
            'judgment.required' => 'Judgment wajib dipilih.',
            'judgment.in' => 'Judgment harus OK atau NG.',
            'next_proses.required_if' => 'Untuk hasil NG, Next Proses wajib dipilih.',
        ];
    }
}
