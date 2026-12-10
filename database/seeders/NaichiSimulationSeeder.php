<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\IngredientUnit;
use App\Models\Menu;
use App\Models\Recipe;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\RecipeService;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NaichiSimulationSeeder extends Seeder
{
    private const MARKER = 'SIMULASI PENGUJIAN NAICHI';

    public function run(): void
    {
        $adminId = User::query()
            ->where('email', 'admin@naichicafe.com')
            ->value('id');

        if (!$adminId) {
            throw new RuntimeException('Admin Naichi tidak ditemukan.');
        }

        $units = IngredientUnit::query()
            ->whereIn('unit_code', ['KG', 'L', 'PCS'])
            ->where('is_active', true)
            ->get()
            ->keyBy('unit_code');

        foreach (['KG', 'L', 'PCS'] as $unit) {
            if (!$units->has($unit)) {
                throw new RuntimeException("Satuan {$unit} tidak ditemukan atau tidak aktif.");
            }
        }

        $ingredients = [
            ['roti_tawar', 'Roti Tawar', 'Bahan Roti', 'PCS'],
            ['margarin', 'Margarin', 'Bahan Roti', 'KG'],
            ['tepung_roti', 'Tepung Roti / Breadcrumb', 'Bahan Pokok', 'KG'],
            ['mie_telur', 'Mi Telur', 'Bahan Pokok', 'KG'],
            ['teh_bubuk', 'Teh Bubuk', 'Bahan Minuman', 'KG'],
            ['cokelat_bubuk', 'Cokelat Bubuk', 'Bahan Minuman', 'KG'],
            ['green_tea_bubuk', 'Bubuk Green Tea', 'Bahan Minuman', 'KG'],
            ['thai_tea_bubuk', 'Bubuk Thai Tea', 'Bahan Minuman', 'KG'],
            ['taro_bubuk', 'Bubuk Taro', 'Bahan Minuman', 'KG'],
            ['air_bersih', 'Air Bersih', 'Operasional', 'L'],
        ];

        /*
         * Takaran adalah satuan dasar:
         * KG = kilogram, L = liter, PCS = buah/unit.
         */
        $stockOpening = [
            'udang' => 25,
            'cumi' => 15,
            'alpukat' => 20,
            'jeruk_manis' => 25,
            'jeruk_nipis' => 10,
            'bawang_bombay' => 10,
            'bawang_merah' => 10,
            'bawang_putih' => 8,
            'cabai_rawit' => 5,
            'cabai_merah' => 8,
            'tomat' => 15,
            'kentang' => 30,
            'wortel' => 10,
            'pisang' => 200,
            'buah_naga' => 20,
            'sawi_hijau' => 100,
            'ayam_potong' => 100,
            'telur_ayam' => 500,
            'air_mineral_600ml' => 200,
            'beras' => 50,
            'minyak_goreng' => 40,
            'gula_pasir' => 25,
            'susu_uht' => 50,
            'susu_kental_manis' => 50,
            'tepung_terigu' => 25,
            'garam_dapur' => 5,
            'bubuk_minuman' => 10,
            'kopi_biji' => 10,
            'sirup_brown_sugar' => 20,
            'roti_tawar' => 200,
            'margarin' => 10,
            'tepung_roti' => 15,
            'mie_telur' => 30,
            'teh_bubuk' => 5,
            'cokelat_bubuk' => 10,
            'green_tea_bubuk' => 5,
            'thai_tea_bubuk' => 5,
            'taro_bubuk' => 5,
            'air_bersih' => 200,
        ];

        /*
         * Format item resep:
         * [kode_bahan, jumlah_satuan_dasar, waste_persen]
         */
        $recipes = [
            [
                'menu' => 'Chicken Katsu',
                'items' => [
                    ['ayam_potong', 1, 3],
                    ['tepung_terigu', 0.04, 2],
                    ['tepung_roti', 0.06, 2],
                    ['telur_ayam', 1, 2],
                    ['minyak_goreng', 0.08, 2],
                    ['garam_dapur', 0.003, 0],
                ],
            ],
            [
                'menu' => 'Roti Bakar',
                'items' => [
                    ['roti_tawar', 2, 1],
                    ['margarin', 0.015, 2],
                    ['cokelat_bubuk', 0.015, 2],
                    ['susu_kental_manis', 0.02, 1],
                    ['gula_pasir', 0.01, 0],
                ],
            ],
            [
                'menu' => 'Udang Asam Pedas',
                'items' => [
                    ['udang', 0.15, 3],
                    ['bawang_merah', 0.02, 2],
                    ['bawang_putih', 0.01, 2],
                    ['cabai_rawit', 0.015, 3],
                    ['cabai_merah', 0.02, 3],
                    ['tomat', 0.05, 2],
                    ['jeruk_nipis', 0.02, 2],
                    ['minyak_goreng', 0.02, 1],
                ],
            ],
            [
                'menu' => 'Nasi Goreng Seafood',
                'items' => [
                    ['beras', 0.1, 2],
                    ['udang', 0.05, 3],
                    ['cumi', 0.05, 3],
                    ['telur_ayam', 1, 2],
                    ['bawang_merah', 0.015, 2],
                    ['bawang_putih', 0.01, 2],
                    ['cabai_merah', 0.01, 2],
                    ['minyak_goreng', 0.025, 1],
                ],
            ],
            [
                'menu' => 'Chocolate',
                'items' => [
                    ['cokelat_bubuk', 0.03, 2],
                    ['susu_uht', 0.2, 1],
                    ['gula_pasir', 0.015, 1],
                    ['air_bersih', 0.05, 0],
                ],
            ],
            [
                'menu' => 'Lemon Tea',
                'items' => [
                    ['teh_bubuk', 0.005, 2],
                    ['jeruk_nipis', 0.025, 3],
                    ['gula_pasir', 0.02, 1],
                    ['air_bersih', 0.25, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Kopi Susu',
                'items' => [
                    ['kopi_biji', 0.018, 2],
                    ['susu_uht', 0.15, 1],
                    ['gula_pasir', 0.015, 1],
                    ['air_bersih', 0.1, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Green Tea',
                'items' => [
                    ['green_tea_bubuk', 0.02, 2],
                    ['susu_uht', 0.15, 1],
                    ['gula_pasir', 0.015, 1],
                    ['air_bersih', 0.1, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Mie Goreng Jakarta',
                'items' => [
                    ['mie_telur', 0.12, 2],
                    ['telur_ayam', 1, 2],
                    ['sawi_hijau', 1, 2],
                    ['wortel', 0.03, 2],
                    ['bawang_putih', 0.01, 2],
                    ['minyak_goreng', 0.02, 1],
                ],
            ],
            [
                'menu' => 'Ayam Lalapan',
                'items' => [
                    ['ayam_potong', 1, 3],
                    ['tomat', 0.04, 2],
                    ['cabai_rawit', 0.015, 3],
                    ['bawang_merah', 0.015, 2],
                    ['bawang_putih', 0.01, 2],
                    ['beras', 0.1, 2],
                    ['minyak_goreng', 0.06, 2],
                ],
            ],
            [
                'menu' => 'Ayam Asam Pedas',
                'items' => [
                    ['ayam_potong', 1, 3],
                    ['tomat', 0.05, 2],
                    ['cabai_merah', 0.02, 3],
                    ['cabai_rawit', 0.01, 3],
                    ['bawang_merah', 0.02, 2],
                    ['bawang_putih', 0.01, 2],
                    ['jeruk_nipis', 0.02, 2],
                    ['minyak_goreng', 0.025, 1],
                ],
            ],
            [
                'menu' => 'Mie Kuah',
                'items' => [
                    ['mie_telur', 0.12, 2],
                    ['telur_ayam', 1, 2],
                    ['sawi_hijau', 1, 2],
                    ['wortel', 0.03, 2],
                    ['bawang_putih', 0.01, 2],
                    ['air_bersih', 0.3, 0],
                ],
            ],
            [
                'menu' => 'Thai Tea',
                'items' => [
                    ['thai_tea_bubuk', 0.02, 2],
                    ['susu_uht', 0.12, 1],
                    ['susu_kental_manis', 0.02, 1],
                    ['gula_pasir', 0.01, 1],
                    ['air_bersih', 0.12, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Americano',
                'items' => [
                    ['kopi_biji', 0.018, 2],
                    ['air_bersih', 0.25, 0],
                ],
            ],
            [
                'menu' => 'Pisang Crispy',
                'items' => [
                    ['pisang', 1, 2],
                    ['tepung_terigu', 0.05, 2],
                    ['telur_ayam', 0.5, 2],
                    ['gula_pasir', 0.01, 1],
                    ['minyak_goreng', 0.06, 2],
                ],
            ],
            [
                'menu' => 'Air Mineral 600ml',
                'items' => [
                    ['air_mineral_600ml', 1, 0],
                ],
            ],
            [
                'menu' => 'Taro',
                'items' => [
                    ['taro_bubuk', 0.02, 2],
                    ['susu_uht', 0.15, 1],
                    ['gula_pasir', 0.015, 1],
                    ['air_bersih', 0.1, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Buah Naga',
                'items' => [
                    ['buah_naga', 0.15, 3],
                    ['susu_uht', 0.1, 1],
                    ['gula_pasir', 0.015, 1],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Mie Titi',
                'items' => [
                    ['mie_telur', 0.15, 2],
                    ['udang', 0.05, 3],
                    ['cumi', 0.04, 3],
                    ['ayam_potong', 0.25, 3],
                    ['telur_ayam', 1, 2],
                    ['sawi_hijau', 1, 2],
                    ['wortel', 0.03, 2],
                    ['air_bersih', 0.2, 0],
                ],
            ],
            [
                'menu' => 'Jeruk',
                'items' => [
                    ['jeruk_manis', 0.2, 3],
                    ['air_bersih', 0.05, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Nasi Goreng Jakarta',
                'items' => [
                    ['beras', 0.1, 2],
                    ['telur_ayam', 1, 2],
                    ['bawang_merah', 0.015, 2],
                    ['bawang_putih', 0.01, 2],
                    ['cabai_merah', 0.01, 2],
                    ['sawi_hijau', 1, 2],
                    ['minyak_goreng', 0.025, 1],
                ],
            ],
            [
                'menu' => 'Kentang Goreng',
                'items' => [
                    ['kentang', 0.15, 3],
                    ['minyak_goreng', 0.08, 2],
                    ['garam_dapur', 0.003, 0],
                ],
            ],
            [
                'menu' => 'Udang Lada Hitam',
                'items' => [
                    ['udang', 0.15, 3],
                    ['bawang_bombay', 0.03, 2],
                    ['bawang_putih', 0.01, 2],
                    ['cabai_merah', 0.015, 2],
                    ['tomat', 0.03, 2],
                    ['minyak_goreng', 0.02, 1],
                ],
            ],
            [
                'menu' => 'Alpukat',
                'items' => [
                    ['alpukat', 0.15, 3],
                    ['susu_uht', 0.1, 1],
                    ['gula_pasir', 0.015, 1],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Kopi Aren',
                'items' => [
                    ['kopi_biji', 0.018, 2],
                    ['susu_uht', 0.15, 1],
                    ['sirup_brown_sugar', 0.03, 1],
                    ['air_bersih', 0.08, 0],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
            [
                'menu' => 'Brown Sugar',
                'items' => [
                    ['susu_uht', 0.2, 1],
                    ['sirup_brown_sugar', 0.035, 1],
                    ['gula_pasir', 0.005, 1],
                    ['es_batu_kristal', 1, 0],
                ],
            ],
        ];

        DB::transaction(function () use (
            $ingredients,
            $stockOpening,
            $recipes,
            $units,
            $adminId
        ) {
            /*
             * 1. Tambahkan master bahan yang belum tersedia.
             * Bahan yang sudah ada tidak ditimpa.
             */
            foreach ($ingredients as [$code, $name, $category, $unitCode]) {
                Ingredient::query()->firstOrCreate(
                    ['ingredient_code' => $code],
                    [
                        'name' => $name,
                        'category' => $category,
                        'base_unit_id' => $units[$unitCode]->id,
                        'minimum_stock' => 0,
                        'description' => self::MARKER . '. Master bahan untuk pengujian sistem, belum diverifikasi sebagai data operasional.',
                        'is_active' => true,
                    ]
                );
            }

            /*
             * 2. Pastikan semua bahan resep aktif.
             */
            $ingredientMap = Ingredient::query()
                ->get()
                ->keyBy('ingredient_code');

            foreach ($recipes as $recipeData) {
                foreach ($recipeData['items'] as [$code]) {
                    $ingredient = $ingredientMap->get($code);

                    if (!$ingredient) {
                        throw new RuntimeException("Bahan resep {$code} tidak ditemukan.");
                    }

                    if (!$ingredient->is_active) {
                        throw new RuntimeException("Bahan {$code} tidak aktif. Seeder dihentikan agar master data tidak diaktifkan diam-diam.");
                    }
                }
            }

            /*
             * 3. Catat stok awal satu kali per bahan.
             */
            $stockService = app(StockMovementService::class);

            foreach ($stockOpening as $code => $quantity) {
                $ingredient = $ingredientMap->get($code);

                if (!$ingredient) {
                    throw new RuntimeException("Bahan stok {$code} tidak ditemukan.");
                }

                $reference = 'SIM-OPENING-' . strtoupper($code);

                $alreadySeeded = StockMovement::query()
                    ->where('reference_code', $reference)
                    ->exists();

                if ($alreadySeeded) {
                    continue;
                }

                $movement = $stockService->adjust(
                    (int) $ingredient->id,
                    (float) $quantity,
                    'in',
                    (int) $adminId,
                    self::MARKER . ' | Stok awal simulasi untuk ' . $ingredient->name
                );

                $movement->update([
                    'reference_code' => $reference,
                ]);
            }

            /*
             * 4. Buat atau perbarui resep simulasi.
             */
            $recipeService = app(RecipeService::class);

            foreach ($recipes as $recipeData) {
                $menu = Menu::query()
                    ->where('name', $recipeData['menu'])
                    ->first();

                if (!$menu) {
                    throw new RuntimeException("Menu {$recipeData['menu']} tidak ditemukan.");
                }

                $items = [];

                foreach ($recipeData['items'] as [$code, $quantity, $waste]) {
                    $items[] = [
                        'ingredient_id' => $ingredientMap[$code]->id,
                        'quantity_required' => $quantity,
                        'waste_percentage' => $waste,
                        'notes' => self::MARKER,
                    ];
                }

                $notes = self::MARKER
                    . ' | Resep simulasi untuk pengujian Kitchen, Inventory, dan AI. '
                    . 'Takaran belum divalidasi sebagai standar produksi.';

                $recipe = Recipe::query()
                    ->where('menu_id', $menu->id)
                    ->where('notes', 'like', self::MARKER . '%')
                    ->first();

                $data = [
                    'menu_id' => $menu->id,
                    'yield_portions' => 1,
                    'notes' => $notes,
                    'items' => $items,
                ];

                if ($recipe) {
                    $recipe = $recipeService->update($recipe, $data);
                } else {
                    $recipe = $recipeService->create($data, (int) $adminId);
                }

                $recipeService->activate($recipe);
            }
        }, 3);

        $this->command?->info('Naichi simulation seeder selesai.');
        $this->command?->info('Master bahan tambahan: ' . count($ingredients));
        $this->command?->info('Resep simulasi: ' . count($recipes));
        $this->command?->info('Catatan: ' . self::MARKER);
    }
}
