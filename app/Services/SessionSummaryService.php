<?php

namespace App\Services;

use App\Models\CafeSetting;
use App\Models\Payment;
use App\Models\TableSession;

class SessionSummaryService
{
    public function calculate(TableSession $session): array
    {
        // Pastikan relasi yang diperlukan tersedia.
        $session->loadMissing([
            'booking',
            'orders.items.options',
            'settlements.payments',
        ]);

        // 1. Jika settlement aktif sudah dibuat, gunakan snapshot-nya.
        $settlement = $session->settlements
            ->first(fn($item) => $item->status !== 'cancelled');

        if ($settlement) {
            return [
                'source' => 'settlement',
                'settlement_status' => $settlement->status,

                'subtotal' => $settlement->subtotal,

                'tax' => [
                    'rate' => $settlement->tax_rate_snapshot,
                    'amount' => $settlement->tax_amount,
                ],

                'service_charge' => [
                    'rate' => $settlement->service_rate_snapshot,
                    'amount' => $settlement->service_amount,
                ],

                'gross_amount' => $settlement->gross_amount,
                'booking_dp_credit' => $settlement->booking_dp_credit,
                'amount_due' => $settlement->amount_due,
            ];
        }

        // 2. Belum ada settlement: hitung dari seluruh item aktif.
        $subtotalCents = 0;

        foreach ($session->orders as $order) {
            foreach ($order->items as $item) {
                // Item yang dibatalkan tidak masuk tagihan.
                if ($item->status === 'cancelled') {
                    continue;
                }

                $unitPriceCents = $this->toCents(
                    $item->unit_price_snapshot
                );

                // Tambahkan harga opsi sesuai kuantitasnya.
                foreach ($item->options as $option) {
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
        }

        // 3. Ambil konfigurasi pajak dan service charge.
        $setting = CafeSetting::query()
            ->whereKey(1)
            ->firstOrFail();

        $taxRate = $setting->tax_enabled
            ? $setting->tax_rate
            : '0.00';

        $serviceRate = $setting->service_charge_enabled
            ? $setting->service_charge_rate
            : '0.00';

        // 4. Hitung pajak dan service charge.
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

        // 5. Ambil DP booking yang sudah benar-benar dibayar.
        $dpCents = 0;

        if ($session->booking_id !== null) {
            $dpPayment = Payment::query()
                ->where('booking_id', $session->booking_id)
                ->where('purpose', 'booking_dp')
                ->where('status', 'paid')
                ->orderBy('id')
                ->first();

            if ($dpPayment) {
                $dpCents = $this->toCents(
                    $dpPayment->amount
                );
            }
        }

        // 6. Kredit DP tidak boleh melebihi tagihan kotor.
        $dpCreditCents = min($dpCents, $grossCents);

        $amountDueCents = max(
            0,
            $grossCents - $dpCreditCents
        );

        return [
            'source' => 'live',
            'settlement_status' => null,

            'subtotal' => $this->fromCents($subtotalCents),

            'tax' => [
                'rate' => $taxRate,
                'amount' => $this->fromCents($taxCents),
            ],

            'service_charge' => [
                'rate' => $serviceRate,
                'amount' => $this->fromCents($serviceCents),
            ],

            'gross_amount' => $this->fromCents($grossCents),
            'booking_dp_credit' => $this->fromCents($dpCreditCents),
            'amount_due' => $this->fromCents($amountDueCents),
        ];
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

        // Contoh: 10.00% = 1000 basis points.
        $basisPoints = (
            ((int) $whole * 100)
            + (int) $fraction
        );

        return intdiv(
            ($amountCents * $basisPoints) + 5000,
            10000
        );
    }
}
