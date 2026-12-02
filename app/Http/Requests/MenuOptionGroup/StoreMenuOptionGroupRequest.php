<?php

namespace App\Http\Requests\MenuOptionGroup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMenuOptionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $menu = $this->route('menu');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('menu_option_groups', 'name')
                    ->where('menu_id', $menu->id),
            ],

            'is_required' => [
                'sometimes',
                'boolean',
            ],

            'min_select' => [
                'required',
                'integer',
                'min:0',
                'lte:max_select',
            ],

            'max_select' => [
                'required',
                'integer',
                'min:1',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
            ],
        ];
    }
}