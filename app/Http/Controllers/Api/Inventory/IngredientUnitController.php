<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreIngredientUnitRequest;
use App\Http\Requests\Inventory\UpdateIngredientUnitRequest;
use App\Http\Resources\Inventory\IngredientUnitResource;
use App\Models\IngredientUnit;
use App\Services\Inventory\IngredientUnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RuntimeException;

class IngredientUnitController extends Controller
{
    public function __construct(
        protected IngredientUnitService $service
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return IngredientUnitResource::collection(
            $this->service->paginate()
        );
    }

    public function store(
        StoreIngredientUnitRequest $request
    ): JsonResponse {
        $unit = $this->service->create(
            $request->validated()
        );

        return (new IngredientUnitResource($unit))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        IngredientUnit $ingredientUnit
    ): IngredientUnitResource {
        return new IngredientUnitResource(
            $this->service->find($ingredientUnit)
        );
    }

    public function update(
        UpdateIngredientUnitRequest $request,
        IngredientUnit $ingredientUnit
    ): JsonResponse|IngredientUnitResource {
        try {
            $unit = $this->service->update(
                $ingredientUnit,
                $request->validated()
            );

            return new IngredientUnitResource($unit);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    public function destroy(
        IngredientUnit $ingredientUnit
    ): JsonResponse {
        try {
            $this->service->deactivate($ingredientUnit);

            return response()->json([
                'message' => 'Satuan berhasil dinonaktifkan.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }
    }
}
