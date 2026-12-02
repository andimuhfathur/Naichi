<?php

namespace App\Services;

use App\Models\MenuCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MenuCategoryService
{
    /**
     * Mengambil daftar kategori menu.
     */
    public function paginate(): LengthAwarePaginator
    {
        return MenuCategory::query()
            ->withCount('menus')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);
    }

    /**
     * Membuat kategori menu baru.
     */
    public function create(array $data): MenuCategory
    {
        return DB::transaction(function () use ($data) {
            return MenuCategory::create($data);
        });
    }

    /**
     * Memperbarui kategori menu.
     */
    public function update(
        MenuCategory $category,
        array $data
    ): MenuCategory {
        return DB::transaction(function () use ($category, $data) {
            $category->update($data);

            return $category->refresh();
        });
    }

    public function delete(MenuCategory $category): void
    {
        if ($category->menus()->exists()) {
            throw new \RuntimeException(
                'Kategori tidak dapat dihapus karena masih memiliki menu.'
            );
        }

        $category->delete();
    }

    public function getPublicCategories()
    {
        return MenuCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }
}
