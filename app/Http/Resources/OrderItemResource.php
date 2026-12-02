<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'menu_id' => $this->menu_id,
            'menu_name' => $this->menu_name_snapshot,

            'unit_price' => $this->unit_price_snapshot,
            'quantity' => $this->quantity,

            'notes' => $this->notes,
            'status' => $this->status,

            'options' => $this->whenLoaded(
                'options',
                fn() => $this->options->map(fn($option) => [
                    'id' => $option->id,
                    'menu_option_id' => $option->menu_option_id,
                    'name' => $option->option_name_snapshot,
                    'additional_price' =>
                    $option->additional_price_snapshot,
                    'quantity' => $option->quantity,
                ])
            ),
        ];
    }
}