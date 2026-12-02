<?php

namespace Database\Seeders;

use App\Models\IngredientUnit;
use Illuminate\Database\Seeder;

class IngredientUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'unit_code' => 'KG',
                'name' => 'Kilogram',
                'symbol' => 'kg',
                'dimension' => 'mass',
                'conversion_factor' => 1,
            ],
            [
                'unit_code' => 'G',
                'name' => 'Gram',
                'symbol' => 'g',
                'dimension' => 'mass',
                'conversion_factor' => 0.001,
            ],
            [
                'unit_code' => 'L',
                'name' => 'Liter',
                'symbol' => 'L',
                'dimension' => 'volume',
                'conversion_factor' => 1,
            ],
            [
                'unit_code' => 'ML',
                'name' => 'Mililiter',
                'symbol' => 'ml',
                'dimension' => 'volume',
                'conversion_factor' => 0.001,
            ],
            [
                'unit_code' => 'PCS',
                'name' => 'Pieces',
                'symbol' => 'pcs',
                'dimension' => 'count',
                'conversion_factor' => 1,
            ],
        ];

        foreach ($units as $unit) {
            IngredientUnit::updateOrCreate(
                ['unit_code' => $unit['unit_code']],
                [
                    ...$unit,
                    'is_active' => true,
                ]
            );
        }
    }
}
