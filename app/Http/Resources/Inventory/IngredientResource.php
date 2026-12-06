<?php

namespace App\Http\Resources\Inventory;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IngredientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ingredient_code' => $this->ingredient_code,
            'name' => $this->name,
            'category' => $this->category,
            'minimum_stock' => $this->minimum_stock,
            'description' => $this->description,
            'is_active' => $this->is_active,

            'base_unit' => $this->whenLoaded(
                'baseUnit',
                fn() => new IngredientUnitResource(
                    $this->baseUnit
                )
            ),

            'stock' => $this->whenLoaded(
                'stock',
                fn() => [
                    'quantity_on_hand' =>
                    $this->stock?->quantity_on_hand,
                ]
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
