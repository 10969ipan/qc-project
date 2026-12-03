<?php

namespace App\Traits;

trait ValidatesChecksheetDefects
{
    /**
     * Aturan validasi standar untuk pasangan input defect_types[] dan defect_quantities[].
     *
     * @return array<string, mixed>
     */
    protected function defectRules(): array
    {
        return [
            'defect_types' => 'nullable|array',
            'defect_types.*' => 'nullable|string|max:255',
            'defect_quantities' => 'nullable|array',
            'defect_quantities.*' => 'nullable|integer|min:0',
        ];
    }

    /**
     * Validasi konsistensi backend: jika judgment NG atau total_ng > 0,
     * minimal satu jenis defect dengan qty > 0 wajib dikirim.
     */
    protected function validateDefectConsistency($validator): void
    {
        $judgment = strtoupper(trim((string) $this->input('judgment', '')));
        $totalNg = (int) $this->input('total_ng', 0);
        $types = (array) $this->input('defect_types', []);
        $quantities = (array) $this->input('defect_quantities', []);

        $hasValidDefect = false;
        foreach ($types as $index => $type) {
            $qty = (int) ($quantities[$index] ?? 0);
            if (trim((string) $type) !== '' && $qty > 0) {
                $hasValidDefect = true;
                break;
            }
        }

        if (($judgment === 'NG' || $totalNg > 0) && !$hasValidDefect) {
            $validator->errors()->add(
                'defect_types',
                'Untuk hasil NG, minimal satu jenis defect wajib dipilih.'
            );
        }
    }

    /**
     * Kaitkan validasi konsistensi defect secara otomatis pada FormRequest.
     * FormRequest yang sudah memiliki withValidator() khusus dapat menimpa method ini
     * dan memanggil $this->validateDefectConsistency($validator) di dalam after().
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateDefectConsistency($validator);
        });
    }
}
