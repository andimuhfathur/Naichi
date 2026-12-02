<?php

namespace App\Http\Resources\Kitchen;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenStatusLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'previous_status' => $this->previous_status,

            'new_status' => $this->new_status,

            'notes' => $this->notes,

            'changed_at' => $this->changed_at,

            'changed_by' => $this->whenLoaded(
                'changedBy',
                fn() => $this->changedBy
                    ? [
                        'id' => $this->changedBy->id,
                        'nama' => $this->changedBy->nama,
                    ]
                    : null
            ),
        ];
    }
}
