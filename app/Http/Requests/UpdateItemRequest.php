<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if (!auth()->check()) {
            return false;
        }

        // Standard roles allowed
        if (in_array(auth()->user()->role, ['admin', 'supervisor', 'kashift'])) {
            return true;
        }

        // Dynamic fallback: cek izin 'edit' dari menu Pengaturan
        return \App\Helpers\AppMenu::checkPermission('admin.items.index', 'edit')
            || \App\Helpers\AppMenu::checkPermission('admin.items.index', 'view');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $itemId = $item instanceof Item ? $item->id : $item;

        // Force resolution from form data if route parameter is missing or wrong
        if (!$itemId || !is_string($itemId)) {
            $itemId = $this->input('item_id');
        }

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'category_id' => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    $plantId = \App\Models\Plant::resolveId($this->input('plant')) ?? auth()->user()->plant_id;
                    $category = \App\Models\Category::find($value);
                    if ($category && $category->plant_id != $plantId) {
                        $fail('Kategori yang dipilih tidak terdaftar untuk plant ini.');
                    }
                },
            ],
            'plant' => 'required|string',
            'files' => 'nullable|array',
            'files.*' => 'mimes:pdf|max:10240', // Max 10MB per file
            'similar_part_file' => 'nullable|mimes:pdf|max:10240',
            'customer' => 'required|string',
            'part_number' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($itemId) {
                    if (!empty($value) && $value !== '-') {
                        $plantId = \App\Models\Plant::resolveId($this->input('plant')) ?? auth()->user()->plant_id;
                        $categoryId = $this->input('category_id');
                        $sapCode = $this->input('sap_code');
                        $customer = $this->input('customer');
                        
                        $query = Item::where('part_number', $value)
                            ->where('plant_id', $plantId)
                            ->where('category_id', $categoryId)
                            ->where('id', '!=', $itemId);
                            
                        if (!empty($sapCode) && $sapCode !== '-') {
                            $query->where('sap_code', $sapCode);
                        } else {
                            $query->where(function($q) {
                                $q->whereNull('sap_code')->orWhere('sap_code', '')->orWhere('sap_code', '-');
                            });
                        }

                        if (!empty($customer) && $customer !== '-') {
                            $query->where('customer', $customer);
                        } else {
                            $query->where(function($q) {
                                $q->whereNull('customer')->orWhere('customer', '')->orWhere('customer', '-');
                            });
                        }
                        
                        if ($query->exists()) {
                            $fail('Nomor Part, Kode SAP, dan Customer ini sudah terdaftar di kategori ini pada plant ini.');
                        }
                    }
                },
            ],
            'cavity' => 'nullable|integer|min:1',
            'weight_standard' => 'nullable|string|max:100',
            'sap_code' => [
                'nullable',
                'string',
                'max:100',
                function ($attribute, $value, $fail) use ($itemId) {
                    if (!empty($value) && $value !== '-') {
                        $plantId = \App\Models\Plant::resolveId($this->input('plant')) ?? auth()->user()->plant_id;
                        $categoryId = $this->input('category_id');
                        $partNumber = $this->input('part_number');
                        $customer = $this->input('customer');
                        
                        $query = Item::where('sap_code', $value)
                            ->where('plant_id', $plantId)
                            ->where('category_id', $categoryId)
                            ->where('id', '!=', $itemId);
                            
                        if (!empty($partNumber) && $partNumber !== '-') {
                            $query->where('part_number', $partNumber);
                        } else {
                            $query->where(function($q) {
                                $q->whereNull('part_number')->orWhere('part_number', '')->orWhere('part_number', '-');
                            });
                        }

                        if (!empty($customer) && $customer !== '-') {
                            $query->where('customer', $customer);
                        } else {
                            $query->where(function($q) {
                                $q->whereNull('customer')->orWhere('customer', '')->orWhere('customer', '-');
                            });
                        }
                        
                        if ($query->exists()) {
                            $fail('Nomor Part, Kode SAP, dan Customer ini sudah terdaftar di kategori ini pada plant ini.');
                        }
                    }
                },
            ],
            'defects' => 'nullable|string',
            'dimension_points' => 'nullable|array',
            'dimension_sizes' => 'nullable|array',
            'dimension_tolerances' => 'nullable|array',
            'dimension_mins' => 'nullable|array',
            'dimension_maxs' => 'nullable|array',
            'dimension_alat_ukur' => 'nullable|array',
            'standard_cycle_time' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama item wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'customer.required' => 'Customer wajib diisi.',
            'part_number.required' => 'Nomor Part wajib diisi.',
            'files.*.mimes' => 'File harus berformat PDF.',
            'files.*.max' => 'Ukuran file maksimal 10MB.',
            'similar_part_file.mimes' => 'File harus berformat PDF.',
            'similar_part_file.max' => 'Ukuran file maksimal 10MB.',
        ];
    }
}
