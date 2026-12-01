<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCrossCutChecksheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    protected function prepareForValidation()
    {
        $mergeData = [];
        $now = now();

        if ($this->has('production_date') && !$this->has('production_datetime')) {
            $mergeData['production_datetime'] = $this->production_date . ' ' . $now->format('H:i:s');
        }

        if ($this->has('qc_date') && !$this->has('qc_datetime')) {
            $mergeData['qc_datetime'] = $this->qc_date . ' ' . $now->format('H:i:s');
        }

        if (!empty($mergeData)) {
            $this->merge($mergeData);
        }
    }

    public function rules(): array
    {
        return [
            'item_id' => 'required|exists:items,id',
            'production_shift' => 'required|string|max:255',
            'no_lot' => 'nullable|string|max:100',
            'qc_shift' => 'required|string|max:255',
            'production_datetime' => 'required|date',
            'qc_datetime' => 'required|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:10240',
            'chemical_catalyst' => 'nullable|string|max:255',
            'chemical_abu' => 'nullable|string|max:255',
            'position_remark_judgment' => 'required|in:OK,NG',
            'position_remark_no_lot' => 'required|string|max:255',
            'visual_ok' => 'nullable|boolean',
            'result_remark' => 'nullable|string',
            'keterangan' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            'operator_initials' => 'nullable|string|max:255',
            'next_proses' => 'nullable|string',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ignoreId = $this->route('id') ?? $this->route('checksheet');
            $itemId = $this->input('item_id');
            $prodDatetime = $this->input('production_datetime');
            $prodShift = trim((string) $this->input('production_shift', ''));
            $noLot = trim((string) $this->input('no_lot', ''));

            if (!$itemId || !$prodDatetime || $prodShift === '' || $noLot === '') {
                return;
            }

            $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? auth()->user()?->plant_id);
            $prodDate = \Carbon\Carbon::parse($prodDatetime)->format('Y-m-d');

            $exists = \App\Models\CrossCutChecksheet::withoutGlobalScope('plant')
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->where('item_id', $itemId)
                ->where('no_lot', $noLot)
                ->where('production_shift', $prodShift)
                ->whereBetween('production_datetime', ["{$prodDate} 00:00:00", "{$prodDate} 23:59:59"])
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($exists) {
                $validator->errors()->add(
                    'no_lot',
                    'Data Cross Cut untuk Part, Tanggal Produksi, Shift Produksi, dan No Lot ini sudah ada (hanya boleh 1 data).'
                );
            }
        });
    }
}
