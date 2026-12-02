<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTableCombinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'cafe_table_ids' => [
                'sometimes',
                'required',
                'array',
                'min:2',
            ],

            'cafe_table_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('cafe_tables', 'id'),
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
            'name.required' => 'Nama kombinasi wajib diisi.',
            'name.max' => 'Nama kombinasi maksimal 100 karakter.',

            'cafe_table_ids.required' => 'Daftar meja wajib diisi.',
            'cafe_table_ids.array' => 'Daftar meja harus berupa array.',
            'cafe_table_ids.min' => 'Kombinasi minimal harus memiliki 2 meja.',

            'cafe_table_ids.*.exists' => 'Salah satu meja tidak ditemukan.',
            'cafe_table_ids.*.distinct' => 'Meja yang sama tidak boleh dipilih dua kali.',
        ];
    }
}