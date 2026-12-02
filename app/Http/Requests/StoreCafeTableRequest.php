<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCafeTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'area_id' => [
                'required',
                'integer',
                Rule::exists('areas', 'id')
                    ->where('is_active', true),
            ],

            'table_code' => [
                'required',
                'string',
                'max:20',
                'unique:cafe_tables,table_code',
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
                'max:32767',
            ],

            'position_x' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.99',
            ],

            'position_y' => [
                'required',
                'numeric',
                'min:0',
                'max:999999.99',
            ],

            'rotation' => [
                'sometimes',
                'numeric',
                'between:0,360',
            ],

            'is_reservable' => [
                'sometimes',
                'boolean',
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
            'area_id.required' => 'Area wajib dipilih.',
            'area_id.exists' => 'Area tidak ditemukan atau sudah tidak aktif.',

            'table_code.required' => 'Kode meja wajib diisi.',
            'table_code.unique' => 'Kode meja sudah digunakan.',
            'table_code.max' => 'Kode meja maksimal 20 karakter.',

            'capacity.required' => 'Kapasitas meja wajib diisi.',
            'capacity.min' => 'Kapasitas meja minimal 1 orang.',
            'capacity.max' => 'Kapasitas meja melebihi batas yang diizinkan.',

            'position_x.required' => 'Posisi X wajib diisi.',
            'position_x.numeric' => 'Posisi X harus berupa angka.',
            'position_x.min' => 'Posisi X tidak boleh negatif.',

            'position_y.required' => 'Posisi Y wajib diisi.',
            'position_y.numeric' => 'Posisi Y harus berupa angka.',
            'position_y.min' => 'Posisi Y tidak boleh negatif.',

            'rotation.between' => 'Rotasi harus berada di antara 0 sampai 360 derajat.',
        ];
    }
}