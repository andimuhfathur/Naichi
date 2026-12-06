<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\SessionSettlement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Midtrans Core API QRIS adapter.
 * Snap is deliberately not used by this service.
 */
class CoreApiQrisService
{
    private const HOLD_MINUTES = 10;
    private const TIMEZONE = 'Asia/Makassar';

    public function createForPayment(int $paymentId): Payment
    {
        $payment = Payment::query()->with(['booking', 'settlement.tableSession.booking'])->findOrFail($paymentId);

        if ($payment->provider !== 'midtrans' || $payment->method !== 'qris') {
            throw ValidationException::withMessages(['payment' => ['Pembayaran bukan QRIS Midtrans.']]);
        }

        $this->assertTargetAndAmount($payment);
        $this->assertBookingWindow($payment);

        return $this->issueOrReuse($payment);
    }

    public function refreshStatus(int $paymentId): Payment
    {
        $payment = Payment::query()->findOrFail($paymentId);
        if ($payment->provider !== 'midtrans' || $payment->method !== 'qris' || $payment->status !== 'pending') return $payment;
        $status = Cache::remember('midtrans:qris:status:' . $payment->id, 10, fn () => $this->getStatus($payment->payment_code));
        if (!$status) return $payment->fresh();

        return DB::transaction(function () use ($payment, $status) {
            if ($payment->purpose === 'booking_dp') {
                Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            } else {
                SessionSettlement::query()->whereKey($payment->settlement_id)->lockForUpdate()->firstOrFail();
            }
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') return $locked->fresh(['booking', 'settlement']);
            if ($this->isPaidStatus($status)) return $this->applyGatewayStatus($locked, $status);
            if ($this->isTerminalStatus($status)) $this->markTerminal($locked, $status);
            return $locked->fresh(['booking', 'settlement']);
        }, 3);
    }

    public function createForSettlement(int $settlementId): Payment
    {
        $payment = DB::transaction(function () use ($settlementId) {
            $settlement = SessionSettlement::query()->whereKey($settlementId)->lockForUpdate()->firstOrFail();

            if ($settlement->status !== 'pending') {
                throw ValidationException::withMessages(['settlement' => ['Settlement tidak lagi menunggu pembayaran.']]);
            }
            if ((float) $settlement->amount_due <= 0) {
                throw ValidationException::withMessages(['settlement' => ['Tidak ada tagihan yang perlu dibayar.']]);
            }
            if (Payment::query()->where('settlement_id', $settlement->id)->where('status', 'paid')->exists()) {
                throw ValidationException::withMessages(['payment' => ['Settlement sudah memiliki pembayaran lunas.']]);
            }

            return Payment::query()
                ->where('settlement_id', $settlement->id)
                ->where('purpose', 'settlement_payment')
                ->where('method', 'qris')
                ->where('provider', 'midtrans')
                ->where('status', 'pending')
                ->orderByDesc('id')
                ->first() ?? Payment::create([
                    'settlement_id' => $settlement->id,
                    'payment_code' => $this->paymentCode(),
                    'purpose' => 'settlement_payment',
                    'amount' => $settlement->amount_due,
                    'method' => 'qris',
                    'status' => 'pending',
                    'provider' => 'midtrans',
                ]);
        }, 3);

        return $this->createForPayment($payment->id);
    }

    private function issueOrReuse(Payment $payment): Payment
    {
        // Serialize attempts per payment row. A gateway call is intentionally made while
        // the row is locked to prevent two concurrent requests from issuing two QR codes.
        return DB::transaction(function () use ($payment) {
            // Lock business target first, matching webhook lock order (target -> payment).
            if ($payment->purpose === 'booking_dp') {
                $target = Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            } else {
                $target = SessionSettlement::query()->whereKey($payment->settlement_id)->lockForUpdate()->firstOrFail();
            }
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') return $locked->fresh(['booking', 'settlement']);
            if ($locked->purpose === 'booking_dp') {
                if ($target->status !== 'pending_payment' || !$target->expires_at || $target->expires_at->lte(now())) {
                    throw ValidationException::withMessages(['booking' => ['Booking tidak lagi menerima pembayaran DP.']]);
                }
            } elseif ($target->status !== 'pending' || $this->cents($locked->amount) !== $this->cents($target->amount_due)) {
                throw ValidationException::withMessages(['settlement' => ['Settlement tidak lagi menerima pembayaran dengan nominal ini.']]);
            }
            if (in_array($locked->status, ['expired', 'failed'], true)) {
                $locked = $this->newReplacementPayment($locked);
            } elseif ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => ['Status pembayaran tidak mengizinkan pembuatan QRIS baru.']]);
            }

