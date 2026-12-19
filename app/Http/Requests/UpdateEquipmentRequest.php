<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'sometimes|required|exists:categories,id',
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('equipment', 'code')
                    ->ignore($this->route('equipment'))
                    ->whereNull('deleted_at'),
            ],
            'name' => 'sometimes|required|string|max:150',
            'status' => 'sometimes|required|in:aktif,nonaktif',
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
