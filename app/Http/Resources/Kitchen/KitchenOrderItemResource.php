<?php

namespace App\Http\Resources\Kitchen;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenOrderItemResource extends JsonResource
{
   public function toArray(Request $request): array
{
    $menu = $this->relationLoaded('menu')
        ? $this->menu
        : null;

    return [
        'id' => $this->id,
        'menu_id' => $this->menu_id,
        'menu_name' => $this->menu_name_snapshot,

        'kitchen_station' => $menu?->kitchen_station,

        'category' => $menu?->category
            ? [
                'id' => $menu->category->id,
                'name' => $menu->category->name,
            ]
            : null,

        'quantity' => $this->quantity,
        'notes' => $this->notes,
        'status' => $this->status,

        'options' => KitchenOrderItemOptionResource::collection(
            $this->whenLoaded('options')
        ),

        'cancellation' => [
            'reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at,
        ],

        'created_at' => $this->created_at,
        'updated_at' => $this->updated_at,

        'logs' => KitchenStatusLogResource::collection(
            $this->whenLoaded('kitchenStatusLogs')
        ),
    ];
}
}