            $status = null;
            if ($locked->qris_url || $locked->midtrans_transaction_id || $locked->payment_expires_at) {
                $status = $this->getStatus($locked->payment_code);
                if ($status && $this->isPaidStatus($status)) {
                    return $this->applyGatewayStatus($locked, $status);
                }

                if ($status && $this->isPendingStatus($status)) {
                    $expiresAt = $locked->payment_expires_at
                        ? CarbonImmutable::parse($locked->payment_expires_at)
                        : CarbonImmutable::parse($locked->created_at)->addMinutes(self::HOLD_MINUTES);

                    if (now()->lt($expiresAt)) {
                        return $this->ensureQrUrl($locked, $status);
                    }

                    // The local hold has elapsed. Cancel at Midtrans and verify again;
                    // never create a second payable QR while the first one remains pending.
                    $this->cancel($locked->payment_code);
                    $status = $this->getStatus($locked->payment_code);
                    if ($status && $this->isPaidStatus($status)) {
                        return $this->applyGatewayStatus($locked, $status);
                    }
                    if ($status && $this->isPendingStatus($status)) {
                        throw ValidationException::withMessages([
                            'payment' => ['QRIS lama masih berstatus pending di Midtrans. QRIS baru belum dibuat untuk mencegah pembayaran ganda. Coba periksa kembali beberapa saat lagi.'],
                        ]);
                    }
                    if ($status && !$this->isTerminalStatus($status)) {
                        throw new RuntimeException('Status Midtrans belum final setelah permintaan pembatalan. QRIS baru tidak dibuat.');
                    }
                    if ($status === null) {
                        $locked->update(['status' => 'expired', 'provider_response' => ['transaction_status' => 'not_found_after_cancel']]);
                    } else {
                        $this->markTerminal($locked, $status);
                    }
                    $locked = $locked->fresh();
                } elseif ($status) {
                    if (!$this->isTerminalStatus($status)) throw new RuntimeException('Status Midtrans belum final; QRIS baru tidak dibuat.');
                    $this->markTerminal($locked, $status);
                    $locked = $locked->fresh();
                } elseif ($status === null) {
                    $localExpiry = $locked->payment_expires_at
                        ? CarbonImmutable::parse($locked->payment_expires_at)
                        : CarbonImmutable::parse($locked->created_at)->addMinutes(self::HOLD_MINUTES);
                    if (now()->lt($localExpiry)) {
                        throw new RuntimeException('Transaksi QRIS tidak ditemukan di Midtrans sebelum masa lokal berakhir. Tidak membuat transaksi baru secara otomatis.');
                    }
                    $locked->update(['status' => 'expired', 'provider_response' => ['transaction_status' => 'not_found_after_expiry']]);
                    $locked = $locked->fresh();
                }
            }

            if ($locked->status !== 'pending') {
                $locked = $this->newReplacementPayment($locked);
            }

            // Recover a timed-out charge request by looking up the same order_id before
            // sending another charge. A 404 means Midtrans has no transaction for it.
            $recovered = $this->getStatus($locked->payment_code);
            
            if ($recovered) {
               

                if ($this->isPaidStatus($recovered)) return $this->applyGatewayStatus($locked, $recovered);
                if ($this->isPendingStatus($recovered)) return $this->ensureQrUrl($locked, $recovered);
                if (!$this->isTerminalStatus($recovered)) {
                    Log::warning('Midtrans returned unclassified status during QRIS recovery', [
                        'payment_id' => $locked->id,
                        'payment_code' => $locked->payment_code,
                        'order_id' => $recovered['order_id'] ?? null,
                        'transaction_id' => $recovered['transaction_id'] ?? null,
                        'transaction_status' => $recovered['transaction_status'] ?? null,
                        'fraud_status' => $recovered['fraud_status'] ?? null,
                        'status_code' => $recovered['status_code'] ?? null,
                        'status_message' => $recovered['status_message'] ?? null,
                        'payment_type' => $recovered['payment_type'] ?? null,
                    ]);

                    throw new RuntimeException(
                        'Status Midtrans belum final; QRIS baru tidak dibuat untuk menghindari transaksi ganda.'
                    );
                }
                $this->markTerminal($locked, $recovered);
                $locked = $this->newReplacementPayment($locked->fresh());
            }

