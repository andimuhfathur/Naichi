<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingTable;
use App\Models\CafeTable;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    private const TIMEZONE = 'Asia/Makassar';

    /**
     * Membuat booking, pembayaran DP, dan pre-order opsional
     * dalam satu transaksi database.
     */
    public function create(array $data): Booking
    {
        return DB::transaction(function () use ($data) {

            /*
            |--------------------------------------------------------------------------
            | 1. Persiapan waktu dan data
            |--------------------------------------------------------------------------
            */

            $now = CarbonImmutable::now(self::TIMEZONE);

            $startsAt = CarbonImmutable::parse(
                $data['starts_at'],
                self::TIMEZONE
            );

            $startsAtUtc = $startsAt->utc()->toIso8601String();

            $startOfDayUtc = $startsAt
                ->startOfDay()
                ->utc()
                ->toIso8601String();

            $endOfDayUtc = $startsAt
                ->endOfDay()
                ->utc()
                ->toIso8601String();

            $holdMinutes = (int) config(
                'naichi.booking.hold_minutes',
                10
            );

            $expiresAt = $now->addMinutes($holdMinutes);

            $partySize = (int) $data['party_size'];

            $tableIds = array_values(array_unique(
                array_map('intval', $data['table_ids'])
            ));

            if (empty($tableIds)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Pilih minimal satu meja.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Validasi waktu reservasi
            |--------------------------------------------------------------------------
            */

            if ($startsAt->lessThanOrEqualTo($now)) {
                throw ValidationException::withMessages([
                    'starts_at' =>
                    'Waktu reservasi harus berada di masa depan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Validasi metode pembayaran
            |--------------------------------------------------------------------------
            */

            if (($data['payment_method'] ?? null) !== 'qris') {
                throw ValidationException::withMessages([
                    'payment_method' =>
                    'Pembayaran DP booking hanya tersedia melalui QRIS.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Ambil dan kunci semua meja
            |--------------------------------------------------------------------------
            */

            $tables = CafeTable::query()
                ->whereIn('id', $tableIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($tables->count() !== count($tableIds)) {
                throw ValidationException::withMessages([
                    'table_ids' => 'Beberapa meja tidak ditemukan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Validasi area meja
            |--------------------------------------------------------------------------
            */

            $areaIds = $tables->pluck('area_id')->unique();

            if ($areaIds->count() !== 1) {
                throw ValidationException::withMessages([
                    'table_ids' =>
                    'Meja yang dipilih harus berada dalam area yang sama.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Validasi kondisi meja
            |--------------------------------------------------------------------------
            */

            foreach ($tables as $table) {
                if (!$table->is_active) {
                    throw ValidationException::withMessages([
                        'table_ids' =>
                        "Meja {$table->table_code} sedang tidak aktif.",
                    ]);
                }

                if (!$table->is_reservable) {
                    throw ValidationException::withMessages([
                        'table_ids' =>
                        "Meja {$table->table_code} tidak dapat digunakan untuk reservasi.",
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Validasi kapasitas meja
            |--------------------------------------------------------------------------
            */

            $totalCapacity = $tables->sum('capacity');

            if ($totalCapacity < $partySize) {
                throw ValidationException::withMessages([
                    'party_size' =>
                    'Kapasitas meja yang dipilih tidak mencukupi jumlah pelanggan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 8. Periksa konflik reservasi
            |--------------------------------------------------------------------------
            */

            $hasConflict = Booking::query()
                ->whereBetween('starts_at', [
                    $startOfDayUtc,
                    $endOfDayUtc,
                ])
                ->whereHas('bookingTables', function ($query) use ($tableIds) {
                    $query->whereIn('cafe_table_id', $tableIds);
                })
                ->where(function ($query) use ($now) {
                    $query->whereIn('status', [
                        'confirmed',
                        'checked_in',
                    ])
                        ->orWhere(function ($pendingQuery) use ($now) {
                            $pendingQuery
                                ->where('status', 'pending_payment')
                                ->where('expires_at', '>', $now);
                        });
                })
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'table_ids' =>
                    'Salah satu meja sudah memiliki reservasi pada tanggal tersebut.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Hitung nominal DP
            |--------------------------------------------------------------------------
            */

            $dpPerTable = (int) config(
                'naichi.booking.dp_per_table',
                20000
            );

            if ($dpPerTable <= 0) {
                throw new \RuntimeException(
                    'Konfigurasi nominal DP per meja tidak valid.'
                );
            }

            $dpAmount = $tables->count() * $dpPerTable;

            /*
            |--------------------------------------------------------------------------
            | 10. Buat booking
            |--------------------------------------------------------------------------
            */

            $booking = Booking::create([
                'created_by' => $data['created_by'] ?? null,
                'table_combination_id' => null,

                'booking_code' =>
                'NC-RSV-' . Str::upper(Str::random(8)),

                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,

                'starts_at' => $startsAtUtc,
                'slot_end_at' => null,

                'party_size' => $partySize,
                'status' => 'pending_payment',

                'expires_at' => $expiresAt,

                'notes' => $data['notes'] ?? null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | 11. Simpan meja booking
            |--------------------------------------------------------------------------
            */

            foreach ($tables as $table) {
                BookingTable::create([
                    'booking_id' => $booking->id,
                    'cafe_table_id' => $table->id,
                    'allocated_capacity' => $table->capacity,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 12. Buat pembayaran DP
            |--------------------------------------------------------------------------
            |
            | order_id tidak digunakan karena kolom tersebut
            | sudah dihapus dari tabel payments.
            |
            */

            Payment::create([
                'booking_id' => $booking->id,

                'payment_code' =>
                'NC-PAY-' . Str::upper(Str::random(8)),

                'purpose' => 'booking_dp',
                'amount' => $dpAmount,
                'method' => 'qris',
                'provider' => 'midtrans',
                'status' => 'pending',
            ]);

            /*
            |--------------------------------------------------------------------------
            | 13. Simpan pre-order jika customer memilih menu
            |--------------------------------------------------------------------------
            */

            $preorderItems = $data['preorder_items'] ?? [];

            if (!empty($preorderItems)) {
                $this->storePreorder(
                    $booking,
                    $preorderItems
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 14. Kembalikan booking
            |--------------------------------------------------------------------------
            */

            return $booking->load([
                'bookingTables.cafeTable',
                'payments',
                'tableCombination',
            ]);
        }, 3);
    }

    /**
     * Menyimpan pre-order beserta snapshot menu dan pilihan tambahan.
     */
    private function storePreorder(
        Booking $booking,
        array $items
    ): void {
        /*
        |--------------------------------------------------------------------------
        | 1. Ambil seluruh menu dan kunci datanya
        |--------------------------------------------------------------------------
        */

        $menuIds = collect($items)
            ->pluck('menu_id')
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $menus = DB::table('menus')
            ->whereIn('id', $menuIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($menus->count() !== $menuIds->count()) {
            throw ValidationException::withMessages([
                'preorder_items' =>
                'Beberapa menu tidak ditemukan.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Validasi ketersediaan menu
        |--------------------------------------------------------------------------
        */

        foreach ($menus as $menu) {
            if (!$menu->is_active || !$menu->is_available) {
                throw ValidationException::withMessages([
                    'preorder_items' =>
                    "Menu {$menu->name} sedang tidak tersedia.",
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Ambil dan kunci option group
        |--------------------------------------------------------------------------
        */

        $groups = DB::table('menu_option_groups')
            ->whereIn('menu_id', $menuIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $groupsByMenu = $groups->groupBy('menu_id');

        /*
        |--------------------------------------------------------------------------
        | 4. Ambil dan kunci seluruh opsi yang diminta
        |--------------------------------------------------------------------------
        */

        $selectedOptionIds = collect($items)
            ->flatMap(
                fn($item) => collect($item['options'] ?? [])
                    ->pluck('menu_option_id')
            )
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $options = collect();

        if ($selectedOptionIds->isNotEmpty()) {
            $options = DB::table('menu_options')
                ->whereIn('id', $selectedOptionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($options->count() !== $selectedOptionIds->count()) {
                throw ValidationException::withMessages([
                    'preorder_items' =>
                    'Beberapa pilihan tambahan tidak ditemukan.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Buat header pre-order
        |--------------------------------------------------------------------------
        */

        $now = now();

        $preorderId = DB::table('booking_preorders')->insertGetId([
            'booking_id' => $booking->id,
            'order_id' => null,
            'converted_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 6. Simpan setiap item pre-order
        |--------------------------------------------------------------------------
        */

        foreach ($items as $index => $item) {
            $menuId = (int) $item['menu_id'];

            $menu = $menus->get($menuId);

            $itemOptions = collect($item['options'] ?? []);

            $menuGroups = $groupsByMenu->get($menuId, collect());

            /*
            |--------------------------------------------------------------------------
            | 6A. Pastikan opsi berasal dari menu yang dipilih
            |--------------------------------------------------------------------------
            */

            $allowedGroupIds = $menuGroups
                ->pluck('id')
                ->map(fn($id) => (int) $id);

            $allowedOptionIds = $options
                ->filter(
                    fn($option) =>
                    $allowedGroupIds->contains(
                        (int) $option->menu_option_group_id
                    )
                )
                ->pluck('id')
                ->map(fn($id) => (int) $id);

            $submittedOptionIds = $itemOptions
                ->pluck('menu_option_id')
                ->map(fn($id) => (int) $id);

            if ($submittedOptionIds->unique()->count() !== $submittedOptionIds->count()) {
                throw ValidationException::withMessages([
                    "preorder_items.{$index}.options" =>
                    'Pilihan tambahan yang sama tidak boleh dikirim dua kali.',
                ]);
            }

            foreach ($submittedOptionIds as $optionId) {
                if (!$allowedOptionIds->contains($optionId)) {
                    throw ValidationException::withMessages([
                        "preorder_items.{$index}.options" =>
                        'Pilihan tambahan tidak sesuai dengan menu yang dipilih.',
                    ]);
                }

                $option = $options->get($optionId);

                if (!$option->is_available) {
                    throw ValidationException::withMessages([
                        "preorder_items.{$index}.options" =>
                        "Pilihan {$option->name} sedang tidak tersedia.",
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 6B. Validasi min_select, max_select, dan is_required
            |--------------------------------------------------------------------------
            */

            foreach ($menuGroups as $group) {
                $selectedCount = $submittedOptionIds
                    ->filter(function ($optionId) use ($options, $group) {
                        $option = $options->get($optionId);

                        return $option
                            && (int) $option->menu_option_group_id === (int) $group->id;
                    })
                    ->count();

                $minimum = max(
                    (int) $group->min_select,
                    $group->is_required ? 1 : 0
                );

                $maximum = (int) $group->max_select;

                if ($selectedCount < $minimum) {
                    throw ValidationException::withMessages([
                        "preorder_items.{$index}.options" =>
                        "Pilihan untuk grup {$group->name} belum memenuhi jumlah minimal.",
                    ]);
                }

                if ($selectedCount > $maximum) {
                    throw ValidationException::withMessages([
                        "preorder_items.{$index}.options" =>
                        "Pilihan untuk grup {$group->name} melebihi jumlah maksimal.",
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 6C. Simpan snapshot item
            |--------------------------------------------------------------------------
            */

            $preorderItemId = DB::table('booking_preorder_items')
                ->insertGetId([
                    'booking_preorder_id' => $preorderId,
                    'menu_id' => $menu->id,

                    'menu_name_snapshot' => $menu->name,
                    'unit_price_snapshot' => $menu->price,

                    'quantity' => (int) $item['quantity'],
                    'notes' => $item['notes'] ?? null,

                    'status' => 'received',

                    'order_item_id' => null,

                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            /*
            |--------------------------------------------------------------------------
            | 6D. Simpan snapshot pilihan tambahan
            |--------------------------------------------------------------------------
            */

            foreach ($itemOptions as $selectedOption) {
                $optionId = (int) $selectedOption['menu_option_id'];

                $option = $options->get($optionId);

                DB::table('booking_preorder_item_options')
                    ->insert([
                        'booking_preorder_item_id' => $preorderItemId,

                        'menu_option_id' => $option->id,

                        'option_name_snapshot' => $option->name,
                        'additional_price_snapshot' =>
                        $option->additional_price,

                        'quantity' => (int) (
                            $selectedOption['quantity'] ?? 1
                        ),

                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        }
    }
}