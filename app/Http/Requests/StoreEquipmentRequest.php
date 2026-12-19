<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('equipment', 'code')->whereNull('deleted_at'),
            ],
            'name' => 'required|string|max:150',
            'status' => 'required|in:aktif,nonaktif',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'code' => 'kode peralatan',
            'name' => 'nama peralatan',
            'status' => 'status',
        ];
    }
}
