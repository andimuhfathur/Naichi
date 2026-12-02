<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableCombinationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'area_id' => $this->area_id,
            'name' => $this->name,
            'is_active' => $this->is_active,

            'area' => new AreaResource(
                $this->whenLoaded('area')
            ),

            'tables' => CafeTableResource::collection(
                $this->whenLoaded('cafeTables')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}