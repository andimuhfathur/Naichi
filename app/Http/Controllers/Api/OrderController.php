<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\TableSession;
use App\Services\OrderService;

use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function store(
        StoreOrderRequest $request,
        string $sessionCode,
        OrderService $orderService
    ): JsonResponse {

        /*
        |--------------------------------------------------------------------------
        | 1. Cari TableSession berdasarkan session_code
        |--------------------------------------------------------------------------
        */

        $session = TableSession::query()
            ->where('session_code', $sessionCode)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | 2. Buat order melalui OrderService
        |--------------------------------------------------------------------------
        */

        $order = $orderService->create(
            $session,
            $request->validated()
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Kembalikan respons JSON
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',

            'data' => new OrderResource($order),
        ], 201);
    }
}