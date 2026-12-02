<?php

namespace App\Services;

use App\Models\CafeSetting;
use Illuminate\Support\Facades\DB;

class CafeSettingService
{
    private function defaults(): array
    {
        return [
            'tax_enabled' => false,
            'tax_rate' => 0,
            'service_charge_enabled' => false,
            'service_charge_rate' => 0,
            'updated_by' => null,
        ];
    }

    public function getSettings(): CafeSetting
    {
        return CafeSetting::firstOrCreate(
            [],
            $this->defaults()
        );
    }

    public function updateSettings(
        array $data,
        ?int $userId
    ): CafeSetting {
        return DB::transaction(function () use ($data, $userId) {

            $setting = CafeSetting::query()
                ->lockForUpdate()
                ->first();

            if (!$setting) {
                $setting = CafeSetting::create(
                    $this->defaults()
                );
            }

            $setting->fill($data);
            $setting->updated_by = $userId;

            $setting->save();

            return $setting->refresh();
        });
    }
}