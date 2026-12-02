<?php

namespace App\Services;

use App\Models\CashAdvance;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashAdvanceService
{
    private const TIMEZONE = 'Asia/Makassar';

    /**
     * Membuat kasbon baru.
     */
    public function create(array $data, int $adminId): CashAdvance
    {
        return CashAdvance::create([
            'username' => $data['username'],
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'status' => 'pending',
            'created_by' => $adminId,
        ]);
    }

    /**
     * Memperbarui kasbon yang masih pending.
     */
    public function update(
        int $cashAdvanceId,
        array $data
    ): CashAdvance {
        return DB::transaction(function () use (
            $cashAdvanceId,
            $data
        ) {
            $cashAdvance = CashAdvance::query()
                ->whereKey($cashAdvanceId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($cashAdvance);

            $cashAdvance->update([
                'username' => $data['username'],
                'amount' => $data['amount'],
                'description' => $data['description'] ?? null,
            ]);

            return $cashAdvance->fresh([
                'creator',
            ]);
        }, 3);
    }

    /**
     * Menghapus kasbon yang masih pending.
     */
    public function delete(int $cashAdvanceId): void
    {
        DB::transaction(function () use ($cashAdvanceId) {
            $cashAdvance = CashAdvance::query()
                ->whereKey($cashAdvanceId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($cashAdvance);

            if ($cashAdvance->payment()->exists()) {
                throw ValidationException::withMessages([
                    'cash_advance' =>
                    'Kasbon sudah memiliki catatan pembayaran.',
                ]);
            }

            $cashAdvance->delete();
        }, 3);
    }

    /**
     * Melunasi kasbon dan membuat satu payment internal.
     */
    public function settle(
        int $cashAdvanceId,
        int $adminId
    ): CashAdvance {
        return DB::transaction(function () use (
            $cashAdvanceId,
            $adminId
        ) {
            $cashAdvance = CashAdvance::query()
                ->whereKey($cashAdvanceId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePending($cashAdvance);

            // Pemeriksaan tambahan untuk mencegah pembayaran ganda.
            $existingPayment = Payment::query()
                ->where('cash_advance_id', $cashAdvance->id)
                ->exists();

            if ($existingPayment) {
                throw ValidationException::withMessages([
                    'payment' =>
                    'Kasbon sudah memiliki catatan pembayaran.',
                ]);
            }

            $now = CarbonImmutable::now(self::TIMEZONE)->utc();

            $payment = Payment::create([
                'cash_advance_id' => $cashAdvance->id,
                'payment_code' => $this->generatePaymentCode(),
                'purpose' => 'kasbon_settlement',
                'amount' => $cashAdvance->amount,
                'method' => 'internal',
                'status' => 'paid',
                'provider' => 'internal',
                'confirmed_by' => $adminId,
                'confirmed_at' => $now,
                'paid_at' => $now,
            ]);

            $cashAdvance->update([
                'status' => 'settled',
                'settled_by' => $adminId,
                'settled_at' => $now,
            ]);

            return $cashAdvance->fresh([
                'creator',
                'settler',
                'payment.confirmedBy',
            ]);
        }, 3);
    }

    /**
     * Detail kasbon.
     */
    public function find(int $cashAdvanceId): CashAdvance
    {
        return CashAdvance::query()
            ->with([
                'creator',
                'settler',
                'payment.confirmedBy',
            ])
            ->findOrFail($cashAdvanceId);
    }

    /**
     * Daftar kasbon aktif.
     */
    public function active()
    {
        return CashAdvance::query()
            ->with('creator')
            ->where('status', 'pending')
            ->latest()
            ->paginate(15);
    }

    /**
     * Riwayat kasbon yang sudah dilunasi.
     */
    public function history()
    {
        return CashAdvance::query()
            ->with([
                'creator',
                'settler',
                'payment.confirmedBy',
            ])
            ->where('status', 'settled')
            ->latest('settled_at')
            ->paginate(15);
    }

    private function ensurePending(CashAdvance $cashAdvance): void
    {
        if ($cashAdvance->status !== 'pending') {
            throw ValidationException::withMessages([
                'cash_advance' =>
                'Kasbon sudah dilunasi dan tidak dapat diubah lagi.',
            ]);
        }
    }

    private function generatePaymentCode(): string
    {
        return 'PAY-KSB-'
            . now()->format('ymdHis')
            . '-'
            . strtoupper(bin2hex(random_bytes(3)));
    }
}
