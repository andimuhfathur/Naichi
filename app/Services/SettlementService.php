<?php

namespace App\Services;

use App\Models\CafeSetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Payment;
use App\Models\SessionSettlement;
use App\Models\TableSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function create(
        TableSession $tableSession,
        ?int $createdBy = null
    ): SessionSettlement {
        return DB::transaction(function () use (
            $tableSession,
            $createdBy
        ) {
            // 1. Kunci sesi meja.
            $session = TableSession::query()
                ->with('booking')
                ->whereKey($tableSession->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'table_session' => [
                        'Sesi meja tidak sedang aktif.',
                    ],
                ]);
            }

            // 2. Periksa settlement yang pernah dibuat.
            $existingSettlement = SessionSettlement::query()
                ->where('table_session_id', $session->id)
                ->lockForUpdate()
                ->first();

            if ($existingSettlement) {
                if ($existingSettlement->status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'settlement' => [
                            'Settlement sebelumnya dibatalkan. '
                                . 'Perlu pemeriksaan kasir sebelum membuat tagihan baru.',
                        ],
                    ]);
                }

                // Settlement pending atau paid tidak dibuat ulang.
                return $existingSettlement->load([
                    'tableSession',
                    'orders.items.options',
                    'payments',
                ]);
            }

            // 3. Ambil order yang belum masuk settlement.
            $orders = Order::query()
                ->where('table_session_id', $session->id)
                ->whereNull('settlement_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages([
                    'orders' => [
                        'Belum ada pesanan yang dapat ditagihkan.',
                    ],
                ]);
            }

            // 4. Kunci seluruh item order.
            $items = OrderItem::query()
                ->whereIn('order_id', $orders->pluck('id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => [
                        'Pesanan belum memiliki item.',
                    ],
                ]);
            }

            // 5. Ambil dan kunci opsi item.
            $options = OrderItemOption::query()
                ->whereIn('order_item_id', $items->pluck('id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('order_item_id');

            $subtotalCents = 0;

            foreach ($items as $item) {
                // Item dibatalkan tidak ditagihkan.
                if ($item->status === 'cancelled') {
                    continue;
                }

                // Item aktif wajib sudah disajikan.
                if ($item->status !== 'served') {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Item {$item->menu_name_snapshot} belum selesai disajikan.",
                        ],
                    ]);
                }

                $unitPriceCents = $this->toCents(
                    $item->unit_price_snapshot
                );

                // Tambahkan harga opsi.
                foreach ($options->get($item->id, collect()) as $option) {
                    $optionPriceCents = $this->toCents(
                        $option->additional_price_snapshot
                    );

                    $unitPriceCents += (
                        $optionPriceCents * $option->quantity
                    );
                }

                $subtotalCents += (
                    $unitPriceCents * $item->quantity
                );
            }

            if ($subtotalCents <= 0) {
                throw ValidationException::withMessages([
                    'subtotal' => [
                        'Tidak ada item yang dapat ditagihkan.',
                    ],
                ]);
            }

            // 6. Ambil konfigurasi cafe.
            $setting = CafeSetting::query()
                ->whereKey(1)
                ->sharedLock()
                ->firstOrFail();

            $taxRate = $setting->tax_enabled
                ? $setting->tax_rate
                : '0.00';

            $serviceRate = $setting->service_charge_enabled
                ? $setting->service_charge_rate
                : '0.00';

            // 7. Hitung pajak dan service charge.
            $taxCents = $this->calculatePercentage(
                $subtotalCents,
                $taxRate
            );

            $serviceCents = $this->calculatePercentage(
                $subtotalCents,
                $serviceRate
            );

            $grossCents = (
                $subtotalCents
                + $taxCents
                + $serviceCents
            );

            // 8. Ambil pembayaran DP booking yang sudah lunas.
            $dpCents = 0;

            if ($session->booking_id !== null) {
                $dpPayment = Payment::query()
                    ->where('booking_id', $session->booking_id)
                    ->where('purpose', 'booking_dp')
                    ->where('status', 'paid')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($dpPayment) {
                    $dpCents = $this->toCents(
                        $dpPayment->amount
                    );
                }
            }

            // 9. Gunakan DP sebagai pengurang tagihan.
            $dpCreditCents = min(
                $dpCents,
                $grossCents
            );

            $amountDueCents = (
                $grossCents - $dpCreditCents
            );

            // 10. Buat satu settlement akhir untuk sesi ini.
            $settlement = SessionSettlement::create([
                'table_session_id' => $session->id,
                'settlement_code' => $this->generateCode(),

                'subtotal' => $this->fromCents(
                    $subtotalCents
                ),

                'tax_rate_snapshot' => $taxRate,
                'tax_amount' => $this->fromCents(
                    $taxCents
                ),

                'service_rate_snapshot' => $serviceRate,
                'service_amount' => $this->fromCents(
                    $serviceCents
                ),

                'gross_amount' => $this->fromCents(
                    $grossCents
                ),

                'booking_dp_credit' => $this->fromCents(
                    $dpCreditCents
                ),

                'amount_due' => $this->fromCents(
                    $amountDueCents
                ),

                'status' => $amountDueCents === 0
                    ? 'paid'
                    : 'pending',

                'requested_at' => now(),

                'paid_at' => $amountDueCents === 0
                    ? now()
                    : null,

                'created_by' => $createdBy,
            ]);

            // 11. Hubungkan seluruh order ke settlement.
            Order::query()
                ->whereIn('id', $orders->pluck('id'))
                ->update([
                    'settlement_id' => $settlement->id,
                ]);

            return $settlement->load([
                'tableSession',
                'orders.items.options',
                'payments',
            ]);
        }, 3);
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

    private function fromCents(int $cents): string
    {
        return number_format(
            $cents / 100,
            2,
            '.',
            ''
        );
    }

    private function calculatePercentage(
        int $amountCents,
        string|float $rate
    ): int {
        $normalized = number_format(
            (float) $rate,
            2,
            '.',
            ''
        );

        [$whole, $fraction] = explode('.', $normalized);

        // 10.00% = 1000 basis points.
        $basisPoints = (
            ((int) $whole * 100)
            + (int) $fraction
        );

        return intdiv(
            ($amountCents * $basisPoints) + 5000,
            10000
        );
    }

    private function generateCode(): string
    {
        return 'SET-' . now()->format('ymdHis')
            . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
