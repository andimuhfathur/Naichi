<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuOptionGroup\StoreMenuOptionGroupRequest;
use App\Http\Requests\MenuOptionGroup\UpdateMenuOptionGroupRequest;
use App\Http\Resources\MenuOptionGroupResource;
use App\Models\Menu;
use App\Models\MenuOptionGroup;
use App\Services\MenuOptionGroupService;
use Illuminate\Http\JsonResponse;

class MenuOptionGroupController extends Controller
{
    public function __construct(
        protected MenuOptionGroupService $groupService
    ) {}

    public function index(Menu $menu)
    {
        $groups = $this->groupService->getPublicByMenu($menu);

        return MenuOptionGroupResource::collection($groups);
    }

    public function store(
        StoreMenuOptionGroupRequest $request,
        Menu $menu
    ): JsonResponse {
        $group = $this->groupService->create(
            $menu,
            $request->validated()
        );

        return (new MenuOptionGroupResource($group))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMenuOptionGroupRequest $request,
        MenuOptionGroup $menuOptionGroup
    ): MenuOptionGroupResource {
        $group = $this->groupService->update(
            $menuOptionGroup,
            $request->validated()
        );

        return new MenuOptionGroupResource($group);
    }

    
}