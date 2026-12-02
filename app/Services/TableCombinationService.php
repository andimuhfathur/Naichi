<?php

namespace App\Services;

use App\Models\CafeTable;
use App\Models\TableCombination;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TableCombinationService
{
    /**
     * Kombinasi aktif yang dapat dilihat pelanggan.
     */
    public function getPublicCombinations(): Collection
    {
        return TableCombination::query()
            ->where('is_active', true)
            ->whereHas('area', function ($query) {
                $query->where('is_active', true);
            })
            ->whereDoesntHave('cafeTables', function ($query) {
                $query->where('is_active', false)
                    ->orWhere('is_reservable', false);
            })
            ->with([
                'area',
                'cafeTables' => function ($query) {
                    $query->orderBy('table_code');
                },
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * Semua kombinasi untuk admin.
     */
    public function getAllCombinations(): Collection
    {
        return TableCombination::query()
            ->with(['area', 'cafeTables'])
            ->orderBy('area_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * Validasi anggota kombinasi.
     */
    private function validateTables(
        int $areaId,
        array $tableIds
    ): void {
        $tables = CafeTable::query()
            ->whereIn('id', $tableIds)
            ->get();

        if ($tables->count() !== count($tableIds)) {
            throw ValidationException::withMessages([
                'cafe_table_ids' => [
                    'Terdapat meja yang tidak ditemukan.',
                ],
            ]);
        }

        // Semua meja harus berada di area yang sama.
        if ($tables->contains(
            fn(CafeTable $table) => $table->area_id !== $areaId
        )) {
            throw ValidationException::withMessages([
                'cafe_table_ids' => [
                    'Semua meja harus berasal dari area yang sama.',
                ],
            ]);
        }

        // Semua meja harus aktif dan dapat direservasi.
        if ($tables->contains(
            fn(CafeTable $table) =>
            !$table->is_active || !$table->is_reservable
        )) {
            throw ValidationException::withMessages([
                'cafe_table_ids' => [
                    'Meja harus aktif dan dapat digunakan untuk reservasi.',
                ],
            ]);
        }

        // Mengambil prefix huruf dari kode meja.
        $prefixes = $tables->map(function (CafeTable $table) {
            preg_match('/^([A-Za-z]+)/', $table->table_code, $matches);

            return strtoupper($matches[1] ?? '');
        })->unique();

        // Semua meja harus memiliki prefix yang sama.
        if ($prefixes->count() !== 1 || $prefixes->contains('')) {
            throw ValidationException::withMessages([
                'cafe_table_ids' => [
                    'Kombinasi hanya diperbolehkan untuk meja dengan prefix huruf yang sama.',
                ],
            ]);
        }
    }

    /**
     * Membuat kombinasi baru.
     */
    public function createCombination(array $data): TableCombination
    {
        return DB::transaction(function () use ($data) {

            $tableIds = $data['cafe_table_ids'];

            $this->validateTables(
                $data['area_id'],
                $tableIds
            );

            $combination = TableCombination::create([
                'area_id' => $data['area_id'],
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $combination->cafeTables()->sync($tableIds);

            return $combination->load([
                'area',
                'cafeTables',
            ]);
        });
    }

    /**
     * Memperbarui kombinasi.
     */
    public function updateCombination(
        TableCombination $combination,
        array $data
    ): TableCombination {
        return DB::transaction(function () use ($combination, $data) {

            if (isset($data['cafe_table_ids'])) {
                $this->validateTables(
                    $combination->area_id,
                    $data['cafe_table_ids']
                );
            }

            $combination->update([
                'name' => $data['name'] ?? $combination->name,
                'is_active' => $data['is_active'] ?? $combination->is_active,
            ]);

            if (isset($data['cafe_table_ids'])) {
                $combination->cafeTables()->sync(
                    $data['cafe_table_ids']
                );
            }

            return $combination->refresh()->load([
                'area',
                'cafeTables',
            ]);
        });
    }

    /**
     * Menonaktifkan kombinasi.
     */
    public function deactivateCombination(
        TableCombination $combination
    ): TableCombination {
        $combination->update([
            'is_active' => false,
        ]);

        return $combination->refresh();
    }
}
