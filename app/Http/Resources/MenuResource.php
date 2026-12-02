<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'image_path' => $this->image_path,

            'is_available' => $this->is_available,
            'is_active' => $this->is_active,
            'unavailable_reason' => $this->unavailable_reason,

            'category' => $this->whenLoaded(
                'category',
                fn() => [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ]
            ),

            'option_groups' => MenuOptionGroupResource::collection(
                $this->whenLoaded('optionGroups')
            ),

            'kitchen_station' => $this->kitchen_station,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}