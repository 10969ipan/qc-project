<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlatingChecksheetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    protected function prepareForValidation(): void
    {
        $isTrueScan = $this->boolean('is_scanned') && filled($this->qrcode);
        $mergeData = ['is_qr_verification' => $isTrueScan ? 1 : 0];

        if ($this->has('no_lot')) {
            $mergeData['no_lot'] = \App\Helpers\ChecksheetHelper::normalizeLotNumber($this->no_lot);
        }

        $this->merge($mergeData);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isTrueScan = $this->boolean('is_scanned') && filled($this->qrcode);

        return [
            'item_id' => 'required|exists:items,id',
            'qrcode' => 'nullable|string',
            'qrcode_verifikasi' => 'nullable|string',
            'part_code' => 'nullable|string',
            'supplier_id' => 'nullable|string',
            'quantity' => 'nullable|string',
            'unique_code_id' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::unique('plating_checksheets', 'unique_code_id')
                    ->ignore($this->route('id') ?? $this->route('checksheet'))
                    ->where(function ($query) {
                        if ($this->filled('sap_code')) {
                            $query->where('sap_code', $this->sap_code);
                        }
                        return $query->whereNotNull('unique_code_id');
                    }),
            ],
            'sap_code' => 'nullable|string',
            'date' => 'required|date',
            'shift' => 'required|string',
            'injection_date' => $isTrueScan ? 'nullable|date' : 'required|date',
            'injection_shift' => $isTrueScan ? 'nullable|string' : 'required|string',
            'injection_initials' => $isTrueScan ? 'nullable|string' : 'required|string',
            'plating_date' => $isTrueScan ? 'nullable|date' : 'required|date',
            'plating_shift' => $isTrueScan ? 'nullable|string' : 'required|string',
            'no_lot' => $isTrueScan ? 'nullable|regex:/^\d+$/' : 'required|regex:/^\d+$/',
            'line' => 'required|string',
            'total_qty' => 'required|integer|min:0',
            'sampling_qty' => 'nullable|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'operator_initials' => 'nullable|string',
            'remarks' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            'next_proses' => [
                Rule::requiredIf(function () {
                    return $this->judgment === 'NG';
                }),
                'nullable',
                'string'
            ],
            'is_scanned' => 'nullable|boolean',
            'is_qr_verification' => 'nullable|boolean',
            'confirm_shared_lot' => 'nullable|boolean',
            'jam_before' => 'nullable|string',
            'jam_after' => 'nullable|string',
            'defect_types' => 'nullable|array',
            'defect_quantities' => 'nullable|array',
            'qty_leftover_out' => 'nullable|integer|min:0|lte:total_ok',
            'sync_balance_usages' => 'nullable|boolean',
            'balance_usages' => 'nullable|array',
            'balance_usages.*.balance_id' => 'required|integer|distinct',
            'balance_usages.*.qty_used' => 'required|integer|min:1',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty() || $this->boolean('is_qr_verification')) {
                return;
            }

            $ignoreId = $this->route('id') ?? $this->route('checksheet');
            $itemId = $this->input('item_id');
            $platingDate = $this->input('plating_date');
            $platingShift = trim((string) $this->input('plating_shift', ''));
            $noLot = trim((string) $this->input('no_lot', ''));

            if (!$itemId || !$platingDate || $platingShift === '' || $noLot === '') {
                return;
            }

            $plantId = \App\Models\Plant::resolveId('karawang');
            $normDate = \Carbon\Carbon::parse($platingDate)->format('Y-m-d');

            if ($ignoreId) {
                $currentRow = \App\Models\PlatingChecksheet::withoutGlobalScope('plant')->find($ignoreId);
                if (
                    $currentRow
                    && (string) $currentRow->item_id === (string) $itemId
                    && ($currentRow->plating_date ? $currentRow->plating_date->format('Y-m-d') : '') === $normDate
                    && trim((string) $currentRow->plating_shift) === $platingShift
                    && (\App\Helpers\ChecksheetHelper::normalizeLotNumber($currentRow->no_lot) ?? '') === $noLot
                ) {
                    // Mengedit data pada baris lot yang sama (termasuk lot multi-tahap) tetap diizinkan
                    return;
                }
            }

            $samePartExists = \App\Models\PlatingChecksheet::withoutGlobalScope('plant')
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->where('is_qr_verification', 0)
                ->where('item_id', $itemId)
                ->where('plating_date', $normDate)
                ->where('plating_shift', $platingShift)
                ->whereIn('no_lot', \App\Helpers\ChecksheetHelper::lotNumberVariants($noLot))
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($samePartExists) {
                $validator->errors()->add(
                    'no_lot',
                    'Data Checksheet Plating untuk Part, Tanggal Produksi, Shift Produksi, dan No Lot tersebut sudah digunakan.'
                );
                return;
            }

            $otherPartRow = \App\Models\PlatingChecksheet::findOtherPartLotRow(
                $plantId,
                $normDate,
                $platingShift,
                $noLot,
                $itemId,
                $ignoreId
            );
            $isConfirmedSharedLot = filter_var($this->input('confirm_shared_lot'), FILTER_VALIDATE_BOOLEAN);

            if ($otherPartRow && !$isConfirmedSharedLot) {
                $otherLabel = $otherPartRow->item
                    ? ($otherPartRow->item->name . ($otherPartRow->item->part_number ? " ({$otherPartRow->item->part_number})" : ''))
                    : 'part lain';
                $validator->errors()->add(
                    'no_lot',
                    "Tanggal Produksi, Shift Produksi, dan No Lot ini sudah digunakan oleh part lain ({$otherLabel})."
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
            'injection_initials.required' => 'Inisial Injection wajib diisi.',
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
            'qty_leftover_out.lte' => 'Qty Part Sisa tidak boleh melebihi Total OK.',
            'balance_usages.*.balance_id.distinct' => 'Lot sisa yang digabungkan tidak boleh duplikat.',
        ];
    }
}
