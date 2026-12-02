<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,

            'table_session_id' => $this->table_session_id,
            'order_type' => $this->order_type,
            'status' => $this->status,

            'summary' => [
                'subtotal' => $this->subtotal,

                'tax' => [
                    'rate' => $this->tax_rate_snapshot,
                    'amount' => $this->tax_amount,
                ],

                'service_charge' => [
                    'rate' => $this->service_rate_snapshot,
                    'amount' => $this->service_amount,
                ],

                'total' => $this->total_amount,
            ],

            'notes' => $this->notes,

            'items' => OrderItemResource::collection(
                $this->whenLoaded('items')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