            return $this->charge($locked);
        }, 3);
    }

    private function charge(Payment $payment): Payment
    {
        $nowWib = CarbonImmutable::now('Asia/Jakarta');
        $expiresAt = now()->addMinutes(self::HOLD_MINUTES);
        if ($payment->purpose === 'booking_dp' && $payment->booking?->expires_at) {
            $bookingExpiry = CarbonImmutable::parse($payment->booking->expires_at);
            if ($bookingExpiry->lt($expiresAt)) $expiresAt = $bookingExpiry;
        }
        $expirySeconds = now()->diffInSeconds($expiresAt, false);
        if ($expirySeconds < 20) throw ValidationException::withMessages(['payment' => ['Sisa waktu kurang dari minimum expiry QRIS Midtrans (20 detik).']]);
        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $payment->payment_code,
                'gross_amount' => (int) round((float) $payment->amount),
            ],
            'qris' => ['acquirer' => config('services.midtrans.qris_acquirer', 'gopay')],
            'custom_expiry' => [
                'order_time' => $nowWib->format('Y-m-d H:i:s O'),
                'expiry_duration' => (int) $expirySeconds,
                'unit' => 'second',
            ],
        ];

        $booking = $payment->booking;
        if ($booking) {
            $customer = ['first_name' => $booking->customer_name ?: 'Naichi Customer'];
            if ($booking->customer_email) $customer['email'] = $booking->customer_email;
            if ($booking->customer_phone) $customer['phone'] = $booking->customer_phone;
            $payload['customer_details'] = $customer;
        }

        try {
            $response = $this->client()->post('/v2/charge', $payload);
            if (!$response->successful()) {
                // A duplicate order_id can mean the previous request reached Midtrans.
                $recovered = $this->getStatus($payment->payment_code);
                if ($recovered && $this->isPendingStatus($recovered)) return $this->ensureQrUrl($payment, $recovered);
                throw new RuntimeException('Midtrans Core API HTTP ' . $response->status() . ': ' . Str::limit($response->body(), 700));
            }
            $body = $response->json() ?? [];
            if (($body['transaction_status'] ?? null) !== 'pending' || empty($body['transaction_id'])) {
                throw new RuntimeException('Respons charge QRIS Midtrans tidak lengkap atau bukan pending.');
            }
            if (($body['order_id'] ?? null) !== $payment->payment_code || !isset($body['gross_amount']) || $this->cents($body['gross_amount']) !== $this->cents($payment->amount)) {
                throw new RuntimeException('Order ID atau nominal respons charge Midtrans tidak cocok dengan payment Naichi.');
            }

            $qrUrl = $this->extractQrUrl($body) ?? $this->qrUrlFromTransactionId($body['transaction_id']);
            $payment->update([
                'provider_reference' => $body['transaction_id'],
                'midtrans_transaction_id' => $body['transaction_id'],
                'qris_url' => $qrUrl,
                'qr_string' => $body['qr_string'] ?? null,
                'payment_expires_at' => $expiresAt->toIso8601String(),
                'provider_response' => $body,
            ]);

            return $payment->fresh(['booking', 'settlement']);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Midtrans Core API QRIS charge failed', [
                'payment_id' => $payment->id,
                'payment_code' => $payment->payment_code,
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException('Gagal membuat QRIS Core API. Periksa koneksi atau status transaksi sebelum mencoba kembali.', previous: $e);
        }
    }


    private function getStatus(string $orderId): ?array
    {
        $response = $this->client()->get('/v2/' . rawurlencode($orderId) . '/status');

        // Sebagian respons "transaksi tidak ditemukan" dapat datang
        // sebagai HTTP 200 dengan status_code 404 di dalam JSON.
        if ($response->status() === 404) {
            return null;
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Gagal memeriksa status Midtrans (' . $response->status() . ').'
            );
        }

        $body = $response->json();

        if (!is_array($body)) {
            throw new RuntimeException(
                'Respons status Midtrans tidak valid atau bukan JSON object.'
            );
        }

        $gatewayStatusCode = (string) ($body['status_code'] ?? '');
        $gatewayStatusMessage = strtolower(
            trim((string) ($body['status_message'] ?? ''))
        );

        // Transaksi memang belum tercatat di Midtrans.
        // Kembalikan null agar pemanggil dapat menjalankan
        // alur "belum ditemukan", bukan menganggapnya status asing.
        if (
            $gatewayStatusCode === '404'
            && str_contains($gatewayStatusMessage, "transaction doesn't exist")
        ) {
            return null;
        }

        return $body;
    }


    private function cancel(string $orderId): void
    {
        $response = $this->client()->post('/v2/' . rawurlencode($orderId) . '/cancel');
        // A failed cancel is not treated as proof of expiration. The caller always
        // performs a fresh status inquiry before deciding whether a replacement is safe.
        if (!$response->successful()) {
            Log::warning('Midtrans cancel QRIS returned non-success', [
                'order_id' => $orderId,
                'http_status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
        }
    }

    private function ensureQrUrl(Payment $payment, array $status): Payment
    {
        $transactionId = $status['transaction_id'] ?? $payment->midtrans_transaction_id;
        $qrUrl = $payment->qris_url ?: ($transactionId ? $this->qrUrlFromTransactionId($transactionId) : null);
        if (!$qrUrl) {
            throw new RuntimeException('Transaksi Midtrans masih pending, tetapi URL QR tidak tersedia. Jangan membuat transaksi baru sebelum status lama selesai.');
        }
        if ($payment->payment_expires_at) {
            $expiry = CarbonImmutable::parse($payment->payment_expires_at);
        } elseif (!empty($status['transaction_time'])) {
            // Midtrans transaction_time is WIB (GMT+7); use it to recover a charge
            // whose HTTP response was lost without extending its original QR lifetime.
            $expiry = CarbonImmutable::parse($status['transaction_time'], 'Asia/Jakarta')->addMinutes(self::HOLD_MINUTES);
        } else {
            $expiry = CarbonImmutable::parse($payment->created_at)->addMinutes(self::HOLD_MINUTES);
        }
        if ($payment->purpose === 'booking_dp' && $payment->booking?->expires_at && $payment->booking->expires_at->lt($expiry)) $expiry = $payment->booking->expires_at;
        $payment->update([
            'midtrans_transaction_id' => $transactionId,
            'provider_reference' => $transactionId ?: $payment->provider_reference,
            'qris_url' => $qrUrl,
            'payment_expires_at' => $expiry->toIso8601String(),
            'provider_response' => $status,
        ]);
        return $payment->fresh(['booking', 'settlement']);
    }

    private function applyGatewayStatus(Payment $payment, array $status): Payment
    {
        $transactionStatus = strtolower((string) ($status['transaction_status'] ?? ''));
        if (!$this->isPaidStatus($status)) return $payment;
        if (!isset($status['gross_amount']) || $this->cents($status['gross_amount']) !== $this->cents($payment->amount)) {
            throw ValidationException::withMessages(['gross_amount' => ['Nominal status inquiry Midtrans tidak sesuai dengan payment Naichi.']]);
        }

        $target = $payment->purpose === 'booking_dp'
            ? Booking::query()->whereKey($payment->booking_id)->lockForUpdate()->firstOrFail()
            : SessionSettlement::query()->whereKey($payment->settlement_id)->lockForUpdate()->firstOrFail();
        $now = now()->utc();
        $transactionId = $status['transaction_id'] ?? $payment->midtrans_transaction_id;
        $eventId = hash('sha256', implode('|', [$transactionId, $transactionStatus, $status['status_code'] ?? '200']));

        if (!PaymentEvent::query()->where('provider', 'midtrans')->where('provider_event_id', $eventId)->exists()) {
            PaymentEvent::create([
                'payment_id' => $payment->id,
                'provider' => 'midtrans',
                'provider_event_id' => $eventId,
                'event_type' => $transactionStatus,
                'payload' => $status + ['source' => 'core_api_status_inquiry'],
                'signature_verified' => true,
                'processed_at' => $now,
            ]);
        }

        $payment->update([
            'status' => 'paid',
            'provider_reference' => $transactionId ?: $payment->provider_reference,
            'midtrans_transaction_id' => $transactionId ?: $payment->midtrans_transaction_id,
            'paid_at' => $now,
            'confirmed_at' => $now,
            'provider_response' => $status,
        ]);

        if ($target instanceof Booking) {
            if ($target->status === 'pending_payment') {
                if ($target->expires_at && $target->expires_at->gt($now)) {
                    $target->update(['status' => 'confirmed']);
                } else {
                    $target->update(['status' => 'expired']);
                    Log::warning('QRIS DP paid after booking hold expired; manual reconciliation required.', ['payment_code' => $payment->payment_code, 'booking_id' => $target->id]);
                }
            }
        } elseif ($target->status === 'pending') {
            $target->update(['status' => 'paid', 'paid_at' => $now]);
        } else {
            Log::critical('QRIS payment succeeded while settlement was not pending.', ['payment_id' => $payment->id, 'settlement_id' => $target->id, 'settlement_status' => $target->status]);
        }

        return $payment->fresh(['booking', 'settlement']);
    }

    private function markTerminal(Payment $payment, ?array $status): void
    {
        if (!$status) return;
        $state = strtolower((string) ($status['transaction_status'] ?? ''));
        if ($state === 'expire') $payment->update(['status' => 'expired', 'provider_response' => $status]);
        elseif (in_array($state, ['cancel', 'deny', 'failure'], true)) $payment->update(['status' => 'failed', 'provider_response' => $status]);
    }

    private function newReplacementPayment(Payment $old): Payment
    {
        if ($old->purpose === 'booking_dp') {
            $booking = Booking::query()->whereKey($old->booking_id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'pending_payment' || !$booking->expires_at || $booking->expires_at->lte(now())) {
                throw ValidationException::withMessages(['booking' => ['Masa pembayaran booking telah berakhir. Booking tidak dapat menerima QRIS baru.']]);
            }
            return Payment::create([
                'booking_id' => $booking->id,
                'payment_code' => $this->paymentCode(),
                'purpose' => 'booking_dp',
                'amount' => $old->amount,
                'method' => 'qris',
                'status' => 'pending',
                'provider' => 'midtrans',
            ]);
        }

        $settlement = SessionSettlement::query()->whereKey($old->settlement_id)->lockForUpdate()->firstOrFail();
        if ($settlement->status !== 'pending') {
            throw ValidationException::withMessages(['settlement' => ['Settlement tidak lagi menunggu pembayaran.']]);
        }
        return Payment::create([
            'settlement_id' => $settlement->id,
            'payment_code' => $this->paymentCode(),
            'purpose' => 'settlement_payment',
            'amount' => $settlement->amount_due,
            'method' => 'qris',
            'status' => 'pending',
            'provider' => 'midtrans',
        ]);
    }

    private function assertTargetAndAmount(Payment $payment): void
    {
        if ($payment->purpose === 'booking_dp') {
            if (!$payment->booking || $payment->settlement_id !== null) {
                throw ValidationException::withMessages(['payment' => ['Relasi pembayaran DP booking tidak valid.']]);
            }
            if ($payment->booking->status !== 'pending_payment') {
                throw ValidationException::withMessages(['booking' => ['Booking tidak lagi menunggu pembayaran.']]);
            }
            return;
        }

        if ($payment->purpose !== 'settlement_payment' || !$payment->settlement || $payment->booking_id !== null) {
            throw ValidationException::withMessages(['payment' => ['Relasi pembayaran settlement tidak valid.']]);
        }
        if ($payment->settlement->status !== 'pending' || $this->cents($payment->amount) !== $this->cents($payment->settlement->amount_due)) {
            throw ValidationException::withMessages(['settlement' => ['Status atau nominal settlement tidak sesuai dengan pembayaran.']]);
        }
    }

    private function assertBookingWindow(Payment $payment): void
    {
        if ($payment->purpose !== 'booking_dp') return;
        if (!$payment->booking->expires_at || $payment->booking->expires_at->lte(now())) {
            throw ValidationException::withMessages(['booking' => ['Waktu pembayaran booking telah berakhir.']]);
        }
    }

    private function isPendingStatus(array $status): bool
    {
        return strtolower((string) ($status['transaction_status'] ?? '')) === 'pending';
    }

    private function isTerminalStatus(array $status): bool
    {
        return in_array(strtolower((string) ($status['transaction_status'] ?? '')), ['expire', 'cancel', 'deny', 'failure'], true);
    }

    private function isPaidStatus(array $status): bool
    {
        return in_array(strtolower((string) ($status['transaction_status'] ?? '')), ['settlement', 'capture'], true)
            && (!isset($status['fraud_status']) || strtolower((string) $status['fraud_status']) === 'accept');
    }

    private function extractQrUrl(array $body): ?string
    {
        $actions = $body['actions'] ?? [];
        foreach (['generate-qr-code-v2', 'generate-qr-code'] as $preferred) {
            foreach ($actions as $action) {
                if (($action['name'] ?? null) === $preferred && filter_var($action['url'] ?? null, FILTER_VALIDATE_URL)) return $action['url'];
            }
        }
        return null;
    }

    private function qrUrlFromTransactionId(string $transactionId): string
    {
        $host = config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        return $host . '/v2/qris/' . rawurlencode($transactionId) . '/qr-code';
    }

    private function client(): PendingRequest
    {
        $serverKey = config('services.midtrans.server_key');
        if (!$serverKey) throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        $baseUrl = config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        return Http::baseUrl($baseUrl)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function paymentCode(): string
    {
        return 'PAY-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(8));
    }

    private function cents(string|int|float|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
