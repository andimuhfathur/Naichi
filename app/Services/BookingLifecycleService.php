<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\TableSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\TableSessionTable;
use Illuminate\Support\Str;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\SessionSettlement;

class BookingLifecycleService
{
    private const TIMEZONE = 'Asia/Makassar';

    /**
     * Membatalkan booking.
     *
     * Booking yang sudah check-in tidak boleh dibatalkan
     * melalui proses ini. Sesi harus diselesaikan terlebih dahulu.
     */
    public function cancel(int $bookingId): Booking
    {
        return DB::transaction(function () use ($bookingId) {

            $booking = Booking::query()
                ->whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($booking->status, [
                'pending_payment',
                'confirmed',
            ], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking tidak dapat dibatalkan dari status saat ini.',
                ]);
            }

            // Booking pending yang dibatalkan tidak lagi
            // boleh menunggu pembayaran DP.
            if ($booking->status === 'pending_payment') {
                $booking->payments()
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->update([
                        'status' => 'expired',
                    ]);
            }

            // Jika DP sudah dibayar, status payment tetap paid.
            // DP yang hangus bukan berarti transaksi gagal.
            $booking->update([
                'status' => 'cancelled',
            ]);

            return $booking->load([
                'bookingTables.cafeTable',
                'payments',
                'tableSession',
            ]);
        }, 3);
    }

    /**
     * Memproses booking yang melewati batas toleransi check-in.
     */
    public function processNoShows(): int
    {
        $graceMinutes = (int) config(
            'naichi.booking.checkin_grace_minutes',
            30
        );

        // Booking dianggap no-show jika waktu reservasinya
        // sudah melewati batas toleransi.
        $cutoff = CarbonImmutable::now(self::TIMEZONE)
            ->subMinutes($graceMinutes)
            ->utc();

        $processed = 0;

        // Ambil booking confirmed yang belum memiliki sesi.
        $bookingIds = Booking::query()
            ->where('status', 'confirmed')
            ->where('starts_at', '<', $cutoff)
            ->whereDoesntHave('tableSession')
            ->orderBy('id')
            ->pluck('id');

        foreach ($bookingIds as $bookingId) {

            $wasProcessed = DB::transaction(function () use (
                $bookingId,
                $cutoff
            ) {

                // Kunci booking agar tidak diproses bersamaan
                // dengan proses check-in atau perubahan status lain.
                $booking = Booking::query()
                    ->whereKey($bookingId)
                    ->lockForUpdate()
                    ->first();

                if (!$booking) {
                    return false;
                }

                // Validasi ulang setelah mendapatkan database lock.
                if ($booking->status !== 'confirmed') {
                    return false;
                }

                if ($booking->starts_at->gte($cutoff)) {
                    return false;
                }

                // Jika sudah memiliki sesi, jangan tandai no-show.
                if ($booking->tableSession()->exists()) {
                    return false;
                }

                // Ubah status booking.
                $booking->update([
                    'status' => 'no_show',
                ]);

                // Jangan mengubah status payment.
                // DP yang sudah dibayar tetap berstatus paid.

                return true;
            }, 3);

            if ($wasProcessed) {
                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Check-in pelanggan reservasi menggunakan booking_code.
     *
     * Booking yang sudah membayar DP dan masih dalam batas
     * toleransi dapat melakukan check-in.
     *
     * Session dan seluruh alokasi meja dibuat secara atomik.
     */
    public function checkIn(
        string $bookingCode,
        string $tableCode): TableSession
    {
        return DB::transaction(function () use ($bookingCode, $tableCode) {

            $booking = Booking::query()
                ->where('booking_code', $bookingCode)
                ->lockForUpdate()
                ->firstOrFail();

            // Hanya booking yang sudah dikonfirmasi yang boleh check-in.
            if ($booking->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'booking_code' => 'Booking belum dikonfirmasi atau sudah tidak dapat check-in.',
                ]);
            }

          

            // Pastikan DP benar-benar sudah dibayar.
            $hasPaidDp = $booking->payments()
                ->where('purpose', 'booking_dp')
                ->where('status', 'paid')
                ->exists();

            if (!$hasPaidDp) {
                throw ValidationException::withMessages([
                    'booking_code' => 'Pembayaran DP belum berhasil.',
                ]);
            }

            $now = CarbonImmutable::now(self::TIMEZONE)->utc();

            $graceMinutes = (int) config(
                'naichi.booking.checkin_grace_minutes',
                30
            );

            $deadline = CarbonImmutable::parse($booking->starts_at)
                ->addMinutes($graceMinutes);

            // Batas akhir masih diterima. Lewat satu detik saja ditolak.
            if ($now->gt($deadline)) {
                throw ValidationException::withMessages([
                    'booking_code' => 'Batas waktu check-in telah berakhir.',
                ]);
            }

            // Mencegah check-in ganda.
            if ($booking->tableSession()->exists()) {
                throw ValidationException::withMessages([
                    'booking_code' => 'Booking ini sudah memiliki sesi meja.',
                ]);
            }

            // Ambil seluruh meja yang dialokasikan untuk booking.
            $tableIds = $booking->cafeTables()
                ->orderBy('cafe_tables.id')
                ->pluck('cafe_tables.id');

            if ($tableIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'booking' => 'Booking tidak memiliki alokasi meja.',
                ]);
            }

            $scannedTableExists = $booking->cafeTables()
                ->where('cafe_tables.table_code', $tableCode)
                ->exists();

            if (!$scannedTableExists) {
                throw ValidationException::withMessages([
                    'table_code' => [
                        'Booking code tidak sesuai dengan meja yang dipindai.',
                    ],
                ]);
            }

            // Kunci meja agar tidak digunakan session lain
            // selama proses check-in berlangsung.
            $lockedTables = \App\Models\CafeTable::query()
                ->whereIn('id', $tableIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lockedTables->count() !== $tableIds->count()) {
                throw ValidationException::withMessages([
                    'booking' => 'Data meja booking tidak valid.',
                ]);
            }

            // Pemeriksaan tambahan sebelum membuat session.
            $hasActiveSession = TableSessionTable::query()
                ->whereIn('cafe_table_id', $tableIds)
                ->whereNull('released_at')
                ->exists();

            if ($hasActiveSession) {
                throw ValidationException::withMessages([
                    'booking' => 'Salah satu meja sedang digunakan oleh pelanggan lain.',
                ]);
            }

            // Buat satu session untuk seluruh meja booking.
            $session = TableSession::query()->create([
                'booking_id' => $booking->id,
                'session_code' => 'NC-SES-' . Str::upper(Str::random(12)),
                'started_at' => $now,
                'status' => 'active',
            ]);


            // Konversi pre-order menjadi Order jika booking memilikinya.
            $this->convertPreorderToOrder($booking, $session);

            // Hubungkan semua meja ke session.
            $session->tableSessionTables()->createMany(
                $tableIds->map(fn($tableId) => [
                    'cafe_table_id' => $tableId,
                ])->all()
            );


            // Ubah status booking setelah session berhasil dibuat.
            $booking->update([
                'status' => 'checked_in',
            ]);

            return $session->load([
                'booking.bookingTables.cafeTable',
                'tableSessionTables.cafeTable',
            ]);
        }, 3);
    }


    /**
     * Mengonversi pre-order booking menjadi Order dan OrderItems.
     *
     * Status kitchen dipertahankan dari booking_preorder_items.
     * Konversi dilakukan dalam transaksi check-in yang sama.
     */

    /**
     * Mengonversi pre-order booking menjadi Order dan OrderItems.
     *
     * Status kitchen dipertahankan dari booking_preorder_items.
     * Konversi dilakukan dalam transaksi check-in yang sama.
     */
    private function convertPreorderToOrder(
        Booking $booking,
        TableSession $session
    ): ?Order {
        /*
    |--------------------------------------------------------------------------
    | 1. Ambil dan kunci header pre-order
    |--------------------------------------------------------------------------
    */

        $preorder = DB::table('booking_preorders')
            ->where('booking_id', $booking->id)
            ->lockForUpdate()
            ->first();

        // Booking tanpa pre-order tetap boleh check-in.
        if (!$preorder) {
            return null;
        }

        /*
    |--------------------------------------------------------------------------
    | 2. Periksa apakah pre-order sudah pernah dikonversi
    |--------------------------------------------------------------------------
    */

        if ($preorder->order_id !== null) {
            $existingOrder = Order::query()
                ->whereKey($preorder->order_id)
                ->where('table_session_id', $session->id)
                ->with('items.options')
                ->first();

            if (!$existingOrder) {
                throw new \RuntimeException(
                    'Data konversi pre-order tidak konsisten.'
                );
            }

            return $existingOrder;
        }

        /*
    |--------------------------------------------------------------------------
    | 3. Ambil dan kunci seluruh item pre-order
    |--------------------------------------------------------------------------
    */

        $preorderItems = DB::table('booking_preorder_items')
            ->where('booking_preorder_id', $preorder->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($preorderItems->isEmpty()) {
            throw ValidationException::withMessages([
                'preorder' => [
                    'Header pre-order ditemukan, tetapi tidak memiliki item.',
                ],
            ]);
        }

        // Header belum dikonversi, sehingga item tidak boleh
        // sudah mempunyai referensi OrderItem.
        if ($preorderItems->contains(
            fn($item) => $item->order_item_id !== null
        )) {
            throw new \RuntimeException(
                'Ditemukan item pre-order yang sudah tertaut ke OrderItem, '
                    . 'tetapi header belum dikonversi.'
            );
        }

        /*
    |--------------------------------------------------------------------------
    | 4. Ambil dan kunci seluruh pilihan tambahan
    |--------------------------------------------------------------------------
    */

        $preorderItemIds = $preorderItems
            ->pluck('id')
            ->all();

        $preorderOptions = DB::table('booking_preorder_item_options')
            ->whereIn('booking_preorder_item_id', $preorderItemIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->groupBy('booking_preorder_item_id');

        /*
    |--------------------------------------------------------------------------
    | 5. Hitung subtotal berdasarkan snapshot
    |--------------------------------------------------------------------------
    |
   
    */

        $subtotalCents = 0;

        foreach ($preorderItems as $item) {
            if ($item->status === 'cancelled') {
                continue;
            }

            $menuPriceCents = (int) round(
                (float) $item->unit_price_snapshot * 100
            );

            $optionPriceCents = 0;

            foreach (
                $preorderOptions->get($item->id, collect()) as $option
            ) {
                $additionalPriceCents = (int) round(
                    (float) $option->additional_price_snapshot * 100
                );

                $optionPriceCents +=
                    $additionalPriceCents * (int) $option->quantity;
            }

            $subtotalCents += (
                $menuPriceCents + $optionPriceCents
            ) * (int) $item->quantity;
        }

        $subtotal = $subtotalCents / 100;

        /*
    |--------------------------------------------------------------------------
    | 6. Tentukan status Order berdasarkan status item
    |--------------------------------------------------------------------------
    */

        $itemStatuses = $preorderItems
            ->pluck('status')
            ->all();

        $allCancelled = collect($itemStatuses)
            ->every(fn($status) => $status === 'cancelled');

        $allServedOrCancelled = collect($itemStatuses)
            ->every(
                fn($status) =>
                in_array($status, ['served', 'cancelled'], true)
            );

        $allReadyOrServed = collect($itemStatuses)
            ->every(
                fn($status) =>
                in_array($status, ['ready', 'served', 'cancelled'], true)
            );

        if ($allCancelled) {
            $orderStatus = 'cancelled';
        } elseif ($allServedOrCancelled) {
            $orderStatus = 'served';
        } elseif (in_array('preparing', $itemStatuses, true)) {
            $orderStatus = 'preparing';
        } elseif ($allReadyOrServed) {
            $orderStatus = 'ready';
        } else {
            $orderStatus = 'received';
        }

        /*
    |--------------------------------------------------------------------------
    | 7. Buat Order
    |--------------------------------------------------------------------------
    */

        $order = Order::query()->create([
            'table_session_id' => $session->id,

            'order_code' => 'NC-ORD-' . Str::upper(Str::random(8)),

            'order_type' => 'dine_in',
            'status' => $orderStatus,

            'subtotal' => $subtotal,

            // Pajak dan service dihitung saat settlement.
            'tax_rate_snapshot' => 0,
            'tax_amount' => 0,

            'service_rate_snapshot' => 0,
            'service_amount' => 0,

            'total_amount' => $subtotal,

            'notes' => 'Pre-order dari booking ' . $booking->booking_code,
        ]);

        /*
    |--------------------------------------------------------------------------
    | 8. Konversi setiap item dan pilihan tambahan
    |--------------------------------------------------------------------------
    */

        foreach ($preorderItems as $item) {
            $isCancelled = $item->status === 'cancelled';

            $orderItem = OrderItem::query()->create([
                'order_id' => $order->id,

                'menu_id' => $item->menu_id,

                'menu_name_snapshot' => $item->menu_name_snapshot,
                'unit_price_snapshot' => $item->unit_price_snapshot,

                'quantity' => $item->quantity,
                'notes' => $item->notes,

                // Pertahankan status kitchen.
                'status' => $item->status,

                'cancelled_by' => null,

                // updated_at menjadi waktu pembatalan sementara.
                'cancelled_at' => $isCancelled
                    ? $item->updated_at
                    : null,

                'cancellation_reason' => null,
            ]);

            /*
        |--------------------------------------------------------------------------
        | 8A. Konversi pilihan tambahan
        |--------------------------------------------------------------------------
        */

            foreach (
                $preorderOptions->get($item->id, collect()) as $option
            ) {
                OrderItemOption::query()->create([
                    'order_item_id' => $orderItem->id,

                    'menu_option_id' => $option->menu_option_id,

                    'option_name_snapshot' => $option->option_name_snapshot,

                    'additional_price_snapshot' =>
                    $option->additional_price_snapshot,

                    'quantity' => $option->quantity,
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 8B. Tautkan item pre-order ke OrderItem
        |--------------------------------------------------------------------------
        */

            $updated = DB::table('booking_preorder_items')
                ->where('id', $item->id)
                ->whereNull('order_item_id')
                ->update([
                    'order_item_id' => $orderItem->id,
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw new \RuntimeException(
                    "Gagal menautkan pre-order item ID {$item->id}."
                );
            }
        }

        /*
    |--------------------------------------------------------------------------
    | 9. Tandai header pre-order sudah dikonversi
    |--------------------------------------------------------------------------
    */

        $updated = DB::table('booking_preorders')
            ->where('id', $preorder->id)
            ->whereNull('order_id')
            ->update([
                'order_id' => $order->id,
                'converted_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new \RuntimeException(
                'Gagal menandai header pre-order sebagai terkonversi.'
            );
        }

        return $order->load([
            'items.options',
        ]);
    }



    public function completeSession(int $sessionId): TableSession
    {
        return DB::transaction(function () use ($sessionId) {

            /*
        |--------------------------------------------------------------------------
        | 1. Kunci dan validasi TableSession
        |--------------------------------------------------------------------------
        */

            $session = TableSession::query()
                ->whereKey($sessionId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'session' => ['Sesi meja tidak sedang aktif.'],
                ]);
            }

            $now = CarbonImmutable::now(self::TIMEZONE)->utc();

            if ($session->started_at->gt($now)) {
                throw ValidationException::withMessages([
                    'session' => ['Sesi meja belum dimulai.'],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 2. Validasi booking jika sesi berasal dari reservasi
        |--------------------------------------------------------------------------
        */

            $booking = null;

            if ($session->booking_id !== null) {
                $booking = Booking::query()
                    ->whereKey($session->booking_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($booking->status !== 'checked_in') {
                    throw ValidationException::withMessages([
                        'booking' => [
                            'Booking tidak dalam status checked-in.',
                        ],
                    ]);
                }
            }

            /*
        |--------------------------------------------------------------------------
        | 3. Ambil dan kunci settlement aktif
        |--------------------------------------------------------------------------
        |
        | Satu sesi menggunakan satu settlement aktif.
        | Settlement harus sudah berstatus paid.
        |
        */

            $settlement = SessionSettlement::query()
                ->where('table_session_id', $session->id)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->first();

            if (!$settlement) {
                throw ValidationException::withMessages([
                    'settlement' => [
                        'Sesi ini belum memiliki settlement.',
                    ],
                ]);
            }

            if ($settlement->status !== 'paid') {
                throw ValidationException::withMessages([
                    'settlement' => [
                        'Pembayaran settlement belum lunas.',
                    ],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 4. Kunci seluruh pembayaran settlement
        |--------------------------------------------------------------------------
        */

            $payments = DB::table('payments')
                ->where('settlement_id', $settlement->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
        |--------------------------------------------------------------------------
        | 5. Pastikan nominal pembayaran mencukupi
        |--------------------------------------------------------------------------
        |
        | Perhitungan dilakukan PostgreSQL agar tidak bergantung
        | pada perbandingan angka decimal menggunakan float PHP.
        |
        */

            $hasSufficientPayment = DB::table('session_settlements')
                ->where('id', $settlement->id)
                ->whereRaw(
                    '(
                    SELECT COALESCE(SUM(p.amount), 0)
                    FROM payments AS p
                    WHERE p.settlement_id = session_settlements.id
                    AND p.purpose = ?
                    AND p.status = ?
                ) >= amount_due',
                    ['settlement_payment', 'paid']
                )
                ->exists();

            if (!$hasSufficientPayment) {
                throw ValidationException::withMessages([
                    'payments' => [
                        'Total pembayaran settlement belum mencukupi.',
                    ],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 6. Ambil seluruh order dalam sesi
        |--------------------------------------------------------------------------
        */

            $orders = Order::query()
                ->where('table_session_id', $session->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
        |--------------------------------------------------------------------------
        | 7. Pastikan semua order sudah terhubung ke settlement
        |--------------------------------------------------------------------------
        */

            foreach ($orders as $order) {
                if ((int) $order->settlement_id !== (int) $settlement->id) {
                    throw ValidationException::withMessages([
                        'orders' => [
                            "Order {$order->order_code} belum masuk ke settlement sesi ini.",
                        ],
                    ]);
                }
            }

            /*
        |--------------------------------------------------------------------------
        | 8. Validasi seluruh item pesanan
        |--------------------------------------------------------------------------
        |
        | Status item menjadi sumber kebenaran proses dapur.
        | Item yang boleh tersisa hanya served atau cancelled.
        |
        */

            $itemsByOrder = OrderItem::query()
                ->whereIn('order_id', $orders->pluck('id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->groupBy('order_id');

            foreach ($orders as $order) {

                $items = $itemsByOrder->get($order->id, collect());

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'orders' => [
                            "Order {$order->order_code} tidak memiliki item pesanan.",
                        ],
                    ]);
                }

                $hasUnfinishedItem = $items->contains(
                    fn($item) => !in_array(
                        $item->status,
                        ['served', 'cancelled'],
                        true
                    )
                );

                if ($hasUnfinishedItem) {
                    throw ValidationException::withMessages([
                        'orders' => [
                            "Masih ada item order {$order->order_code} yang belum selesai disajikan.",
                        ],
                    ]);
                }
            }

            /*
        |--------------------------------------------------------------------------
        | 9. Ambil dan kunci seluruh alokasi meja aktif
        |--------------------------------------------------------------------------
        */

            $allocations = TableSessionTable::query()
                ->where('table_session_id', $session->id)
                ->whereNull('released_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'session' => [
                        'Tidak ada alokasi meja aktif yang dapat dilepaskan.',
                    ],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 10. Lepaskan seluruh meja
        |--------------------------------------------------------------------------
        */

            foreach ($allocations as $allocation) {
                $allocation->update([
                    'released_at' => $now,
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 11. Selesaikan TableSession
        |--------------------------------------------------------------------------
        */

            $session->update([
                'status' => 'completed',
                'ended_at' => $now,
            ]);

            /*
        |--------------------------------------------------------------------------
        | 12. Selesaikan booking jika berasal dari reservasi
        |--------------------------------------------------------------------------
        */

            if ($booking) {
                $booking->update([
                    'status' => 'completed',
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 13. Kembalikan data sesi terbaru
        |--------------------------------------------------------------------------
        */

            return $session->fresh()->load([
                'booking',
                'tableSessionTables.cafeTable',
                'orders.items',
                'settlements',
            ]);
        }, 3);
    }
}