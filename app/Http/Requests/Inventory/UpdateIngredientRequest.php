<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ingredient = $this->route('ingredient');

        return [
            'ingredient_code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('ingredients', 'ingredient_code')
                    ->ignore($ingredient?->id),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'category' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'base_unit_id' => [
                'sometimes',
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
                'sometimes',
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
