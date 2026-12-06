<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\RecordSettlementCashPaymentRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Http\Requests\Payment\RecordSettlementTransferPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\CoreApiQrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected CoreApiQrisService $coreQris
    ) {}

    /**
     * Verifikasi pembayaran DP secara manual.
     *
     * POST /api/admin/payments/{payment}/verify
     */
    public function verify(
        VerifyPaymentRequest $request,
        int $payment
    ): JsonResponse {
        $validated = $request->validated();

        $result = $this->paymentService->verify(
            paymentId: $payment,
            verifiedBy: (int) $request->user()->id,
            reference: $validated['reference'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        return response()->json([
            'message' => 'Pembayaran DP berhasil diverifikasi.',
            'data' => $this->paymentData($result),
        ]);
    }

    /**
     * Membuat transaksi QRIS melalui Midtrans Core API.
     *
     * POST /api/payments/{payment}/qris
     */
    public function createQris(int $payment): JsonResponse
    {
        $result = $this->coreQris->createForPayment($payment);

        return response()->json([
            'message' => 'Transaksi pembayaran berhasil disiapkan.',
            'data' => $this->paymentData($result),
        ]);
    }

    /**
     * Membuat pembayaran QRIS untuk settlement.
     *
     * POST /api/admin/settlements/{settlement}/payments/qris
     */
    public function createSettlementQris(
        int $settlement
    ): JsonResponse {
        $result = $this->coreQris->createForSettlement($settlement);

        return response()->json([
            'message' => 'Pembayaran QRIS berhasil disiapkan.',
            'data' => $this->paymentData($result),
        ]);
    }

    /**
     * Mencatat pembayaran tunai settlement.
     *
     * POST /api/admin/settlements/{settlement}/payments/cash
     */
    public function recordSettlementCash(
        RecordSettlementCashPaymentRequest $request,
        int $settlement
    ): JsonResponse {
        $validated = $request->validated();

        $result = $this->paymentService
            ->recordSettlementCashPayment(
                settlementId: $settlement,
                cashierId: (int) $request->user()->id,
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            );

        return response()->json([
            'message' => 'Pembayaran tunai berhasil dicatat.',
            'data' => $this->paymentData($result),
        ], 201);
    }

    /**
     * Mencatat pembayaran transfer settlement.
     *
     * POST /api/admin/settlements/{settlement}/payments/transfer
     */
    public function recordSettlementTransfer(
        RecordSettlementTransferPaymentRequest $request,
        int $settlement
    ): JsonResponse {
        $validated = $request->validated();

        $result = $this->paymentService
            ->recordSettlementTransferPayment(
                settlementId: $settlement,
                cashierId: (int) $request->user()->id,
                reference: $validated['reference'],
                notes: $validated['notes'] ?? null,
            );

        return response()->json([
            'message' => 'Pembayaran transfer berhasil dicatat.',
            'data' => $this->paymentData($result),
        ], 201);
    }

    /**
     * Webhook Midtrans.
     *
     * POST /api/payments/webhook/midtrans
     *
     * Endpoint publik. Keamanan menggunakan signature Midtrans.
     */
    public function midtransWebhook(Request $request): JsonResponse
    {
        $result = $this->paymentService
            ->handleMidtransNotification($request->all());

        return response()->json([
            'message' => 'Notifikasi pembayaran berhasil diproses.',
            'data' => $result,
        ]);
    }

    /**
     * Format response pembayaran.
     */
    private function paymentData(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'payment_code' => $payment->payment_code,

            'booking_id' => $payment->booking_id,
            'settlement_id' => $payment->settlement_id,

            'purpose' => $payment->purpose,
            'amount' => $payment->amount,
            'method' => $payment->method,
            'status' => $payment->status,

            'provider' => $payment->provider,
            'provider_reference' => $payment->provider_reference,

            'snap_token' => null,
            'redirect_url' => null,
            'qris_url' => $payment->qris_url,
            'qr_string' => $payment->qr_string,
            'midtrans_transaction_id' => $payment->midtrans_transaction_id,
            'payment_expires_at' => $payment->payment_expires_at?->toIso8601String(),

            'paid_at' => $payment->paid_at?->toIso8601String(),
            'confirmed_at' => $payment->confirmed_at?->toIso8601String(),
        ];
    }

    /**
     * Membaca status pembayaran QRIS untuk booking DP maupun settlement.
     *
     * GET /api/payments/{paymentCode}/status
     */
    public function status(string $paymentCode): JsonResponse
    {
        $payment = Payment::query()
            ->with(['booking.bookingTables.cafeTable', 'settlement'])
            ->where('payment_code', $paymentCode)
            ->where('provider', 'midtrans')
            ->where('method', 'qris')
            ->firstOrFail();

        // Refresh gateway status, then reload relations so the response contains
        // the latest booking/settlement state as well as the latest payment state.
        $this->coreQris->refreshStatus((int) $payment->id);

        $payment = Payment::query()
            ->with(['booking.bookingTables.cafeTable', 'settlement'])
            ->findOrFail($payment->id);

        $data = [
            'payment' => [
                'id' => $payment->id,
                'payment_code' => $payment->payment_code,
                'purpose' => $payment->purpose,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'status' => $payment->status,
                'provider' => $payment->provider,
                'provider_reference' => $payment->provider_reference,
                'qris_url' => $payment->qris_url,
                'qr_string' => $payment->qr_string,
                'midtrans_transaction_id' => $payment->midtrans_transaction_id,
                'payment_expires_at' => $payment->payment_expires_at?->toIso8601String(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'confirmed_at' => $payment->confirmed_at?->toIso8601String(),
            ],
        ];

        if ($payment->purpose === 'booking_dp' && $payment->booking) {
            $booking = $payment->booking;

            $data['booking'] = [
                'booking_code' => $booking->booking_code,
                'customer' => [
                    'name' => $booking->customer_name,
                    'phone' => $booking->customer_phone,
                    'email' => $booking->customer_email,
                ],
                'reservation' => [
                    'table_combination_id' => $booking->table_combination_id,
                    'status' => $booking->status,
                    'starts_at' => $booking->starts_at?->toIso8601String(),
                    'slot_end_at' => $booking->slot_end_at?->toIso8601String(),
                    'expires_at' => $booking->expires_at?->toIso8601String(),
                    'party_size' => $booking->party_size,
                ],
                'tables' => $booking->bookingTables->map(fn ($allocation) => [
                    'table_id' => $allocation->cafe_table_id,
                    'table_code' => $allocation->cafeTable?->table_code,
                    'allocated_capacity' => $allocation->allocated_capacity,
                ])->values(),
            ];
        } elseif ($payment->purpose === 'settlement_payment' && $payment->settlement) {
            $settlement = $payment->settlement;

            $data['settlement'] = [
                'settlement_code' => $settlement->settlement_code,
                'status' => $settlement->status,
                'amount_due' => $settlement->amount_due,
                'paid_at' => $settlement->paid_at?->toIso8601String(),
            ];
        }

        return response()->json([
            'message' => 'Status pembayaran berhasil diambil.',
            'data' => $data,
        ]);
    }
}
