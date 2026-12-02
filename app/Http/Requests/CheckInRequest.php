<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Check-in customer tidak membutuhkan login admin.
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_code' => [
                'required',
                'string',
                'max:50',
            ],

            'table_code' => [
                'required',
                'string',
                'max:30',
                'exists:cafe_tables,table_code',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'booking_code.required' => 'Booking code wajib diisi.',
            'booking_code.string' => 'Booking code harus berupa teks.',
            'booking_code.max' => 'Booking code tidak valid.',

            'table_code.required' => 'Kode meja wajib diisi.',
            'table_code.string' => 'Kode meja harus berupa teks.',
            'table_code.max' => 'Kode meja tidak valid.',
            'table_code.exists' => 'Meja tidak ditemukan.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'booking_code' => strtoupper(
                trim((string) $this->input('booking_code'))
            ),

            'table_code' => strtoupper(
                trim((string) $this->input('table_code'))
            ),
        ]);
    }
}
