<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTableCombinationRequest;
use App\Http\Requests\UpdateTableCombinationRequest;
use App\Http\Resources\TableCombinationResource;
use App\Models\TableCombination;
use App\Services\TableCombinationService;
use Illuminate\Http\JsonResponse;

class TableCombinationController extends Controller
{
    protected TableCombinationService $combinationService;

    public function __construct(
        TableCombinationService $combinationService
    ) {
        $this->combinationService = $combinationService;
    }

    /**
     * Kombinasi aktif untuk pelanggan.
     */
    public function index()
    {
        $combinations = $this->combinationService
            ->getPublicCombinations();

        return TableCombinationResource::collection($combinations);
    }

    /**
     * Semua kombinasi untuk admin.
     */
    public function adminIndex()
    {
        $combinations = $this->combinationService
            ->getAllCombinations();

        return TableCombinationResource::collection($combinations);
    }

    /**
     * Membuat kombinasi baru.
     */
    public function store(
        StoreTableCombinationRequest $request
    ): JsonResponse {
        $combination = $this->combinationService
            ->createCombination($request->validated());

        return (new TableCombinationResource($combination))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Memperbarui kombinasi.
     */
    public function update(
        UpdateTableCombinationRequest $request,
        TableCombination $tableCombination
    ): TableCombinationResource {
        $combination = $this->combinationService
            ->updateCombination(
                $tableCombination,
                $request->validated()
            );

        return new TableCombinationResource($combination);
    }

    /**
     * Menonaktifkan kombinasi.
     */
    public function destroy(
        TableCombination $tableCombination
    ): TableCombinationResource {
        $combination = $this->combinationService
            ->deactivateCombination($tableCombination);

        return new TableCombinationResource($combination);
    }
}