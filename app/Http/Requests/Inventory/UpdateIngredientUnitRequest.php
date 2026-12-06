<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIngredientUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unit = $this->route('ingredientUnit');

        return [
            'unit_code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('ingredient_units', 'unit_code')
                    ->ignore($unit?->id),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'symbol' => [
                'sometimes',
                'required',
                'string',
                'max:20',
            ],

            'dimension' => [
                'sometimes',
                'required',
                Rule::in(['weight', 'volume', 'count']),
            ],

            'conversion_factor' => [
                'sometimes',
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
