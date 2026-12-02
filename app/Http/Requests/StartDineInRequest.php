<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartDineInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'table_code' => [
                'required',
                'string',
                'max:30',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'table_code.required' => 'Kode meja wajib diisi.',
            'table_code.string' => 'Kode meja harus berupa teks.',
            'table_code.max' => 'Kode meja tidak valid.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'table_code' => strtoupper(
                trim((string) $this->input('table_code'))
            ),
        ]);
    }
}
