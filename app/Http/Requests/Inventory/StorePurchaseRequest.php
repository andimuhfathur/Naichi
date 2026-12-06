<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'purchase_location_id' => ['nullable', 'required_if:purchase_channel,pasar_basah_subuh,toko_grosir_kering,pemasok_rutin', 'integer', 'exists:purchase_locations,id'],
            'merchant_code' => ['nullable', 'string', 'max:30'],
            'merchant_status' => ['nullable', 'in:prioritas,normal,blacklist'],
            'purchase_channel' => ['required', 'in:pasar_basah_subuh,toko_grosir_kering,pemasok_rutin,online'],
            'purchased_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'gps' => ['required_with:purchase_location_id', 'array'],
            'gps.latitude' => ['required_with:purchase_location_id', 'numeric', 'between:-90,90'],
            'gps.longitude' => ['required_with:purchase_location_id', 'numeric', 'between:-180,180'],
            'gps.accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'gps.recorded_at' => ['nullable', 'date'],
            'gps.metadata' => ['nullable', 'array'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.purchase_unit_name' => ['required', 'string', 'max:50'],
            'items.*.base_quantity_per_unit' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
