<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuOption\StoreMenuOptionRequest;
use App\Http\Requests\MenuOption\UpdateMenuOptionRequest;
use App\Http\Resources\MenuOptionResource;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Services\MenuOptionService;

class MenuOptionController extends Controller
{
    public function __construct(
        protected MenuOptionService $optionService
    ) {}

    public function store(
        StoreMenuOptionRequest $request,
        MenuOptionGroup $menuOptionGroup
    ) {
        $option = $this->optionService->create(
            $menuOptionGroup,
            $request->validated()
        );

        return (new MenuOptionResource($option))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMenuOptionRequest $request,
        MenuOption $menuOption
    ): MenuOptionResource {
        $option = $this->optionService->update(
            $menuOption,
            $request->validated()
        );

        return new MenuOptionResource($option);
    }
}