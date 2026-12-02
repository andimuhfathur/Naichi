<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pemesanan pelanggan melalui QR meja bersifat public.
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => [
                'required',
                'array',
                'min:1',
                'max:50',
            ],

            'items.*' => [
                'required',
                'array:menu_id,quantity,notes,options',
            ],

            'items.*.menu_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:99',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:500',
            ],

            'items.*.options' => [
                'sometimes',
                'array',
                'max:20',
            ],

            'items.*.options.*' => [
                'required',
                'array:menu_option_id,quantity',
            ],

            'items.*.options.*.menu_option_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'items.*.options.*.quantity' => [
                'sometimes',
                'integer',
                'min:1',
                'max:99',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' =>
            'Pesanan minimal harus memiliki satu menu.',

            'items.min' =>
            'Pesanan minimal harus memiliki satu menu.',

            'items.max' =>
            'Maksimal 50 jenis menu dalam satu pesanan.',

            'items.*.menu_id.required' =>
            'ID menu wajib diisi.',

            'items.*.quantity.min' =>
            'Jumlah menu minimal satu.',

            'items.*.options.*.menu_option_id.required' =>
            'ID opsi menu wajib diisi.',
        ];
    }
}