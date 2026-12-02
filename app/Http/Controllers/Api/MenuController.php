<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\StoreMenuRequest;
use App\Http\Requests\Menu\UpdateMenuRequest;
use App\Http\Requests\Menu\UpdateMenuAvailabilityRequest;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    public function __construct(
        protected MenuService $menuService
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return MenuResource::collection(
            $this->menuService->paginatePublic()
        );
    }

    public function show(Menu $menu): MenuResource
    {
        return new MenuResource(
            $this->menuService->findPublic($menu)
        );
    }

    public function store(StoreMenuRequest $request): JsonResponse
    {
        $menu = $this->menuService->create(
            $request->validated()
        );

        return (new MenuResource($menu))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMenuRequest $request,
        Menu $menu
    ): MenuResource {
        $updatedMenu = $this->menuService->update(
            $menu,
            $request->validated()
        );

        return new MenuResource($updatedMenu);
    }

    public function updateAvailability(
        UpdateMenuAvailabilityRequest $request,
        Menu $menu
    ): MenuResource {
        $updatedMenu = $this->menuService->updateAvailability(
            $menu,
            $request->validated(),
            (int) $request->user()->id
        );

        return new MenuResource($updatedMenu);
    }

    public function destroy(Menu $menu): JsonResponse
    {
        $this->menuService->deactivate($menu);

        return response()->json([
            'message' => 'Menu berhasil dinonaktifkan.',
        ], 200);
    }
}