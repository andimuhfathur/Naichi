<?php

namespace App\Http\Requests\MenuOption;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'additional_price' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'is_available' => [
                'sometimes',
                'boolean',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}
