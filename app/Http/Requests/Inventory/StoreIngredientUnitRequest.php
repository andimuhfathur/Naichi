<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIngredientUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'unit_code' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('ingredient_units', 'unit_code'),
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'symbol' => [
                'required',
                'string',
                'max:20',
            ],

            'dimension' => [
                'required',
                Rule::in(['weight', 'volume', 'count']),
            ],

            'conversion_factor' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
