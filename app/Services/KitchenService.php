<?php

namespace App\Services;

use App\Http\Resources\Kitchen\KitchenOrderItemResource;
use App\Models\KitchenStatusLog;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenService
{
    public function __construct(
        protected OrderStatusAggregator $aggregator
    ) {}

    public function updateItemStatus(
        int $itemId,
        string $newStatus,
        int $userId,
        ?string $notes = null,
        ?string $cancellationReason = null,
    ): OrderItem {

        // Ambil ID order untuk menentukan urutan penguncian.
        $orderId = OrderItem::query()
            ->whereKey($itemId)
            ->value('order_id');

        if (!$orderId) {
            throw ValidationException::withMessages([
                'item' => ['Item pesanan tidak ditemukan.'],
            ]);
        }

        return DB::transaction(function () use (
            $itemId,
            $orderId,
            $newStatus,
            $userId,
            $notes,
            $cancellationReason
        ) {

            /*
            |--------------------------------------------------------------------------
            | 1. Kunci order induk
            |--------------------------------------------------------------------------
            */

            $order = Order::query()
                ->whereKey($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | 2. Kunci item pesanan
            |--------------------------------------------------------------------------
            */

            $item = OrderItem::query()
                ->whereKey($itemId)
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | 3. Validasi status order
            |--------------------------------------------------------------------------
            */

            if (in_array($order->status, [
                'completed',
                'cancelled',
            ], true)) {
                throw ValidationException::withMessages([
                    'order' => [
                        'Order sudah selesai atau dibatalkan.',
                    ],
                ]);
            }

            // Order yang sudah masuk settlement tidak boleh diubah.
            if ($order->settlement_id !== null) {
                throw ValidationException::withMessages([
                    'order' => [
                        'Order sudah masuk settlement dan tidak dapat diubah.',
                    ],
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Validasi transisi status
            |--------------------------------------------------------------------------
            */

            $allowedTransitions = [
                'received' => [
                    'preparing',
                    'cancelled',
                ],
                'preparing' => [
                    'ready',
                    'cancelled',
                ],
                'ready' => [
                    'served',
                    'cancelled',
                ],
                'served' => [],
                'cancelled' => [],
            ];

            $previousStatus = $item->status;

            if (!in_array(
                $newStatus,
                $allowedTransitions[$previousStatus] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Perubahan status dari {$previousStatus} ke {$newStatus} tidak diizinkan.",
                    ],
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Validasi alasan pembatalan
            |--------------------------------------------------------------------------
            */

            if (
                $newStatus === 'cancelled'
                && blank($cancellationReason)
            ) {
                throw ValidationException::withMessages([
                    'cancellation_reason' => [
                        'Alasan pembatalan wajib diisi.',
                    ],
                ]);
            }

            $now = CarbonImmutable::now()->utc();

            /*
            |--------------------------------------------------------------------------
            | 6. Perbarui item
            |--------------------------------------------------------------------------
            */

            $item->update([
                'status' => $newStatus,

                'cancelled_by' => $newStatus === 'cancelled'
                    ? $userId
                    : null,

                'cancelled_at' => $newStatus === 'cancelled'
                    ? $now
                    : null,

                'cancellation_reason' => $newStatus === 'cancelled'
                    ? $cancellationReason
                    : null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | 7. Catat riwayat perubahan
            |--------------------------------------------------------------------------
            */

            KitchenStatusLog::create([
                'order_item_id' => $item->id,
                'changed_by' => $userId,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'notes' => $notes,
                'changed_at' => $now,
            ]);

            /*
            |--------------------------------------------------------------------------
            | 8. Hitung ulang status order
            |--------------------------------------------------------------------------
            */

            $this->aggregator->recalculate($order);

            /*
            |--------------------------------------------------------------------------
            | 9. Kembalikan item terbaru
            |--------------------------------------------------------------------------
            */

            return $item->fresh()->load([
                'order',
                'options',
                'menu.category',
                'kitchenStatusLogs.changedBy',
            ]);
        }, 3);
    }
}
