<?php

namespace App\Http\Requests;

use App\Traits\ValidatesChecksheetDefects;
use Illuminate\Foundation\Http\FormRequest;

class StoreSortirChecksheetRequest extends FormRequest
{
    use ValidatesChecksheetDefects;
    public function authorize(): bool
    {
        return auth()->check() && !in_array(auth()->user()->role, ['manager', 'asst_manager']);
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
            'source_type' => 'required|in:sub_assy,in_process',
            'plant' => 'required',
            'source_id' => 'required|integer',
            'date' => 'required|date',
            'shift' => 'required|string',
            'line' => 'nullable|string',
            'total_qty' => 'required|integer|min:0',
            'sampling_qty' => 'required|integer|min:0',
            'total_ok' => 'required|integer|min:0',
            'total_ng' => 'required|integer|min:0',
            'judgment' => [
                'required',
                'in:OK,NG',
                function ($attribute, $value, $fail) {
                    if (request('total_ng') > 0 && $value !== 'NG') {
                        $fail('Untuk hasil sortir dengan NG > 0, Judgment harus NG.');
                    }
                }
            ],
            'operator_initials' => 'nullable|string',
            'remarks' => 'nullable|string',
            'cycle_time' => 'nullable|integer',
            ...$this->defectRules(),
            'next_proses' => 'required_if:judgment,NG|nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'next_proses.required_if' => 'Untuk hasil NG, Next Proses wajib dipilih.',
        ];
    }
}
