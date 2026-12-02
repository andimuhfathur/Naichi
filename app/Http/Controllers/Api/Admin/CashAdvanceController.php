<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCashAdvanceRequest;
use App\Http\Requests\Admin\UpdateCashAdvanceRequest;
use App\Services\CashAdvanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashAdvanceController extends Controller
{
    public function __construct(
        private readonly CashAdvanceService $cashAdvanceService
    ) {}

    /**
     * Daftar kasbon aktif atau riwayat.
     */
    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type', 'active');

        if (!in_array($type, ['active', 'history'], true)) {
            return response()->json([
                'message' => 'Filter kasbon tidak valid.',
            ], 422);
        }

        $cashAdvances = $type === 'history'
            ? $this->cashAdvanceService->history()
            : $this->cashAdvanceService->active();

        return response()->json([
            'message' => 'Data kasbon berhasil diambil.',
            'data' => $cashAdvances,
        ]);
    }

    /**
     * Membuat kasbon.
     */
    public function store(
        StoreCashAdvanceRequest $request
    ): JsonResponse {
        $cashAdvance = $this->cashAdvanceService->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Kasbon berhasil dibuat.',
            'data' => $cashAdvance->load('creator'),
        ], 201);
    }

    /**
     * Detail kasbon.
     */
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'message' => 'Detail kasbon berhasil diambil.',
            'data' => $this->cashAdvanceService->find($id),
        ]);
    }

    /**
     * Mengubah kasbon pending.
     */
    public function update(
        UpdateCashAdvanceRequest $request,
        int $id
    ): JsonResponse {
        $cashAdvance = $this->cashAdvanceService->update(
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => 'Kasbon berhasil diperbarui.',
            'data' => $cashAdvance,
        ]);
    }

    /**
     * Menghapus kasbon pending.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->cashAdvanceService->delete($id);

        return response()->json([
            'message' => 'Kasbon berhasil dihapus.',
        ]);
    }

    /**
     * Melunasi kasbon.
     */
    public function settle(Request $request, int $id): JsonResponse
    {
        $cashAdvance = $this->cashAdvanceService->settle(
            $id,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Kasbon berhasil dilunasi.',
            'data' => $cashAdvance,
        ]);
    }
}
