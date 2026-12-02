<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\SessionSettlement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Throwable;

class PaymentService
{
private const TIMEZONE = 'Asia/Makassar';

/*
|--------------------------------------------------------------------------
| 1. Verifikasi manual pembayaran DP booking
|--------------------------------------------------------------------------
*/

public function verify(
int $paymentId,
int $verifiedBy,
?string $reference = null,
?string $notes = null
): Payment {
$paymentInfo = Payment::query()
->select('id', 'booking_id', 'purpose')
->findOrFail($paymentId);

if (
!$paymentInfo->booking_id ||
$paymentInfo->purpose !== 'booking_dp'
) {
throw ValidationException::withMessages([
'payment' => 'Pembayaran ini bukan DP booking.',
]);
}

return DB::transaction(function () use (
$paymentId,
$paymentInfo,
$verifiedBy,
$reference,
$notes
) {
// Urutan lock: Booking lalu Payment.
$booking = Booking::query()
->whereKey($paymentInfo->booking_id)
->lockForUpdate()
->firstOrFail();

$payment = Payment::query()
->whereKey($paymentId)
->lockForUpdate()
->firstOrFail();

if (
$payment->purpose !== 'booking_dp' ||
(int) $payment->booking_id !== (int) $booking->id
) {
throw ValidationException::withMessages([
'payment' => 'Relasi pembayaran dan booking tidak valid.',
]);
}

if ($payment->status !== 'pending') {
throw ValidationException::withMessages([
'payment' => 'Pembayaran tidak lagi berstatus pending.',
]);
}

if ($booking->status !== 'pending_payment') {
throw ValidationException::withMessages([
'booking' => 'Booking tidak lagi menunggu pembayaran.',
]);
}

$now = CarbonImmutable::now(self::TIMEZONE)->utc();

if (
!$booking->expires_at ||
$booking->expires_at->lte($now)
) {
throw ValidationException::withMessages([
'booking' => 'Waktu pembayaran booking telah berakhir.',
]);
}

$payment->update([
'status' => 'paid',
'provider' => 'manual',
'provider_reference' => $reference,
'confirmed_by' => $verifiedBy,
'confirmed_at' => $now,
'paid_at' => $now,
]);

$booking->update([
'status' => 'confirmed',
]);

PaymentEvent::create([
'payment_id' => $payment->id,
'provider' => 'manual',
'provider_event_id' => (string) Str::uuid(),
'event_type' => 'manual_payment_verified',
'payload' => [
'verified_by' => $verifiedBy,
'method' => $payment->method,
'reference' => $reference,
'notes' => $notes,
'amount' => $payment->amount,
],
'signature_verified' => false,
'processed_at' => $now,
]);

return $payment->fresh([
'booking',
'confirmedBy',
'events',
]);
}, 3);
}

/*
|--------------------------------------------------------------------------
| 2. Membuat payment QRIS untuk settlement
|--------------------------------------------------------------------------
*/

public function createSettlementQrisPayment(
int $settlementId
): Payment {
$payment = DB::transaction(function () use ($settlementId) {
$settlement = SessionSettlement::query()
->whereKey($settlementId)
->lockForUpdate()
->firstOrFail();

if ($settlement->status !== 'pending') {
throw ValidationException::withMessages([
'settlement' => 'Settlement tidak lagi menunggu pembayaran.',
]);
}

if ((float) $settlement->amount_due <= 0) {
    throw ValidationException::withMessages([ 'settlement'=> 'Tidak ada tagihan yang perlu dibayar.',
    ]);
    }

    $paidPaymentExists = Payment::query()
    ->where('settlement_id', $settlement->id)
    ->where('status', 'paid')
    ->exists();

    if ($paidPaymentExists) {
    throw ValidationException::withMessages([
    'payment' => 'Settlement sudah memiliki pembayaran lunas.',
    ]);
    }

    // Gunakan payment QRIS pending yang sudah ada.
    $existingPayment = Payment::query()
    ->where('settlement_id', $settlement->id)
    ->where('purpose', 'settlement_payment')
    ->where('method', 'qris')
    ->where('provider', 'midtrans')
    ->where('status', 'pending')
    ->orderByDesc('id')
    ->first();

    if ($existingPayment) {
    return $existingPayment;
    }

    return Payment::create([
    'settlement_id' => $settlement->id,
    'payment_code' => $this->generatePaymentCode(),
    'purpose' => 'settlement_payment',
    'amount' => $settlement->amount_due,
    'method' => 'qris',
    'status' => 'pending',
    'provider' => 'midtrans',
    ]);
    }, 3);

    return $this->createSnapTransaction($payment->id);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Pembayaran tunai settlement oleh kasir
    |--------------------------------------------------------------------------
    */



    /*
|--------------------------------------------------------------------------
| 3. Pembayaran manual settlement oleh kasir
|--------------------------------------------------------------------------
*/

    public function recordSettlementCashPayment(
        int $settlementId,
        int $cashierId,
        ?string $reference = null,
        ?string $notes = null
    ): Payment {
        return $this->recordSettlementManualPayment(
            settlementId: $settlementId,
            cashierId: $cashierId,
            method: 'cash',
            reference: $reference,
            notes: $notes
        );
    }

    public function recordSettlementTransferPayment(
        int $settlementId,
        int $cashierId,
        string $reference,
        ?string $notes = null
    ): Payment {
        return $this->recordSettlementManualPayment(
            settlementId: $settlementId,
            cashierId: $cashierId,
            method: 'bank_transfer',
            reference: $reference,
            notes: $notes
        );
    }

    private function recordSettlementManualPayment(
        int $settlementId,
        int $cashierId,
        string $method,
        ?string $reference = null,
        ?string $notes = null
    ): Payment {
        if (!in_array($method, ['cash', 'bank_transfer'], true)) {
            throw ValidationException::withMessages([
                'method' => 'Metode pembayaran manual tidak valid.',
            ]);
        }

        if ($method === 'bank_transfer' && blank($reference)) {
            throw ValidationException::withMessages([
                'reference' => 'Referensi transfer wajib diisi.',
            ]);
        }

        return DB::transaction(function () use (
            $settlementId,
            $cashierId,
            $method,
            $reference,
            $notes
        ) {
            $settlement = SessionSettlement::query()
                ->whereKey($settlementId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($settlement->status !== 'pending') {
                throw ValidationException::withMessages([
                    'settlement' => 'Settlement tidak lagi menunggu pembayaran.',
                ]);
            }

            if ((float) $settlement->amount_due <= 0) {
                throw ValidationException::withMessages([
                    'settlement' => 'Tidak ada tagihan yang perlu dibayar.',
                ]);
            }

            $existingPaidPayment = Payment::query()
                ->where('settlement_id', $settlement->id)
                ->where('status', 'paid')
                ->exists();

            if ($existingPaidPayment) {
                throw ValidationException::withMessages([
                    'payment' => 'Settlement sudah dibayar.',
                ]);
            }

            // Jangan menerima pembayaran manual selama QRIS masih pending.
            $pendingQris = Payment::query()
                ->where('settlement_id', $settlement->id)
                ->where('provider', 'midtrans')
                ->where('method', 'qris')
                ->where('status', 'pending')
                ->exists();

            if ($pendingQris) {
                throw ValidationException::withMessages([
                    'payment' => 'Masih ada transaksi QRIS yang menunggu pembayaran. Selesaikan atau batalkan transaksi tersebut terlebih dahulu.',
                ]);
            }

            $now = CarbonImmutable::now(self::TIMEZONE)->utc();

            $payment = Payment::create([
                'settlement_id' => $settlement->id,
                'payment_code' => $this->generatePaymentCode(),
                'purpose' => 'settlement_payment',
                'amount' => $settlement->amount_due,
                'method' => $method,
                'status' => 'paid',
                'provider' => 'manual',
                'provider_reference' => $reference,
                'confirmed_by' => $cashierId,
                'confirmed_at' => $now,
                'paid_at' => $now,
            ]);

            $settlement->update([
                'status' => 'paid',
                'paid_at' => $now,
            ]);

            PaymentEvent::create([
                'payment_id' => $payment->id,
                'provider' => 'manual',
                'provider_event_id' => (string) Str::uuid(),
                'event_type' => "settlement_{$method}_payment_received",
                'payload' => [
                    'cashier_id' => $cashierId,
                    'method' => $method,
                    'reference' => $reference,
                    'notes' => $notes,
                    'amount' => $payment->amount,
                    'settlement_code' => $settlement->settlement_code,
                ],
                'signature_verified' => false,
                'processed_at' => $now,
            ]);

            return $payment->fresh([
                'settlement',
                'confirmedBy',
                'events',
            ]);
        }, 3);
    }



    /*
        |--------------------------------------------------------------------------
        | 4. Membuat transaksi Midtrans Snap
        |--------------------------------------------------------------------------
        */

    public function createSnapTransaction(int $paymentId): Payment
        {
        $payment = Payment::query()
        ->with([
        'booking',
        'settlement.tableSession.booking',
        ])
        ->findOrFail($paymentId);

        if (
        $payment->provider !== 'midtrans' ||
        $payment->method !== 'qris'
        ) {
        throw ValidationException::withMessages([
        'payment' => 'Pembayaran bukan transaksi QRIS Midtrans.',
        ]);
        }

        if ($payment->status !== 'pending') {
        throw ValidationException::withMessages([
        'payment' => 'Pembayaran tidak lagi berstatus pending.',
        ]);
        }

        $customerName = 'Naichi Customer';
        $customerPhone = null;
        $customerEmail = null;

        /*
        * Validasi target DP booking.
        */
        if ($payment->purpose === 'booking_dp') {
        $booking = $payment->booking;

        if (!$booking || $payment->settlement_id !== null) {
        throw ValidationException::withMessages([
        'payment' => 'Relasi pembayaran DP tidak valid.',
        ]);
        }

        if ($booking->status !== 'pending_payment') {
        throw ValidationException::withMessages([
        'booking' => 'Booking tidak lagi menunggu pembayaran.',
        ]);
        }

        $now = CarbonImmutable::now(self::TIMEZONE);

        $expiresAt = CarbonImmutable::parse(
        $booking->expires_at
        )->setTimezone(self::TIMEZONE);

        $remainingSeconds = $now->diffInSeconds(
        $expiresAt,
        false
        );

        if ($remainingSeconds <= 0) {
            throw ValidationException::withMessages([ 'payment'=> 'Waktu pembayaran booking telah berakhir.',
            ]);
            }

            if ($remainingSeconds < 300) {
                throw ValidationException::withMessages([ 'payment'=> 'Sisa waktu booking terlalu singkat untuk memulai pembayaran.',
                ]);
                }

                $customerName = $booking->customer_name;
                $customerPhone = $booking->customer_phone;
                $customerEmail = $booking->customer_email;
                }

                /*
                * Validasi target settlement.
                */
                elseif ($payment->purpose === 'settlement_payment') {
                $settlement = $payment->settlement;

                if (
                !$settlement ||
                $payment->booking_id !== null
                ) {
                throw ValidationException::withMessages([
                'payment' => 'Relasi pembayaran settlement tidak valid.',
                ]);
                }

                if ($settlement->status !== 'pending') {
                throw ValidationException::withMessages([
                'settlement' => 'Settlement tidak lagi menunggu pembayaran.',
                ]);
                }

                if (
                $this->toCents($payment->amount) !==
                $this->toCents($settlement->amount_due)
                ) {
                throw ValidationException::withMessages([
                'payment' => 'Nominal pembayaran tidak sesuai dengan settlement.',
                ]);
                }

                $booking = $settlement->tableSession?->booking;

                if ($booking) {
                $customerName = $booking->customer_name;
                $customerPhone = $booking->customer_phone;
                $customerEmail = $booking->customer_email;
                }
                } else {
                throw ValidationException::withMessages([
                'payment' => 'Tujuan pembayaran tidak dikenal.',
                ]);
                }

                if ($payment->snap_token && $payment->redirect_url) {
                return $payment;
                }

                Config::$serverKey = config('services.midtrans.server_key');
                Config::$isProduction = (bool) config(
                'services.midtrans.is_production',
                false
                );
                Config::$isSanitized = true;
                Config::$is3ds = true;

                if (empty(Config::$serverKey)) {
                throw new \RuntimeException(
                'Midtrans Server Key belum dikonfigurasi.'
                );
                }

                $customerDetails = [
                'first_name' => $customerName,
                ];

                if ($customerPhone) {
                $customerDetails['phone'] = $customerPhone;
                }

                if ($customerEmail) {
                $customerDetails['email'] = $customerEmail;
                }

                $params = [
                'transaction_details' => [
                'order_id' => $payment->payment_code,
                'gross_amount' => (int) round(
                (float) $payment->amount
                ),
                ],
                'customer_details' => $customerDetails,
                'enabled_payments' => ['gopay'],
                ];

                try {
                Config::$paymentIdempotencyKey = $payment->payment_code;

                $snapResponse = Snap::createTransaction($params);

                if (
                empty($snapResponse->token) ||
                empty($snapResponse->redirect_url)
                ) {
                throw new \RuntimeException(
                'Midtrans tidak mengembalikan Snap token atau redirect URL.'
                );
                }

                return DB::transaction(function () use (
                $paymentId,
                $snapResponse
                ) {
                $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

                if ($lockedPayment->status !== 'pending') {
                throw ValidationException::withMessages([
                'payment' => 'Status pembayaran telah berubah.',
                ]);
                }

                $lockedPayment->update([
                'snap_token' => $snapResponse->token,
                'redirect_url' => $snapResponse->redirect_url,
                ]);

                return $lockedPayment->fresh([
                'booking',
                'settlement',
                ]);
                }, 3);
                } catch (ValidationException $e) {
                throw $e;
                } catch (Throwable $e) {
                Log::error('Gagal membuat Midtrans Snap transaction.', [
                'payment_id' => $paymentId,
                'payment_code' => $payment->payment_code,
                'message' => $e->getMessage(),
                ]);

                throw new \RuntimeException(
                'Gagal memulai pembayaran. Silakan coba kembali.',
                previous: $e
                );
                } finally {
                Config::$paymentIdempotencyKey = null;
                }
                }

                /*
                |--------------------------------------------------------------------------
                | 5. Webhook Midtrans untuk DP dan settlement
                |--------------------------------------------------------------------------
                */

                public function handleMidtransNotification(array $payload): array
                {
                $requiredFields = [
                'order_id',
                'status_code',
                'gross_amount',
                'signature_key',
                'transaction_status',
                'transaction_id',
                ];

                foreach ($requiredFields as $field) {
                if (!isset($payload[$field]) || $payload[$field] === '') {
                throw ValidationException::withMessages([
                'notification' => "Field {$field} tidak ditemukan.",
                ]);
                }
                }

        $serverKey = config('services.midtrans.server_key');
        $signatureKey = config('services.midtrans.signature_secret_key');


        if (empty($serverKey)) {
            throw new \RuntimeException(
                'Midtrans Server Key belum dikonfigurasi.'
            );
        }

        $expectedSignature = hash(
            'sha512',
            $payload['order_id'] .
                $payload['status_code'] .
                $payload['gross_amount'] .
                $signatureKey
        );

                // $expectedSignature = hash(
                // 'sha512',
                // $payload['order_id'] .
                // $payload['status_code'] .
                // $payload['gross_amount'] .
                // $serverKey
                // );

                if (!hash_equals(
                $expectedSignature,
                (string) $payload['signature_key']
                )) {
                throw ValidationException::withMessages([
                'signature' => 'Midtrans signature tidak valid.',
                ]);
                }

                $paymentInfo = Payment::query()
                ->where('payment_code', $payload['order_id'])
                ->first();

                if (
                !$paymentInfo ||
                $paymentInfo->provider !== 'midtrans' ||
                $paymentInfo->method !== 'qris'
                ) {
                throw ValidationException::withMessages([
                'payment' => 'Transaksi Midtrans tidak ditemukan atau tidak valid.',
                ]);
                }

                $validTarget = (
                $paymentInfo->purpose === 'booking_dp' &&
                $paymentInfo->booking_id !== null &&
                $paymentInfo->settlement_id === null
                ) || (
                $paymentInfo->purpose === 'settlement_payment' &&
                $paymentInfo->booking_id === null &&
                $paymentInfo->settlement_id !== null
                );

                if (!$validTarget) {
                throw ValidationException::withMessages([
                'payment' => 'Target pembayaran tidak valid.',
                ]);
                }

                if (
                $this->toCents($paymentInfo->amount) !==
                $this->toCents($payload['gross_amount'])
                ) {
                Log::warning('Nominal webhook Midtrans tidak sesuai.', [
                'payment_code' => $paymentInfo->payment_code,
                'expected_amount' => $paymentInfo->amount,
                'received_amount' => $payload['gross_amount'],
                ]);

                throw ValidationException::withMessages([
                'gross_amount' => 'Nominal pembayaran tidak sesuai.',
                ]);
                }

                $eventId = hash(
                'sha256',
                implode('|', [
                $payload['transaction_id'],
                $payload['transaction_status'],
                $payload['status_code'],
                ])
                );

                return DB::transaction(function () use (
                $paymentInfo,
                $payload,
                $eventId
                ) {
                $booking = null;
                $settlement = null;

                // Kunci target terlebih dahulu, kemudian payment.
                if ($paymentInfo->purpose === 'booking_dp') {
                $booking = Booking::query()
                ->whereKey($paymentInfo->booking_id)
                ->lockForUpdate()
                ->firstOrFail();
                } else {
                $settlement = SessionSettlement::query()
                ->whereKey($paymentInfo->settlement_id)
                ->lockForUpdate()
                ->firstOrFail();
                }

                $payment = Payment::query()
                ->whereKey($paymentInfo->id)
                ->lockForUpdate()
                ->firstOrFail();

                $existingEvent = PaymentEvent::query()
                ->where('provider', 'midtrans')
                ->where('provider_event_id', $eventId)
                ->exists();

                if ($existingEvent) {
                return [
                'processed' => true,
                'duplicate' => true,
                'payment_status' => $payment->status,
                'target_status' => $booking?->status
                ?? $settlement?->status,
                ];
                }

                $now = CarbonImmutable::now(self::TIMEZONE)->utc();

                $transactionStatus = strtolower(
                (string) $payload['transaction_status']
                );

                $fraudStatus = strtolower(
                (string) ($payload['fraud_status'] ?? '')
                );

                $isSuccessful = in_array(
                $transactionStatus,
                ['settlement', 'capture'],
                true
                );

                if (
                $isSuccessful &&
                isset($payload['fraud_status']) &&
                $fraudStatus !== 'accept'
                ) {
                $isSuccessful = false;
                }

                PaymentEvent::create([
                'payment_id' => $payment->id,
                'provider' => 'midtrans',
                'provider_event_id' => $eventId,
                'event_type' => $transactionStatus,
                'payload' => $payload,
                'signature_verified' => true,
                'processed_at' => $now,
                ]);

                $overpayment = false;

                if ($isSuccessful) {
                if ($payment->status !== 'paid') {
                $payment->update([
                'status' => 'paid',
                'provider_reference' => $payload['transaction_id'],
                'paid_at' => $now,
                'confirmed_at' => $now,
                ]);
                }

                if ($booking) {
                if ($booking->status === 'pending_payment') {
                if (
                $booking->expires_at &&
                $booking->expires_at->gt($now)
                ) {
                $booking->update([
                'status' => 'confirmed',
                ]);
                } else {
                $booking->update([
                'status' => 'expired',
                ]);

                Log::warning(
                'Pembayaran DP berhasil setelah booking expired.',
                [
                'payment_code' => $payment->payment_code,
                'booking_code' => $booking->booking_code,
                'transaction_id' => $payload['transaction_id'],
                ]
                );
                }
                }
                }

                if ($settlement) {
                if ($settlement->status === 'pending') {
                $settlement->update([
                'status' => 'paid',
                'paid_at' => $now,
                ]);
                } elseif ($settlement->status !== 'paid') {
                Log::warning(
                'Pembayaran settlement berhasil setelah settlement tidak lagi pending.',
                [
                'payment_code' => $payment->payment_code,
                'settlement_code' => $settlement->settlement_code,
                'settlement_status' => $settlement->status,
                ]
                );
                } else {
                // Pembayaran kedua tetap dicatat sebagai uang masuk.
                // Perlu penanganan refund atau rekonsiliasi.
                $otherPaidPayments = Payment::query()
                ->where('settlement_id', $settlement->id)
                ->where('status', 'paid')
                ->where('id', '!=', $payment->id)
                ->exists();

                $overpayment = $otherPaidPayments;

                if ($overpayment) {
                Log::critical(
                'Terdeteksi pembayaran settlement ganda.',
                [
                'payment_id' => $payment->id,
                'settlement_id' => $settlement->id,
                ]
                );
                }
                }
                }
                } elseif ($payment->status === 'pending') {
                if ($transactionStatus === 'expire') {
                $payment->update([
                'status' => 'expired',
                ]);
                } elseif (in_array(
                $transactionStatus,
                ['cancel', 'deny'],
                true
                )) {
                $payment->update([
                'status' => 'failed',
                ]);
                }
                }

                return [
                'processed' => true,
                'duplicate' => false,
                'payment_status' => $payment->fresh()->status,
                'target_status' => $booking?->fresh()->status
                ?? $settlement?->fresh()->status,
                'overpayment' => $overpayment,
                ];
                }, 3);
                }

                /*
                |--------------------------------------------------------------------------
                | Helper
                |--------------------------------------------------------------------------
                */

                private function generatePaymentCode(): string
                {
                return 'PAY-' . now()->format('ymdHis')
                . '-' . strtoupper(bin2hex(random_bytes(3)));
                }

                private function toCents(string|int|float|null $amount): int
                {
                $normalized = number_format(
                (float) ($amount ?? 0),
                2,
                '.',
                ''
                );

                [$whole, $fraction] = explode('.', $normalized);

                return ((int) $whole * 100) + (int) $fraction;
                }
                }