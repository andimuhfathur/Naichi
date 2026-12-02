<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\Order;
use App\Models\SessionSettlement;
use App\Models\TableSession;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class OrderService
{
    public function create(
        TableSession $tableSession,
        array $data
    ): Order {
        return DB::transaction(function () use (
            $tableSession,
            $data
        ) {
            /*
            |--------------------------------------------------------------------------
            | 1. Lock dan validasi TableSession
            |--------------------------------------------------------------------------
            */

            $session = TableSession::query()
                ->whereKey($tableSession->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'session' => 'Sesi meja tidak aktif.',
                ]);
            }

            /*
|--------------------------------------------------------------------------
| Cek Settlement
|--------------------------------------------------------------------------
|
| Jika tagihan sudah diterbitkan, pelanggan tidak boleh
| menambahkan pesanan baru ke sesi tersebut.
|
*/

            $hasActiveSettlement = SessionSettlement::query()
                ->where('table_session_id', $session->id)
                ->whereIn('status', ['pending', 'paid'])
                ->exists();

            if ($hasActiveSettlement) {
                throw ValidationException::withMessages([
                    'session' => 'Tagihan sudah diterbitkan. Pesanan baru tidak dapat ditambahkan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Ambil konfigurasi CafeSetting
            |--------------------------------------------------------------------------
            |
            | Seeder harus membuat satu record dengan ID = 1.
            | sharedLock menjaga konsistensi snapshot selama transaksi.
            |
            */

           
            /*
            |--------------------------------------------------------------------------
            | 3. Ambil dan lock seluruh menu
            |--------------------------------------------------------------------------
            */

            $menuIds = collect($data['items'])
                ->pluck('menu_id')
                ->unique()
                ->sort()
                ->values();

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($menus->count() !== $menuIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu menu tidak ditemukan.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Persiapkan perhitungan
            |--------------------------------------------------------------------------
            */

            $subtotalCents = 0;
            $preparedItems = [];

            foreach ($data['items'] as $index => $itemData) {

                $menu = $menus->get($itemData['menu_id']);

                if (!$menu->is_active || !$menu->is_available) {
                    throw ValidationException::withMessages([
                        "items.$index.menu_id" =>
                        "Menu {$menu->name} sedang tidak tersedia.",
                    ]);
                }

                $quantity = (int) $itemData['quantity'];

                if ($quantity < 1) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" =>
                        'Jumlah menu minimal satu.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | 5. Lock kelompok opsi
                |--------------------------------------------------------------------------
                */

                $groups = MenuOptionGroup::query()
                    ->where('menu_id', $menu->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $selectedOptions = $itemData['options'] ?? [];

                $optionIds = collect($selectedOptions)
                    ->pluck('menu_option_id');

                if ($optionIds->unique()->count() !== $optionIds->count()) {
                    throw ValidationException::withMessages([
                        "items.$index.options" =>
                        'Opsi yang sama tidak boleh dikirim dua kali.',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | 6. Ambil opsi yang benar-benar milik menu
                |--------------------------------------------------------------------------
                */

                $options = collect();

                if ($optionIds->isNotEmpty()) {

                    $options = MenuOption::query()
                        ->whereIn('id', $optionIds)
                        ->whereHas(
                            'optionGroup',
                            fn($query) => $query->where(
                                'menu_id',
                                $menu->id
                            )
                        )
                        ->with('optionGroup')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');
                }

                if ($options->count() !== $optionIds->count()) {
                    throw ValidationException::withMessages([
                        "items.$index.options" =>
                        'Terdapat opsi yang tidak valid untuk menu ini.',
                    ]);
                }


                /*
|--------------------------------------------------------------------------
| 7. Validasi pilihan setiap kelompok
|--------------------------------------------------------------------------
*/

                $selectedByGroup = [];

                foreach ($selectedOptions as $optionData) {

                    $optionId = (int) $optionData['menu_option_id'];

                    $option = $options->get($optionId);

                    if (!$option) {
                        throw ValidationException::withMessages([
                            "items.$index.options" =>
                            "Opsi dengan ID {$optionId} tidak ditemukan untuk menu {$menu->name}.",
                        ]);
                    }

                    if (!$option->is_available) {
                        throw ValidationException::withMessages([
                            "items.$index.options" =>
                            "Opsi {$option->name} tidak tersedia.",
                        ]);
                    }

                    $optionQuantity = (int) ($optionData['quantity'] ?? 1);

                    if ($optionQuantity < 1) {
                        throw ValidationException::withMessages([
                            "items.$index.options" =>
                            'Jumlah opsi minimal satu.',
                        ]);
                    }

                    $groupId = (int) $option->menu_option_group_id;

                    if (!$groups->has($groupId)) {
                        throw ValidationException::withMessages([
                            "items.$index.options" =>
                            "Kelompok opsi untuk {$option->name} tidak valid.",
                        ]);
                    }

                    $selectedByGroup[$groupId][] = [
                        'option' => $option,
                        'quantity' => $optionQuantity,
                    ];
                }

                foreach ($groups as $group) {

                    $selectedCount = count(
                        $selectedByGroup[$group->id] ?? []
                    );

                    $minimum = max(
                        (int) $group->min_select,
                        $group->is_required ? 1 : 0
                    );

                    $maximum = (int) $group->max_select;

                    if ($maximum < $minimum) {
                        throw new \RuntimeException(
                            "Konfigurasi kelompok {$group->name} tidak valid."
                        );
                    }

                    if (
                        $selectedCount < $minimum ||
                        $selectedCount > $maximum
                    ) {
                        throw ValidationException::withMessages([
                            "items.$index.options" =>
                            "Kelompok {$group->name}: dipilih {$selectedCount}, " .
                                "minimal {$minimum}, maksimal {$maximum}.",
                        ]);
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | 8. Hitung harga menu dan opsi
                |--------------------------------------------------------------------------
                */

                $menuPriceCents = $this->toCents($menu->price);

                $optionPriceCents = 0;
                $preparedOptions = [];

                foreach ($selectedByGroup as $groupOptions) {

                    foreach ($groupOptions as $selected) {

                        $option = $selected['option'];
                        $optionQuantity = $selected['quantity'];

                        $additionalPriceCents = $this->toCents(
                            $option->additional_price
                        );

                        $optionPriceCents +=
                            $additionalPriceCents * $optionQuantity;

                        $preparedOptions[] = [
                            'menu_option_id' => $option->id,
                            'option_name_snapshot' => $option->name,
                            'additional_price_snapshot' =>
                            $option->additional_price,
                            'quantity' => $optionQuantity,
                        ];
                    }
                }

                $unitPriceCents =
                    $menuPriceCents + $optionPriceCents;

                $lineTotalCents =
                    $unitPriceCents * $quantity;

                $subtotalCents += $lineTotalCents;

                $preparedItems[] = [
                    'menu_id' => $menu->id,
                    'menu_name_snapshot' => $menu->name,
                    'unit_price_snapshot' => $menu->price,
                    'quantity' => $quantity,
                    'notes' => $itemData['notes'] ?? null,
                    'options' => $preparedOptions,
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Hitung pajak dan service charge
            |--------------------------------------------------------------------------
            |
            | Keduanya dihitung dari subtotal.
            |
            */



            /*
            |--------------------------------------------------------------------------
            | 10. Buat Order
            |--------------------------------------------------------------------------
            */

            $order = Order::create([
                'table_session_id' => $session->id,

                'order_code' => $this->generateOrderCode(),

                'order_type' => 'dine_in',
                'status' => 'received',

                // Subtotal menu dan opsi.
                'subtotal' => $this->fromCents($subtotalCents),

                // Pajak dihitung saat settlement dibuat.
                'tax_rate_snapshot' => '0.00',
                'tax_amount' => '0.00',

                // Service charge dihitung saat settlement dibuat.
                'service_rate_snapshot' => '0.00',
                'service_amount' => '0.00',

                // Total order sementara sama dengan subtotal.
                'total_amount' => $this->fromCents($subtotalCents),
            ]);

            /*
            |--------------------------------------------------------------------------
            | 11. Simpan OrderItem dan OrderItemOption
            |--------------------------------------------------------------------------
            */

            foreach ($preparedItems as $preparedItem) {

                $item = $order->items()->create([
                    'menu_id' => $preparedItem['menu_id'],
                    'menu_name_snapshot' =>
                    $preparedItem['menu_name_snapshot'],

                    'unit_price_snapshot' =>
                    $preparedItem['unit_price_snapshot'],

                    'quantity' => $preparedItem['quantity'],
                    'notes' => $preparedItem['notes'],
                    'status' => 'received',
                ]);

                if (!empty($preparedItem['options'])) {

                    $item->options()->createMany(
                        $preparedItem['options']
                    );
                }
            }

            return $order->load([
                'items.options',
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: Generate order code
    |--------------------------------------------------------------------------
    */

    private function generateOrderCode(): string
    {
        return 'ORD-' .
            now()->format('ymdHis') .
            '-' .
            Str::upper(Str::random(5));
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: Ubah nominal menjadi integer sen
    |--------------------------------------------------------------------------
    */

    private function toCents(string|int|float $amount): int
    {
        $amount = number_format(
            (float) $amount,
            2,
            '.',
            ''
        );

        [$whole, $fraction] = explode('.', $amount);

        return ((int) $whole * 100) + (int) $fraction;
    }

    /*
    |--------------------------------------------------------------------------
    | Helper: Hitung persentase dengan pembulatan dua desimal
    |--------------------------------------------------------------------------
    */

    
    /*
    |--------------------------------------------------------------------------
    | Helper: Integer sen menjadi nominal decimal
    |--------------------------------------------------------------------------
    */

    private function fromCents(int $amount): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($amount, 100),
            $amount % 100
        );
    }
}