<?php

namespace App\Http\Requests;

use App\Services\PlatingBalanceService;
use Illuminate\Foundation\Http\FormRequest;

class StorePlatingBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || !PlatingBalanceService::canManageBalance($user)) {
            return false;
        }

        if ($user->role !== 'admin') {
            $plant = $user->plant;
            if (!$plant || strtolower((string) $plant->code) !== 'karawang') {
                return false;
            }
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'plating_shift' => trim((string) ($this->input('plating_shift') ?? '')),
            'no_lot' => \App\Helpers\ChecksheetHelper::normalizeLotNumber((string) ($this->input('no_lot') ?? '')) ?? '',
            'remarks' => $this->input('remarks') !== null ? trim((string) $this->input('remarks')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'item_id' => 'required|uuid|exists:items,id',
            'plating_date' => 'required|date|before_or_equal:today',
            'plating_shift' => 'required|string|in:1,2,3',
            'no_lot' => 'required|string|max:50|regex:/^\d+$/',
            'qty_sisa' => 'required|integer|min:1|max:1000000',
            'remarks' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'item_id.required' => 'Item Part wajib dipilih.',
            'item_id.exists' => 'Item Part tidak ditemukan.',
            'plating_date.required' => 'Tanggal Plating wajib diisi.',
            'plating_date.before_or_equal' => 'Tanggal Plating tidak boleh melebihi hari ini.',
            'plating_shift.required' => 'Shift Plating wajib dipilih.',
            'plating_shift.in' => 'Shift Plating harus 1, 2, atau 3.',
            'no_lot.required' => 'No Lot wajib diisi.',
            'no_lot.max' => 'No Lot maksimal 50 karakter.',
            'no_lot.regex' => 'No Lot wajib berupa angka, bukan huruf atau simbol.',
            'qty_sisa.required' => 'Qty Sisa wajib diisi.',
            'qty_sisa.integer' => 'Qty Sisa harus berupa angka bulat.',
            'qty_sisa.min' => 'Qty Sisa minimal 1 pcs.',
        ];
    }
}
