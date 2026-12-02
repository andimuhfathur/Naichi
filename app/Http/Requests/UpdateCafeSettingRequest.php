<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCafeSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tax_enabled' => [
                'required',
                'boolean',
            ],

            'tax_rate' => [
                'required',
                'numeric',
                'decimal:0,2',
                'between:0,100',
            ],

            'service_charge_enabled' => [
                'required',
                'boolean',
            ],

            'service_charge_rate' => [
                'required',
                'numeric',
                'decimal:0,2',
                'between:0,100',
            ],
        ];
    }
}