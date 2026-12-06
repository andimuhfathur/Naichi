<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ingredient_code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('ingredients', 'ingredient_code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'category' => [
                'nullable',
                'string',
                'max:100',
            ],

            'base_unit_id' => [
                'required',
                'integer',
                Rule::exists('ingredient_units', 'id')
                    ->where('is_active', true),
            ],

            'minimum_stock' => [
                'sometimes',
                'numeric',
                'min:0',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
