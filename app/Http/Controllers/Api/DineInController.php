<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StartDineInRequest;
use App\Http\Resources\TableSessionResource;
use App\Services\DineInService;
use Illuminate\Http\JsonResponse;

class DineInController extends Controller
{
    public function __construct(
        protected DineInService $dineInService
    ) {}

    public function start(StartDineInRequest $request): JsonResponse
    {
        $result = $this->dineInService->start(
            $request->validated('table_code')
        );

        /*
        |--------------------------------------------------------------------------
        | Meja sudah di-booking hari ini
        |--------------------------------------------------------------------------
        */

        if ($result['status'] === 'booked') {
            return response()->json([
                'success' => false,
                'code' => 'TABLE_BOOKED',
                'message' => 'Meja sudah di-booking untuk hari ini. Silakan masukkan booking code.',
                'data' => [
                    'table_code' => $request->validated('table_code'),
                    'requires_booking_code' => true,
                ],
            ], 409);
        }

        /*
        |--------------------------------------------------------------------------
        | Sesi baru atau sesi yang sudah ada
        |--------------------------------------------------------------------------
        */

        $session = $result['session'];

        $httpStatus = $result['status'] === 'created'
            ? 201
            : 200;

        return (new TableSessionResource($session))
            ->response()
            ->setStatusCode($httpStatus);
    }
}