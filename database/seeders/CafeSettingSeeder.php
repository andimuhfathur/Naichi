<?php

namespace Database\Seeders;

use App\Models\CafeSetting;
use Illuminate\Database\Seeder;

class CafeSettingSeeder extends Seeder
{
    public function run(): void
    {
        CafeSetting::firstOrCreate(
            ['id' => 1],
            [
                'tax_enabled' => false,
                'tax_rate' => 0,

                'service_charge_enabled' => false,
                'service_charge_rate' => 0,

                'updated_by' => null,
            ]
        );
    }
}