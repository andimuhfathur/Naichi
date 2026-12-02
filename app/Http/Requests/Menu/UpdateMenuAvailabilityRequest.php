<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_available' => [
                'required',
                'boolean',
            ],

            'unavailable_reason' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }
}