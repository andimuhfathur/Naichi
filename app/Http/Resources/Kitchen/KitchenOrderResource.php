<?php

namespace App\Http\Resources\Kitchen;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'order_code' => $this->order_code,

            'order_type' => $this->order_type,

            'status' => $this->status,

            'notes' => $this->notes,

            'created_at' => $this->created_at,

            'items' => KitchenOrderItemResource::collection(
                $this->whenLoaded(
                    'items',
                    fn() => $this->items
                )
            ),

            'table_codes' => $this->when(
                $this->relationLoaded('tableSession')
                    && $this->tableSession
                    && $this->tableSession->relationLoaded('tableSessionTables'),
                fn() => $this->tableSession
                    ->tableSessionTables
                    ->map(fn($allocation) => $allocation->cafeTable?->table_code)
                    ->filter()
                    ->values()
            ),
        ];
    }
}
