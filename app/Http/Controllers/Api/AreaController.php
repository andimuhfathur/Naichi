<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Http\Resources\AreaResource;
use App\Models\Area;
use App\Services\AreaService;
use Illuminate\Http\JsonResponse;

class AreaController extends Controller
{
    protected AreaService $areaService;

    public function __construct(AreaService $areaService)
    {
        $this->areaService = $areaService;
    }

    /**
     * Menampilkan area aktif untuk pelanggan.
     */
    public function index()
    {
        $areas = $this->areaService->getActiveAreas();

        return AreaResource::collection($areas);
    }

    /**
     * Menampilkan seluruh area untuk admin.
     */
    public function adminIndex()
    {
        $areas = $this->areaService->getAllAreas();

        return AreaResource::collection($areas);
    }

    /**
     * Membuat area baru.
     */
    public function store(StoreAreaRequest $request): JsonResponse
    {
        $area = $this->areaService->createArea(
            $request->validated()
        );

        return (new AreaResource($area))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Memperbarui area.
     */
    public function update(
        UpdateAreaRequest $request,
        Area $area
    ): AreaResource {
        $updatedArea = $this->areaService->updateArea(
            $area,
            $request->validated()
        );

        return new AreaResource($updatedArea);
    }
}