<?php

namespace App\Services;

use App\Models\Area;
use App\Models\CafeTable;
use Illuminate\Database\Eloquent\Collection;

class CafeTableService
{
    /**
     * Daftar meja aktif untuk pelanggan.
     */
    public function getPublicTables(): Collection
    {
        return CafeTable::query()
            ->where('is_active', true)
            ->whereHas('area', function ($query) {
                $query->where('is_active', true);
            })
            ->with('area')
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Daftar meja pada area tertentu.
     */
    public function getTablesByArea(Area $area): Collection
    {
        abort_unless($area->is_active, 404);

        return $area->cafeTables()
            ->where('is_active', true)
            ->with('area')
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Detail meja untuk pelanggan.
     */
    public function getPublicTable(CafeTable $table): CafeTable
    {
        return CafeTable::query()
            ->where('is_active', true)
            ->whereHas('area', function ($query) {
                $query->where('is_active', true);
            })
            ->with('area')
            ->findOrFail($table->id);
    }

    /**
     * Daftar seluruh meja untuk admin.
     */
    public function getAllTables(): Collection
    {
        return CafeTable::query()
            ->with('area')
            ->orderBy('area_id')
            ->orderBy('table_code')
            ->get();
    }

    /**
     * Membuat meja baru.
     */
    public function createTable(array $data): CafeTable
    {
        $table = CafeTable::create($data);

        return $table->load('area');
    }

    /**
     * Memperbarui meja.
     */
    public function updateTable(
        CafeTable $table,
        array $data
    ): CafeTable {
        $table->update($data);

        return $table->refresh()->load('area');
    }
}
