<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MenuService
{
    public function paginate(): LengthAwarePaginator
    {
        return Menu::query()
            ->with(['category'])
            ->withCount('optionGroups')
            ->orderBy('name')
            ->paginate(15);
    }

    public function find(Menu $menu): Menu
    {
        return $menu->load([
            'category',
            'optionGroups.options',
        ]);
    }

    public function create(array $data): Menu
    {
        return DB::transaction(function () use ($data) {
            $menu = Menu::create($data);

            return $menu->load('category');
        });
    }

    public function update(Menu $menu, array $data): Menu
    {
        return DB::transaction(function () use ($menu, $data) {
            $menu->update($data);

            return $menu->refresh()->load('category');
        });
    }

    public function updateAvailability(
        Menu $menu,
        array $data,
        int $userId
    ): Menu {
        return DB::transaction(function () use ($menu, $data, $userId) {
            $menu->update([
                'is_available' => $data['is_available'],

                'unavailable_reason' => $data['is_available']
                    ? null
                    : ($data['unavailable_reason'] ?? null),

                'availability_updated_by' => $userId,
                'availability_updated_at' => now(),
            ]);

            return $menu->refresh()->load('category');
        });
    }

    public function deactivate(Menu $menu): Menu
    {
        return DB::transaction(function () use ($menu) {
            $menu->update([
                'is_active' => false,
                'is_available' => false,
            ]);

            return $menu->refresh()->load('category');
        });
    }

    public function paginatePublic(): LengthAwarePaginator
    {
        return Menu::query()
            ->where('is_active', true)
            ->with([
                'category' => fn($query) => $query
                    ->where('is_active', true),

                'optionGroups.options' => fn($query) => $query
                    ->where('is_available', true),
            ])
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('name')
            ->paginate(15);
    }

    public function findPublic(Menu $menu): Menu
    {
        return Menu::query()
            ->where('is_active', true)
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->with([
                'category',
                'optionGroups.options' => fn($query) => $query
                    ->where('is_available', true),
            ])
            ->findOrFail($menu->id);
    }
}
