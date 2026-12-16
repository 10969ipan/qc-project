<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StorePlatingChecksheetRequest extends FormRequest
{
    use ValidatesChecksheetDefects;

    protected ?string $qrErrorType = null;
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
        $cleanQr = !empty($this->qrcode) ? trim((string) $this->qrcode) : null;
        // Mode Scan QR hanya sah apabila flag is_scanned aktif DAN string qrcode benar-benar terisi
        $isTrueScan = $this->boolean('is_scanned') && $cleanQr !== null && $cleanQr !== '';

        $rawPlatingDate = $isTrueScan ? ($this->input('qr_plating_date') ?? $this->input('plating_date')) : $this->input('plating_date');
        $rawPlatingShift = $isTrueScan ? ($this->input('qr_plating_shift') ?? $this->input('plating_shift')) : $this->input('plating_shift');
        $rawNoLot = $isTrueScan ? ($this->input('qr_no_lot') ?? $this->input('no_lot')) : $this->input('no_lot');

        $normNoLot = \App\Helpers\ChecksheetHelper::normalizeLotNumber($rawNoLot);
        $hasNoLot = filled($normNoLot);

        $this->merge([
            'plating_date' => !empty($rawPlatingDate) ? trim((string) $rawPlatingDate) : null,
            'plating_shift' => !empty($rawPlatingShift) ? trim((string) $rawPlatingShift) : null,
            'no_lot' => $normNoLot,
            'unique_code_id' => !empty($this->unique_code_id) ? $this->unique_code_id : null,
            'qrcode' => $cleanQr,
            'is_scanned' => $isTrueScan ? 1 : 0,
            'is_qr_verification' => $isTrueScan ? 1 : 0,
            'part_code' => !empty($this->part_code) ? $this->part_code : null,
            'supplier_id' => !empty($this->supplier_id) ? $this->supplier_id : null,
            'sap_code' => !empty($this->sap_code) ? $this->sap_code : null,
            'qrcode_verifikasi' => !empty($this->qrcode_verifikasi) ? $this->qrcode_verifikasi : null,
            'continued_from_id' => (!$isTrueScan && $hasNoLot && !empty($this->continued_from_id)) ? (int) $this->continued_from_id : null,
            'qty_leftover_out' => $isTrueScan ? 0 : max(0, (int) ($this->qty_leftover_out ?? 0)),
            'balance_usages' => $isTrueScan ? [] : array_values(array_filter(
                (array) ($this->balance_usages ?? []),
                fn ($row) => is_array($row) && !empty($row['balance_id']) && (int) ($row['qty_used'] ?? 0) > 0
            )),
        ]);
    }

    public function rules(): array
    {
        $isTrueScan = $this->boolean('is_scanned') && filled($this->qrcode);

        return [
            'item_id' => [
                'required',
                'exists:items,id',
                function ($attribute, $value, $fail) {
                    $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? request('plant')) ?? auth()->user()?->plant_id;
                    $item = \App\Models\Item::find($value);

                    if ($item && $item->plant_id != $plantId) {
                        $fail('Item yang dipilih tidak terdaftar untuk plant ini.');
                    }
                },
            ],
            'qrcode' => $this->boolean('is_scanned') ? 'required|string' : 'nullable|string',
            'qrcode_verifikasi' => 'nullable|string',
            'part_code' => $isTrueScan ? 'required|string' : 'nullable|string',
            'supplier_id' => $isTrueScan ? 'required|string' : 'nullable|string',
            'quantity' => $isTrueScan ? 'required|string' : 'nullable|string',
            'unique_code_id' => $isTrueScan
                ? ['required', 'string']
                : [
                    'nullable',
                    'string',
                    \Illuminate\Validation\Rule::unique('plating_checksheets', 'unique_code_id')->where(function ($query) {
                        if ($this->filled('sap_code')) {
                            $query->where('sap_code', $this->sap_code);
                        }
                        return $query->whereNotNull('unique_code_id');
                    }),
                ],
            'sap_code' => $isTrueScan ? 'required|string' : 'nullable|string',
            'plant' => 'required',
            'date' => 'required|date',
            'shift' => 'required|string',
            'injection_date' => $isTrueScan ? 'nullable|date' : 'required|date',
            'injection_shift' => $isTrueScan ? 'nullable|string' : 'required|string',
            'injection_initials' => $isTrueScan ? 'nullable|string' : 'required|string',
            'plating_date' => 'required|date',
            'plating_shift' => 'required|string',
            'no_lot' => 'required|regex:/^\d+$/',
            'line' => 'required|string',
            'total_qty' => $isTrueScan ? 'required|integer|min:1' : 'required|integer|min:0',
            'sampling_qty' => 'nullable|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => 'required|in:OK,NG',
            'operator_initials' => 'nullable|string',
            'remarks' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            ...$this->defectRules(),
            'next_proses' => [
                Rule::requiredIf(function () {
                    return $this->judgment === 'NG';
                }),
                'nullable',
                'string'
            ],
            'is_scanned' => 'nullable|boolean',
            'is_qr_verification' => 'nullable|boolean',
            'qr_fast_path' => 'nullable|boolean',
            'qr_lot_confirmed' => 'nullable|boolean',
            'confirm_shared_lot' => 'nullable|boolean',
            'continued_from_id' => 'nullable|integer|exists:plating_checksheets,id',
            'same_operator_reason' => 'nullable|string|max:255',
            'qty_leftover_out' => 'nullable|integer|min:0|max:1000000',
            'balance_usages' => 'nullable|array',
            'balance_usages.*.balance_id' => 'required|integer|distinct',
            'balance_usages.*.qty_used' => 'required|integer|min:1',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateDefectConsistency($validator);

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $itemId = $this->input('item_id');
            $platingDate = $this->input('plating_date');
            $platingShift = trim((string) $this->input('plating_shift', ''));
            $noLot = trim((string) $this->input('no_lot', ''));

            if ($this->boolean('is_qr_verification')) {
                $rawQr = (string) $this->input('qrcode', '');
                $parsedQr = \App\Services\PlatingChecksheetService::parseStrictPlatingQr($rawQr);
                if (!$parsedQr['valid']) {
                    $this->qrErrorType = 'format_error';
                    $validator->errors()->add('qrcode', $parsedQr['message']);
                    return;
                }

                // Pastikan keunikan QR di seluruh 6 modul (penting saat fast-path melewati GET resolve-qr-lot)
                $uniqCheck = \App\Http\Controllers\ItemController::inspectQrUniqueness($rawQr);
                if ($uniqCheck['status'] !== 200 || empty($uniqCheck['payload']['unique'])) {
                    $this->qrErrorType = ($uniqCheck['status'] === 200) ? 'duplicate_qr' : 'format_error';
                    $validator->errors()->add(
                        'unique_code_id',
                        (string) ($uniqCheck['payload']['message'] ?? 'QR Code sudah pernah digunakan.')
                    );
                    return;
                }

                if ($itemId) {
                    $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? 'karawang');
                    $identityError = \App\Services\PlatingChecksheetService::validateQrItemIdentity(
                        (string) $itemId,
                        (string) $parsedQr['part_code'],
                        (string) $parsedQr['sap_code'],
                        (bool) $parsedQr['is_cbt'],
                        $plantId ? (string) $plantId : null
                    );
                    if ($identityError !== null) {
                        $this->qrErrorType = 'item_conflict';
                        $validator->errors()->add('item_id', $identityError);
                        return;
                    }
                }

                if (!$itemId || !$platingDate || $platingShift === '' || $noLot === '') {
                    return;
                }

                $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? 'karawang');
                $normDate = \Carbon\Carbon::parse($platingDate)->format('Y-m-d');

                $manualRows = \App\Models\PlatingChecksheet::withoutGlobalScope('plant')
                    ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                    ->where('is_qr_verification', 0)
                    ->where('item_id', $itemId)
                    ->where('plating_date', $normDate)
                    ->where('plating_shift', $platingShift)
                    ->whereIn('no_lot', \App\Helpers\ChecksheetHelper::lotNumberVariants($noLot))
                    ->get(['id', 'qr_queue_closed_at']);

                if ($manualRows->isEmpty()) {
                    $this->qrErrorType = 'lot_missing';
                    $validator->errors()->add(
                        'no_lot',
                        'Data Checksheet Manual untuk part, tanggal produksi, shift, dan no lot ini belum tersedia. Silakan input Checksheet Manual terlebih dahulu sebelum melakukan Verifikasi QR.'
                    );
                    return;
                }

                if ($this->boolean('qr_fast_path') && !$this->boolean('qr_lot_confirmed')) {
                    $allClosed = $manualRows->every(fn ($row) => $row->qr_queue_closed_at !== null);
                    if ($allClosed) {
                        $this->qrErrorType = 'lot_closed';
                        $validator->errors()->add(
                            'no_lot',
                            'Antrean Verifikasi QR untuk lot ini sudah ditutup. Silakan pilih ulang lot tujuan.'
                        );
                    }
                }

                return;
            }

            if (!$itemId || !$platingDate || $platingShift === '' || $noLot === '') {
                return;
            }

            $plantId = \App\Models\Plant::resolveId($this->input('plant') ?? 'karawang');
            $normDate = \Carbon\Carbon::parse($platingDate)->format('Y-m-d');

            $existingStages = \App\Models\PlatingChecksheet::withoutGlobalScope('plant')
                ->when($plantId, fn ($q) => $q->where('plant_id', $plantId))
                ->where('is_qr_verification', 0)
                ->where('item_id', $itemId)
                ->where('plating_date', $normDate)
                ->where('plating_shift', $platingShift)
                ->whereIn('no_lot', \App\Helpers\ChecksheetHelper::lotNumberVariants($noLot))
                ->orderBy('id', 'asc')
                ->get(['id', 'date', 'shift', 'operator_initials']);

            if ($existingStages->isEmpty()) {
                // Jika tidak ada data sebelumnya namun continued_from_id dikirim, reset agar bersih
                if ($this->filled('continued_from_id')) {
                    $this->merge(['continued_from_id' => null]);
                }

                // 0. Blokir jika Tanggal + Shift + No Lot sudah digunakan oleh Part BERBEDA (kecuali dikonfirmasi satu set)
                $otherPartRow = \App\Models\PlatingChecksheet::findOtherPartLotRow(
                    $plantId,
                    $normDate,
                    $platingShift,
                    $noLot,
                    $itemId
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

                return;
            }

            // 1. Tanpa Mode Lanjutan: blokir keras untuk mencegah salah ketik No Lot
            if (!$this->filled('continued_from_id')) {
                $validator->errors()->add(
                    'no_lot',
                    'Data Checksheet Plating untuk Part, Tanggal Produksi, Shift Produksi, dan No Lot ini sudah ada. Gunakan tombol "Continue Lot" jika pengecekan lot belum selesai.'
                );
                return;
            }

            // 2. Mode Lanjutan: pastikan referensi ID memang berasal dari lot yang sama
            $continuedId = (int) $this->input('continued_from_id');
            if (!$existingStages->contains('id', $continuedId)) {
                $validator->errors()->add(
                    'no_lot',
                    'Referensi lanjutan lot tidak sesuai dengan identitas Part / Tanggal / Shift / No Lot yang dipilih.'
                );
                return;
            }

            // 3. Cegah inspector dengan Inisial dan Shift QC yang sama di tanggal yang sama melanjutkan datanya sendiri
            $incomingQcDate = \Carbon\Carbon::parse($this->input('date'))->format('Y-m-d');
            $incomingQcShift = trim((string) $this->input('shift', ''));
            $rawInitials = $this->input('operator_initials') ?: (auth()->user()->initials ?? '');
            $incomingInitials = strtoupper(trim((string) \App\Helpers\ChecksheetHelper::formatInitials($rawInitials)));

            $sameInspectorAndShift = $existingStages->first(function ($row) use ($incomingQcDate, $incomingQcShift, $incomingInitials) {
                $rowDate = $row->date ? $row->date->format('Y-m-d') : '';
                $rowShift = trim((string) ($row->shift ?? ''));
                $rowInit = strtoupper(trim((string) ($row->operator_initials ?? '')));

                return $rowDate === $incomingQcDate
                    && $rowShift === $incomingQcShift
                    && $incomingInitials !== ''
                    && $rowInit === $incomingInitials;
            });

            if ($sameInspectorAndShift) {
                $reason = trim((string) $this->input('same_operator_reason', ''));
                $currentRemarks = trim((string) $this->input('remarks', ''));
                $effectiveReason = $reason !== '' ? $reason : $currentRemarks;

                if (mb_strlen($effectiveReason) < 3) {
                    $validator->errors()->add(
                        'remarks',
                        "Data lot ini sudah pernah diinput oleh Inisial ({$incomingInitials}) pada Shift {$incomingQcShift} di tanggal yang sama. Harap isi alasan pada kolom Keterangan (minimal 3 karakter)."
                    );
                    return;
                }

                if ($reason !== '' && !str_contains($currentRemarks, $reason)) {
                    $tag = "[Continue Lot: {$reason}]";
                    $this->merge([
                        'remarks' => $currentRemarks !== '' ? "{$currentRemarks}\n{$tag}" : $tag,
                    ]);
                }
            }

            // Selalu tautkan ke baris induk (Tahap 1) agar rantai tahap rapi
            $this->merge(['continued_from_id' => (int) $existingStages->first()->id]);
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->qrErrorType !== null && ($this->expectsJson() || $this->ajax())) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Validasi QR gagal.',
                'error_type' => $this->qrErrorType,
                'errors' => $validator->errors()->toArray(),
            ], 422));
        }

        parent::failedValidation($validator);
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
            'qty_leftover_out.lte' => 'Qty Part Sisa tidak boleh melebihi Total OK.',
            'balance_usages.*.balance_id.distinct' => 'Lot sisa yang digabungkan tidak boleh duplikat.',
        ];
    }
}
