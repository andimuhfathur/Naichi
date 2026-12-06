<?php

namespace App\Services\Inventory;

use App\Models\IngredientUnit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class IngredientUnitService
{
    public function paginate(): LengthAwarePaginator
    {
        return IngredientUnit::query()
            ->withCount('ingredients')
            ->orderBy('name')
            ->paginate(15);
    }

    public function find(IngredientUnit $unit): IngredientUnit
    {
        return $unit->loadCount('ingredients');
    }

    public function create(array $data): IngredientUnit
    {
        return DB::transaction(function () use ($data) {
            return IngredientUnit::create($data);
        });
    }

    public function update(
        IngredientUnit $unit,
        array $data
    ): IngredientUnit {
        return DB::transaction(function () use ($unit, $data) {
            $unit = IngredientUnit::query()
                ->lockForUpdate()
                ->findOrFail($unit->id);

            $hasIngredients = $unit->ingredients()->exists();

            if (
                $hasIngredients &&
                isset($data['dimension']) &&
                $data['dimension'] !== $unit->dimension
            ) {
                throw new RuntimeException(
                    'Dimensi satuan tidak dapat diubah karena sudah digunakan bahan.'
                );
            }

            if (
                $hasIngredients &&
                isset($data['conversion_factor']) &&
                (string) $data['conversion_factor'] !==
                (string) $unit->conversion_factor
            ) {
                throw new RuntimeException(
                    'Faktor konversi tidak dapat diubah karena satuan sudah digunakan bahan.'
                );
            }

            $unit->update($data);

            return $unit->refresh()->loadCount('ingredients');
        });
    }

    public function deactivate(IngredientUnit $unit): IngredientUnit
    {
        return DB::transaction(function () use ($unit) {
            $unit = IngredientUnit::query()
                ->lockForUpdate()
                ->findOrFail($unit->id);

            if ($unit->ingredients()->exists()) {
                throw new RuntimeException(
                    'Satuan tidak dapat dinonaktifkan karena masih digunakan bahan.'
                );
            }

            $unit->update(['is_active' => false]);

            return $unit->refresh();
        });
    }
}
