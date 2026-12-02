<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCafeTableRequest;
use App\Http\Requests\UpdateCafeTableRequest;
use App\Http\Resources\CafeTableResource;
use App\Models\Area;
use App\Models\CafeTable;
use App\Services\CafeTableService;
use Illuminate\Http\JsonResponse;

class CafeTableController extends Controller
{
    protected CafeTableService $cafeTableService;

    public function __construct(CafeTableService $cafeTableService)
    {
        $this->cafeTableService = $cafeTableService;
    }

    /**
     * Menampilkan meja aktif untuk pelanggan.
     */
    public function index()
    {
        $tables = $this->cafeTableService->getPublicTables();

        return CafeTableResource::collection($tables);
    }

    /**
     * Menampilkan meja berdasarkan area.
     */
    public function indexByArea(Area $area)
    {
        $tables = $this->cafeTableService->getTablesByArea($area);

        return CafeTableResource::collection($tables);
    }

    /**
     * Menampilkan detail meja untuk pelanggan.
     */
    public function show(CafeTable $table): CafeTableResource
    {
        $table = $this->cafeTableService->getPublicTable($table);

        return new CafeTableResource($table);
    }

    /**
     * Menampilkan seluruh meja untuk admin.
     */
    public function adminIndex()
    {
        $tables = $this->cafeTableService->getAllTables();

        return CafeTableResource::collection($tables);
    }

    /**
     * Membuat meja baru.
     */
    public function store(StoreCafeTableRequest $request): JsonResponse
    {
        $table = $this->cafeTableService->createTable(
            $request->validated()
        );

        return (new CafeTableResource($table))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Memperbarui meja.
     */
    public function update(
        UpdateCafeTableRequest $request,
        CafeTable $table
    ): CafeTableResource {
        $updatedTable = $this->cafeTableService->updateTable(
            $table,
            $request->validated()
        );

        return new CafeTableResource($updatedTable);
    }
}