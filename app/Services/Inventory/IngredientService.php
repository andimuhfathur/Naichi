<?php

namespace App\Services\Inventory;

use App\Models\Ingredient;
use App\Models\IngredientUnit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class IngredientService
{
    public function paginate(int $perPage = 30): LengthAwarePaginator
    {
        return Ingredient::query()
            ->with(['baseUnit', 'stock'])
            ->orderBy('name')
            ->paginate(min(100, max(1, $perPage)));
    }

    public function find(Ingredient $ingredient): Ingredient
    {
        return $ingredient->load([
            'baseUnit',
            'stock',
        ]);
    }

    public function create(array $data): Ingredient
    {
        return DB::transaction(function () use ($data) {
            $unit = IngredientUnit::query()
                ->lockForUpdate()
                ->findOrFail($data['base_unit_id']);

            if (!$unit->is_active) {
                throw new RuntimeException(
                    'Satuan dasar yang dipilih tidak aktif.'
                );
            }

            $ingredient = Ingredient::create($data);

            return $ingredient->load('baseUnit');
        });
    }

    public function update(
        Ingredient $ingredient,
        array $data
    ): Ingredient {
        return DB::transaction(function () use ($ingredient, $data) {
            $ingredient = Ingredient::query()
                ->lockForUpdate()
                ->findOrFail($ingredient->id);

            if (isset($data['base_unit_id'])) {
                $newUnit = IngredientUnit::query()
                    ->lockForUpdate()
                    ->findOrFail($data['base_unit_id']);

                if (!$newUnit->is_active) {
                    throw new RuntimeException(
                        'Satuan dasar yang dipilih tidak aktif.'
                    );
                }

                if ($newUnit->dimension !== $ingredient->baseUnit()->value('dimension')) {
                    throw new RuntimeException(
                        'Dimensi satuan dasar tidak boleh berbeda.'
                    );
                }

                $hasStock = $ingredient->stock()
                    ->where('quantity_on_hand', '!=', 0)
                    ->exists();

                $hasMovements = $ingredient->stockMovements()->exists();

                if (
                    $newUnit->id !== $ingredient->base_unit_id &&
                    ($hasStock || $hasMovements)
                ) {
                    throw new RuntimeException(
                        'Satuan dasar tidak dapat diganti karena bahan sudah memiliki stok atau riwayat pergerakan stok.'
                    );
                }
            }

            $ingredient->update($data);

            return $ingredient->refresh()->load([
                'baseUnit',
                'stock',
            ]);
        });
    }

    public function deactivate(Ingredient $ingredient): Ingredient
    {
        return DB::transaction(function () use ($ingredient) {
            $ingredient = Ingredient::query()
                ->lockForUpdate()
                ->findOrFail($ingredient->id);

            $hasStock = $ingredient->stock()
                ->where('quantity_on_hand', '!=', 0)
                ->exists();

            if ($hasStock) {
                throw new RuntimeException(
                    'Bahan tidak dapat dinonaktifkan selama stoknya masih tersedia.'
                );
            }

            $ingredient->update(['is_active' => false]);

            return $ingredient->refresh();
        });
    }
}
