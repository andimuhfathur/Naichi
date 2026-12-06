<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        return [
            'supplier_code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('suppliers', 'supplier_code')->ignore($supplier?->id)],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'merchant_status' => ['sometimes', 'required', 'in:prioritas,normal,blacklist'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
