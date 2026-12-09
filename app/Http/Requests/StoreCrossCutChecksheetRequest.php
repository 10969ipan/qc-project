<?php

namespace App\Http\Requests;

use App\Helpers\ChecksheetHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreCrossCutChecksheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
    }

    protected function prepareForValidation()
    {
        $now = now();
        $this->merge([
            'date' => $this->qc_date ?? now()->toDateString(),
            'production_datetime' => $this->production_date ? $this->production_date . ' ' . $now->format('H:i:s') : null,
            'qc_datetime' => $this->qc_date ? $this->qc_date . ' ' . $now->format('H:i:s') : null,
            'no_lot' => ChecksheetHelper::normalizeLotNumber($this->no_lot),
        ]);
    }

    public function rules(): array
    {
        return [
            'item_id' => 'required|exists:items,id',
            'plant' => 'required',
            'production_shift' => 'required|string|max:255',
            'no_lot' => 'required|string|max:100|regex:/^\d+$/',
            'qc_shift' => 'required|string|max:255',
            'production_datetime' => 'required|date',
            'qc_datetime' => 'required|date',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:10240',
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
            'line' => 'required|string|max:255',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $itemId = $this->input('item_id');
            $prodDatetime = $this->input('production_datetime');
            $prodShift = trim((string) $this->input('production_shift', ''));
            $noLot = trim((string) $this->input('no_lot', ''));

            if (!$itemId || !$prodDatetime || $prodShift === '' || $noLot === '' || $noLot === '-') {
                return;
            }

            $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? auth()->user()?->plant_id);
            $prodDate = \Carbon\Carbon::parse($prodDatetime)->format('Y-m-d');

            $existing = \App\Models\CrossCutChecksheet::withoutGlobalScope('plant')
                ->with(['item' => fn ($q) => $q->withoutGlobalScope('plant')])
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->whereIn('no_lot', ChecksheetHelper::lotNumberVariants($noLot))
                ->where('production_shift', $prodShift)
                ->whereBetween('production_datetime', ["{$prodDate} 00:00:00", "{$prodDate} 23:59:59"])
                ->first(['id', 'item_id', 'qc_datetime', 'qc_shift', 'operator_initials', 'line']);

            if ($existing) {
                $partName = $existing->item?->name ?? 'part lain';
                $qcDate = $existing->qc_datetime ? \Carbon\Carbon::parse($existing->qc_datetime)->format('d/m/Y') : '-';
                $qcShift = trim((string) ($existing->qc_shift ?? '-'));
                $init = strtoupper(trim((string) ($existing->operator_initials ?? '-')));
                $lineInfo = filled($existing->line) ? " • Meja {$existing->line}" : '';
                $validator->errors()->add(
                    'no_lot',
                    "Tanggal Produksi, Shift Produksi, dan No Lot ini sudah digunakan oleh {$partName} (Diinput QC: {$qcDate} Shift {$qcShift} oleh {$init}{$lineInfo})."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'no_lot.required' => 'No Lot wajib diisi.',
            'no_lot.regex' => 'No Lot wajib berupa angka saja (tanpa titik, spasi, atau huruf).',
        ];
    }
}
