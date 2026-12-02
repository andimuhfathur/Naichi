<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuOptionGroup;
use Illuminate\Support\Facades\DB;

class MenuOptionGroupService
{
    public function getByMenu(Menu $menu)
    {
        return $menu->optionGroups()
            ->with('options')
            ->orderBy('sort_order')
            ->get();
    }

    public function create(Menu $menu, array $data): MenuOptionGroup
    {
        return DB::transaction(function () use ($menu, $data) {
            $group = $menu->optionGroups()->create($data);

            return $group->load('options');
        });
    }

    public function update(
        MenuOptionGroup $group,
        array $data
    ): MenuOptionGroup {
        return DB::transaction(function () use ($group, $data) {
            $group->update($data);

            return $group->refresh()->load('options');
        });
    }

    public function getPublicByMenu(Menu $menu)
    {
        abort_unless(
            $menu->is_active && $menu->category()->where('is_active', true)->exists(),
            404
        );

        return $menu->optionGroups()
            ->with([
                'options' => fn($query) => $query
                    ->where('is_available', true)
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();
    }
}
