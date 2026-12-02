<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableAvailabilityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'area_id' => $this->resource['area_id'],
            'area_name' => $this->resource['area_name'],
            'table_code' => $this->resource['table_code'],
            'capacity' => $this->resource['capacity'],

            'position' => [
                'x' => $this->resource['position_x'],
                'y' => $this->resource['position_y'],
                'rotation' => $this->resource['rotation'],
            ],

            'is_reservable' => $this->resource['is_reservable'],
            'availability_status' => $this->resource['availability_status'],
            'is_available' => $this->resource['is_available'],
        ];
    }
}