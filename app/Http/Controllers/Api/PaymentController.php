<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\RecordSettlementCashPaymentRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Http\Requests\Payment\RecordSettlementTransferPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService  $paymentService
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
     * Membuat Snap transaction.
     *
     * POST /api/payments/{payment}/snap
     */
    public function snap(int $payment): JsonResponse
    {
        $result = $this->paymentService
            ->createSnapTransaction($payment);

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
        $result = $this->paymentService
            ->createSettlementQrisPayment($settlement);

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

            'snap_token' => $payment->snap_token,
            'redirect_url' => $payment->redirect_url,

            'paid_at' => $payment->paid_at,
            'confirmed_at' => $payment->confirmed_at,
        ];
    }

    /**
     * Membaca status pembayaran DP booking.
     *
     * GET /api/payments/{paymentCode}/status
     */
    public function status(string $paymentCode): JsonResponse
    {
        $payment = Payment::query()
            ->with([
                'booking.bookingTables.cafeTable',
            ])
            ->where('payment_code', $paymentCode)
            ->where('purpose', 'booking_dp')
            ->firstOrFail();

        $booking = $payment->booking;

        if (!$booking) {
            abort(404, 'Booking untuk pembayaran ini tidak ditemukan.');
        }

        return response()->json([
            'message' => 'Status pembayaran berhasil diambil.',
            'data' => [
                'payment' => [
                    'id' => $payment->id,
                    'payment_code' => $payment->payment_code,
                    'purpose' => $payment->purpose,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'status' => $payment->status,
                    'provider' => $payment->provider,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'redirect_url' => $payment->redirect_url,
                ],

                'booking' => [
                    'id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'customer' => [
                        'name' => $booking->customer_name,
                        'phone' => $booking->customer_phone,
                        'email' => $booking->customer_email,
                    ],
                    'reservation' => [
                        'starts_at' => $booking->starts_at?->toIso8601String(),
                        'party_size' => $booking->party_size,
                        'status' => $booking->status,
                        'expires_at' => $booking->expires_at?->toIso8601String(),
                    ],
                    'tables' => $booking->bookingTables->map(
                        fn($allocation) => [
                            'table_code' => $allocation->cafeTable?->table_code,
                            'allocated_capacity' => $allocation->allocated_capacity,
                        ]
                    )->values(),
                ],
            ],
        ]);
    }
}