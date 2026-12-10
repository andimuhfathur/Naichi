<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\IngredientUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InitialIngredientSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            ['udang', 'Udang Segar', 'Protein', 'KG'],
            ['cumi', 'Cumi Segar', 'Protein', 'KG'],
            ['alpukat', 'Alpukat', 'Buah', 'KG'],
            ['jeruk_manis', 'Jeruk Manis', 'Buah', 'KG'],
            ['jeruk_nipis', 'Jeruk Nipis', 'Buah', 'KG'],
            ['bawang_bombay', 'Bawang Bombay', 'Bumbu', 'KG'],
            ['bawang_merah', 'Bawang Merah', 'Bumbu', 'KG'],
            ['bawang_putih', 'Bawang Putih', 'Bumbu', 'KG'],
            ['cabai_rawit', 'Cabai Rawit', 'Bumbu', 'KG'],
            ['cabai_merah', 'Cabai Merah Besar', 'Bumbu', 'KG'],
            ['tomat', 'Tomat', 'Sayuran', 'KG'],
            ['kentang', 'Kentang', 'Sayuran', 'KG'],
            ['wortel', 'Wortel', 'Sayuran', 'KG'],
            ['pisang', 'Pisang', 'Buah', 'PCS'],
            ['buah_naga', 'Buah Naga', 'Buah', 'KG'],
            ['sawi_hijau', 'Sawi Hijau', 'Sayuran', 'PCS'],
            ['ayam_potong', 'Ayam Potong', 'Protein', 'PCS'],
            ['telur_ayam', 'Telur Ayam', 'Protein', 'PCS'],
            ['es_batu_kristal', 'Es Batu Kristal', 'Operasional', 'PCS'],
            ['air_galon', 'Air Galon', 'Operasional', 'PCS'],
            ['air_mineral_600ml', 'Air Mineral 600ml', 'Produk Kemasan', 'PCS'],
            ['gas_lpg_12kg', 'Gas LPG 12kg', 'Operasional', 'PCS'],
            ['beras', 'Beras Medium/Premium', 'Bahan Pokok', 'KG'],
            ['minyak_goreng', 'Minyak Goreng', 'Bahan Pokok', 'L'],
            ['gula_pasir', 'Gula Pasir', 'Bahan Pokok', 'KG'],
            ['susu_uht', 'Susu UHT Full Cream', 'Bahan Minuman', 'L'],
            ['susu_kental_manis', 'Susu Kental Manis', 'Bahan Minuman', 'PCS'],
            ['tepung_terigu', 'Tepung Terigu', 'Bahan Pokok', 'KG'],
            ['garam_dapur', 'Garam Dapur', 'Bumbu', 'KG'],
            ['bubuk_minuman', 'Bubuk Minuman Rasa', 'Bahan Minuman', 'KG'],
            ['kopi_biji', 'Biji Kopi House Blend', 'Bahan Minuman', 'KG'],
            ['sirup_brown_sugar', 'Sirup Gula Aren', 'Bahan Minuman', 'L'],
            ['ING-COFFEE', 'Bubuk Kopi', 'Bahan Minuman', 'KG'],
        ];

        DB::transaction(function () use ($ingredients) {
            foreach ($ingredients as [$code, $name, $category, $unitCode]) {
                $unit = IngredientUnit::where('unit_code', $unitCode)
                    ->where('is_active', true)
                    ->firstOrFail();

                Ingredient::updateOrCreate(
                    ['ingredient_code' => $code],
                    [
                        'name' => $name,
                        'category' => $category,
                        'base_unit_id' => $unit->id,
                        'minimum_stock' => 0,
                        'description' => 'Data sampel awal AI. Belum diverifikasi sebagai bahan operasional Naichi Cafe.',
                        'is_active' => false,
                    ]
                );
            }
        });
    }
}

