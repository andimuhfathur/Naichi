<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:5000'],
            'gps' => ['required', 'array'],
            'gps.latitude' => ['required', 'numeric', 'between:-90,90'],
            'gps.longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps.accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'gps.recorded_at' => ['nullable', 'date'],
            'gps.metadata' => ['nullable', 'array'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'integer', 'distinct', 'exists:purchase_items,id'],
            'items.*.received_quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
