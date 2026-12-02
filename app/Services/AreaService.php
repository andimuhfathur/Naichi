<?php

namespace App\Services;

use App\Models\Area;
use Illuminate\Database\Eloquent\Collection;

class AreaService
{
    /**
     * Mendapatkan seluruh area aktif untuk pelanggan.
     */
    public function getActiveAreas(): Collection
    {
        return Area::query()
            ->where('is_active', true)
            ->orderBy('floor_number')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Mendapatkan seluruh area untuk admin.
     */
    public function getAllAreas(): Collection
    {
        return Area::query()
            ->orderBy('floor_number')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Membuat area baru.
     */
    public function createArea(array $data): Area
    {
        return Area::create($data);
    }

    /**
     * Memperbarui data area.
     */
    public function updateArea(Area $area, array $data): Area
    {
        $area->update($data);

        return $area->refresh();
    }
}