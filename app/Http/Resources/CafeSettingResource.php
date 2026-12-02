<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CafeSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tax' => [
                'enabled' => $this->tax_enabled,
                'rate' => $this->tax_rate,
            ],

            'service_charge' => [
                'enabled' => $this->service_charge_enabled,
                'rate' => $this->service_charge_rate,
            ],

            'updated_by' => $this->updated_by,
            'updated_at' => $this->updated_at,
        ];
    }
}