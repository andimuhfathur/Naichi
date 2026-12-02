<?php

namespace App\Services;

use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use Illuminate\Support\Facades\DB;

class MenuOptionService
{
    public function create(
        MenuOptionGroup $group,
        array $data
    ): MenuOption {
        return DB::transaction(function () use ($group, $data) {
            $option = $group->options()->create($data);

            return $option;
        });
    }

    public function update(
        MenuOption $option,
        array $data
    ): MenuOption {
        return DB::transaction(function () use ($option, $data) {
            $option->update($data);

            return $option->refresh();
        });
    }
}
