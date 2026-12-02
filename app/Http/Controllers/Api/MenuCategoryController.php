<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuCategory\StoreMenuCategoryRequest;
use App\Http\Requests\MenuCategory\UpdateMenuCategoryRequest;
use App\Http\Resources\MenuCategoryResource;
use App\Models\MenuCategory;
use App\Services\MenuCategoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuCategoryController extends Controller
{
    public function __construct(
        protected MenuCategoryService $menuCategoryService
    ) {}

    /**
     * Menampilkan daftar kategori.
     */
    public function index()
    {
        return MenuCategoryResource::collection(
            $this->menuCategoryService->getPublicCategories()
        );
    }

    /**
     * Menyimpan kategori baru.
     */
    public function store(
        StoreMenuCategoryRequest $request
    ): MenuCategoryResource {
        $category = $this->menuCategoryService->create(
            $request->validated()
        );

        return new MenuCategoryResource($category);
    }

    /**
     * Menampilkan detail kategori.
     */
    public function show(
        MenuCategory $menuCategory
    ): MenuCategoryResource {
        return new MenuCategoryResource($menuCategory);
    }

    /**
     * Memperbarui kategori.
     */
    public function update(
        UpdateMenuCategoryRequest $request,
        MenuCategory $menuCategory
    ): MenuCategoryResource {
        $category = $this->menuCategoryService->update(
            $menuCategory,
            $request->validated()
        );

        return new MenuCategoryResource($category);
    }

    public function destroy(MenuCategory $menuCategory)
    {
        try {
            $this->menuCategoryService->delete($menuCategory);

            return response()->json([
                'message' => 'Kategori menu berhasil dihapus.',
            ], 200);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    
}