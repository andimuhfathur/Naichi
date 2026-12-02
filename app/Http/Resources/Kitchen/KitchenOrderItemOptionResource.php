<?php

namespace App\Http\Resources\Kitchen;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenOrderItemOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'option_name' => $this->option_name_snapshot,

            'additional_price' => $this->additional_price_snapshot,

            'quantity' => $this->quantity,
        ];
    }
}
