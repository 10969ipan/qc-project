<?php

namespace App\Http\Requests;

use App\Helpers\ChecksheetHelper;
use App\Models\PlatingChecksheet;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePlatingQrLotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && PlatingChecksheet::canManageQrLot(auth()->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plating_date' => !empty($this->plating_date) ? trim((string) $this->plating_date) : null,
            'plating_shift' => !empty($this->plating_shift) ? trim((string) $this->plating_shift) : null,
            'no_lot' => ChecksheetHelper::normalizeLotNumber($this->no_lot),
        ]);
    }

    public function rules(): array
    {
        return [
            'plating_date' => 'required|date',
            'plating_shift' => 'required|in:1,2,3',
            'no_lot' => 'required|regex:/^\d+$/|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'plating_date.required' => 'Tanggal Plating wajib diisi.',
            'plating_date.date' => 'Format Tanggal Plating tidak valid.',
            'plating_shift.required' => 'Shift Plating wajib dipilih.',
            'plating_shift.in' => 'Shift Plating harus 1, 2, atau 3.',
            'no_lot.required' => 'No Lot wajib diisi.',
            'no_lot.regex' => 'No Lot wajib berupa angka.',
        ];
    }
}
