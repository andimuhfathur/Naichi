<?php

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'purchase_code' => $this->purchase_code,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->supplier?->name,
            'purchase_location_id' => $this->purchase_location_id,
            'location' => $this->location?->name,
            'merchant_code' => $this->merchant_code,
            'merchant_status' => $this->merchant_status,
            'purchased_by' => $this->purchased_by,
            'received_by' => $this->received_by,
            'status' => $this->status,
            'purchase_channel' => $this->purchase_channel,
            'purchased_at' => $this->purchased_at,
            'received_at' => $this->received_at,
            'total_amount' => $this->total_amount,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'ingredient_id' => $item->ingredient_id,
                'ingredient' => $item->ingredient?->name,
                'ingredient_name' => $item->ingredient?->name,
                'quantity' => $item->quantity,
                'received_quantity' => $item->received_quantity,
                'remaining_quantity' => round((float) $item->quantity - (float) $item->received_quantity, 3),
                'received_base_quantity' => $item->received_base_quantity,
                'purchase_unit_name' => $item->purchase_unit_name,
                'base_quantity_per_unit' => $item->base_quantity_per_unit,
                'unit_price' => $item->unit_price,
                'subtotal' => $item->subtotal,
                'notes' => $item->notes,
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
