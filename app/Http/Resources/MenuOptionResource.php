<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'additional_price' => $this->additional_price,
            'is_available' => $this->is_available,
            'sort_order' => $this->sort_order,
        ];
    }
}