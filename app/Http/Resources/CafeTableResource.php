<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CafeTableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'area_id' => $this->area_id,
            'table_code' => $this->table_code,
            'capacity' => $this->capacity,

            'position' => [
                'x' => $this->position_x,
                'y' => $this->position_y,
            ],

            'rotation' => $this->rotation,

            'is_reservable' => $this->is_reservable,
            'is_active' => $this->is_active,

            'area' => new AreaResource(
                $this->whenLoaded('area')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
