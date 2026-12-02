<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TableSession;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettlementController extends Controller
{
    public function __construct(
        protected SettlementService $settlementService
    ) {}

    /**
     * Menerbitkan tagihan untuk satu sesi meja.
     *
     * POST /api/admin/table-sessions/{session}/settlement
     */
    public function store(
        Request $request,
        TableSession $session
    ): JsonResponse {
        $settlement = $this->settlementService->create(
            $session,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Tagihan berhasil diterbitkan.',
            'data' => [
                'id' => $settlement->id,
                'settlement_code' => $settlement->settlement_code,
                'table_session_id' => $settlement->table_session_id,

                'subtotal' => $settlement->subtotal,

                'tax_rate_snapshot' => $settlement->tax_rate_snapshot,
                'tax_amount' => $settlement->tax_amount,

                'service_rate_snapshot' => $settlement->service_rate_snapshot,
                'service_amount' => $settlement->service_amount,

                'gross_amount' => $settlement->gross_amount,
                'booking_dp_credit' => $settlement->booking_dp_credit,
                'amount_due' => $settlement->amount_due,

                'status' => $settlement->status,
                'requested_at' => $settlement->requested_at,
                'paid_at' => $settlement->paid_at,

                'orders' => $settlement->orders()
                    ->select([
                        'id',
                        'order_code',
                        'status',
                        'subtotal',
                        'total_amount',
                    ])
                    ->get(),
            ],
        ], 201);
    }
}