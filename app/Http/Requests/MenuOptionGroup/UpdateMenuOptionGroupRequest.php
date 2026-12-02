<?php

namespace App\Http\Requests\MenuOptionGroup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuOptionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $group = $this->route('menuOptionGroup');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('menu_option_groups', 'name')
                    ->where('menu_id', $group->menu_id)
                    ->ignore($group->id),
            ],

            'is_required' => [
                'sometimes',
                'boolean',
            ],

            'min_select' => [
                'sometimes',
                'integer',
                'min:0',
            ],

            'max_select' => [
                'sometimes',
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $group = $this->route('menuOptionGroup');

            $min = $this->input('min_select', $group->min_select);
            $max = $this->input('max_select', $group->max_select);

            if ($min > $max) {
                $validator->errors()->add(
                    'min_select',
                    'Jumlah minimum pilihan tidak boleh melebihi jumlah maksimum.'
                );
            }
        });
    }
}
