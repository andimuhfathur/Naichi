<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $area = $this->route('area');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('areas', 'name')
                    ->where('floor_number', $this->input('floor_number', $area?->floor_number))
                    ->ignore($area?->id),
            ],

            'floor_number' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama area sudah digunakan pada lantai tersebut.',
            'name.max' => 'Nama area maksimal 100 karakter.',

            'floor_number.integer' => 'Nomor lantai harus berupa angka.',
            'floor_number.min' => 'Nomor lantai minimal 1.',

            'sort_order.integer' => 'Urutan area harus berupa angka.',
            'sort_order.min' => 'Urutan area tidak boleh negatif.',
        ];
    }
}