<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OrderStatusAggregator
{
    public function recalculate(Order $order): string
    {
        $items = $order->items()
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => [
                    'Order tidak memiliki item pesanan.',
                ],
            ]);
        }

        $statuses = $items
            ->pluck('status')
            ->all();

        // Semua item dibatalkan.
        if (collect($statuses)->every(
            fn($status) => $status === 'cancelled'
        )) {
            $newStatus = 'cancelled';
        }

        // Semua item sudah disajikan atau dibatalkan.
        elseif (collect($statuses)->every(
            fn($status) => in_array(
                $status,
                ['served', 'cancelled'],
                true
            )
        )) {
            $newStatus = 'served';
        }

        // Minimal ada item yang sedang diproses.
        elseif (in_array('preparing', $statuses, true)) {
            $newStatus = 'preparing';
        }

        // Masih ada item yang belum mulai diproses.
        elseif (in_array('received', $statuses, true)) {
            $newStatus = 'received';
        }

        // Sisanya berarti seluruh item siap atau sudah disajikan.
        else {
            $newStatus = 'ready';
        }

        if ($order->status !== $newStatus) {
            $order->update([
                'status' => $newStatus,
            ]);
        }

        return $newStatus;
    }
}
