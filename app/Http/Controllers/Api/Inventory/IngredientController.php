<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreIngredientRequest;
use App\Http\Requests\Inventory\UpdateIngredientRequest;
use App\Http\Resources\Inventory\IngredientResource;
use App\Models\Ingredient;
use App\Services\Inventory\IngredientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;
use RuntimeException;

class IngredientController extends Controller
{
    public function __construct(
        protected IngredientService $service
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(100, max(1, $request->integer('per_page', 30)));

        return IngredientResource::collection(
            $this->service->paginate($perPage)
        );
    }

    public function store(
        StoreIngredientRequest $request
    ): JsonResponse {
        $ingredient = $this->service->create(
            $request->validated()
        );

        return (new IngredientResource($ingredient))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Ingredient $ingredient
    ): IngredientResource {
        return new IngredientResource(
            $this->service->find($ingredient)
        );
    }

    public function update(
        UpdateIngredientRequest $request,
        Ingredient $ingredient
    ): JsonResponse|IngredientResource {
        try {
            $updated = $this->service->update(
                $ingredient,
                $request->validated()
            );

            return new IngredientResource($updated);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    public function destroy(
        Ingredient $ingredient
    ): JsonResponse {
        try {
            $this->service->deactivate($ingredient);

            return response()->json([
                'message' => 'Bahan berhasil dinonaktifkan.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }
    }
}
