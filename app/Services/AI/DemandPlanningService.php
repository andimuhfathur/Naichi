<?php

namespace App\Services\AI;

use App\Models\{AiOperationalFactor, Ingredient, IngredientStock, Menu, OrderItem, PortionPrediction, PortionPredictionIngredient, PortionPredictionItem, PurchaseItem, Recipe};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DemandPlanningService
{
    public function __construct(private NaichiAiClient $ai) {}
    public function generate(string $targetDate, int $userId): PortionPrediction
    {
        $date = CarbonImmutable::parse($targetDate, 'Asia/Makassar')->startOfDay();
        $from = $date->subDays(14)->startOfDay();
        $to = $date->subDay()->endOfDay();
        $daily = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])->where('order_items.status', 'served')->whereNotNull('order_items.menu_id')->whereNotIn('orders.status', ['cancelled'])
            ->selectRaw('DATE(orders.created_at) as sale_date, SUM(order_items.quantity) as portions')->groupBy('sale_date')->pluck('portions', 'sale_date');
        $sum7 = 0;
        $sum14 = 0;
        for ($i = 1; $i <= 14; $i++) {
            $key = $date->subDays($i)->toDateString();
            $qty = (float)($daily[$key] ?? 0);
            $sum14 += $qty;
            if ($i <= 7) $sum7 += $qty;
        }
        $mix = $this->historicalMix($date);
        if (!$mix || array_sum($mix) <= 0) {
            throw ValidationException::withMessages(['history' => ['Belum ada histori item yang benar-benar disajikan dalam 14 hari terakhir. Prediksi tidak dibuat agar sistem tidak mengarang data permintaan.']]);
        }

        $factor = AiOperationalFactor::whereDate('operational_date', $date)->first();
        $capacity = (int)($factor?->capacity_max ?? 500);
        $input = [
            'day_of_week' => $date->dayOfWeekIso - 1,
            'is_weekend' => $date->isWeekend(),
            'is_holiday' => (bool)($factor?->is_holiday ?? false),
            'is_ramadhan' => (bool)($factor?->is_ramadhan ?? false),
            'is_paceklik' => (bool)($factor?->is_paceklik ?? false),
            'hujan_intensity' => (int)($factor?->hujan_intensity ?? 0),
            'rolling_avg_7' => round($sum7 / 7, 3),
            'rolling_avg_14' => round($sum14 / 14, 3),
            'promo_aktif' => (bool)($factor?->promo_aktif ?? false),
            'kapasitas_maks' => max(50, min(2000, $capacity)),
        ];
        $output = $this->ai->demandForecast($input);
        $total = (int)$output['prediksi_porsi_final'];
        $alloc = $this->allocate($total, $mix);
        $prediction = DB::transaction(function () use ($date, $userId, $factor, $input, $output, $total, $alloc, $mix) {
            $prediction = PortionPrediction::create([
                'prediction_code' => 'FC-' . now()->format('Ymd') . '-' . Str::upper(Str::random(7)),
                'target_date' => $date->toDateString(),
                'model_name' => 'naichi-demand-forecast',
                'model_version' => $output['version'] ?? null,
                'status' => 'completed',
                'predicted_total_portions' => $output['prediksi_porsi_mentah'] ?? $total,
                'recommended_total_portions' => $total,
                'capacity_limit' => $output['kapasitas_maks'] ?? null,
                'generated_by' => $userId,
                'generated_at' => now(),
                'input_snapshot' => $input,
                'configuration_snapshot' => ['operational_factors' => $factor?->toArray(), 'allocation' => 'historical_mix_14_days', 'employee_consumption_buffer_pct' => (float) config('naichi.inventory.employee_consumption_buffer_pct', 7.5)],
                'model_output' => $output,
                'output_summary' => ['total' => $total, 'menu_allocation' => $alloc, 'historical_mix' => $mix],
            ]);
            foreach ($alloc as $menuId => $qty) {
                $menu = Menu::find($menuId);
                if (!$menu) continue;
                $recipe = Recipe::with('items.ingredient.baseUnit')->where('menu_id', $menuId)->where('status', 'active')->orderByDesc('version')->orderByDesc('id')->first();
                $requirements = [];
                if ($recipe) {
                    foreach ($recipe->items as $ri) {
                        $need = (float)$ri->quantity_required * ((float)$qty / (float)$recipe->yield_portions) * (1 + (float)$ri->waste_percentage / 100);
                        $requirements[] = ['ingredient_id' => $ri->ingredient_id, 'ingredient_code' => $ri->ingredient->ingredient_code, 'name' => $ri->ingredient->name, 'quantity' => round($need, 3), 'unit' => $ri->ingredient->baseUnit->symbol ?? null];
                    }
                }
                PortionPredictionItem::create([
                    'portion_prediction_id' => $prediction->id,
                    'menu_id' => $menuId,
                    'recipe_id' => $recipe?->id,
                    'menu_snapshot' => ['id' => $menu->id, 'name' => $menu->name],
                    'recipe_snapshot' => $recipe ? ['id' => $recipe->id, 'version' => $recipe->version, 'yield_portions' => (float)$recipe->yield_portions, 'items' => $recipe->items->map(fn($ri) => ['ingredient_id' => $ri->ingredient_id, 'ingredient_code' => $ri->ingredient->ingredient_code, 'name' => $ri->ingredient->name, 'quantity_required' => (float)$ri->quantity_required, 'waste_percentage' => (float)$ri->waste_percentage, 'unit' => $ri->ingredient->baseUnit->symbol ?? null, 'dimension' => $ri->ingredient->baseUnit->dimension ?? null, 'conversion_factor' => (float)($ri->ingredient->baseUnit->conversion_factor ?? 1)])->values()->all()] : null,
                    'predicted_portions' => $qty,
                    'recommended_portions' => $qty,
                    'ingredient_requirements' => $requirements,
                    'condition_status' => $recipe ? 'normal' : 'warning',
                    'notes' => $recipe ? null : 'Tidak ada resep aktif saat prediksi dibuat.',
                ]);
            }
            return $prediction;
        }, 3);
        try {
            $this->buildShoppingRecommendation($prediction, $total);
        } catch (\Throwable $e) {
            $prediction->update(['output_summary' => array_merge($prediction->output_summary ?? [], ['shopping_recommendation_error' => substr($e->getMessage(), 0, 1000)])]);
        }
        return $prediction->fresh()->load('items', 'ingredients');
    }
    private function historicalMix(CarbonImmutable $date): array
    {
        // Demand mix uses only items actually served, not merely received or still being prepared.
        $rows = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$date->subDays(14)->startOfDay(), $date->subDay()->endOfDay()])
            ->where('order_items.status', 'served')
            ->whereNotIn('orders.status', ['cancelled'])
            ->whereNotNull('order_items.menu_id')
            ->select('order_items.menu_id', DB::raw('SUM(order_items.quantity) as sold'))
            ->groupBy('order_items.menu_id')
            ->pluck('sold', 'menu_id')
            ->all();

        if (!$rows || array_sum($rows) <= 0) {
            return [];
        }

        // Never redistribute demand from a sold menu that has no active recipe.
        $missingRecipeIds = [];
        foreach (array_keys($rows) as $menuId) {
            if (!Recipe::query()->where('menu_id', $menuId)->where('status', 'active')->exists()) {
                $missingRecipeIds[] = (int) $menuId;
            }
        }

        if ($missingRecipeIds) {
            $names = Menu::query()->whereIn('id', $missingRecipeIds)->pluck('name')->all();
            throw ValidationException::withMessages([
                'recipes' => ['Prediksi dihentikan. Menu yang telah disajikan belum memiliki resep aktif: ' . implode(', ', $names ?: array_map(fn ($id) => 'Menu #' . $id, $missingRecipeIds)) . '. Lengkapi resep aktif terlebih dahulu.'],
            ]);
        }

        return $rows;
    }
    private function allocate(int $total, array $mix): array
    {
        if (!$mix) return [];
        $sum = array_sum($mix);
        $out = [];
        $remainders = [];
        $used = 0;
        foreach ($mix as $id => $weight) {
            $exact = $total * ((float)$weight / $sum);
            $base = (int)floor($exact);
            $out[$id] = $base;
            $used += $base;
            $remainders[$id] = $exact - $base;
        }
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, $total - $used) as $id) $out[$id]++;
        return $out;
    }
    private function buildShoppingRecommendation(PortionPrediction $prediction, int $total): void
    {
        $items = $prediction->items()->get();
        $productionMix = $items->mapWithKeys(fn($item) => [$item->menu_id => (float)($item->recommended_portions ?? $item->predicted_portions)])->all();
        $ingredients = Ingredient::with(['baseUnit', 'stock'])->where('is_active', true)->get();
        $consumption = [];
        foreach ($items as $pi) {
            $snapshot = $pi->recipe_snapshot;
            if (!$snapshot || empty($snapshot['items'])) continue;
            $yield = max(0.001, (float)$snapshot['yield_portions']);
            foreach ($snapshot['items'] as $ri) {
                $per = (float)$ri['quantity_required'] / $yield * (1 + (float)$ri['waste_percentage'] / 100);
                $id = (int)$ri['ingredient_id'];
                $consumption[$id] = ($consumption[$id] ?? 0) + ($per * (float)($productionMix[$pi->menu_id] ?? 0));
            }
        }
        $weightTotal = array_sum($productionMix) ?: 1;
        $avgPerPortion = [];
        foreach ($consumption as $id => $sum) $avgPerPortion[$id] = $sum / $weightTotal;
        $incoming = [];
        foreach (PurchaseItem::query()->with('purchase')->whereHas('purchase', fn($q) => $q->whereIn('status', ['submitted', 'partially_received']))->get() as $pi) {
            $remaining = max(0, ((float)$pi->quantity - (float)$pi->received_quantity) * (float)$pi->base_quantity_per_unit);
            $incoming[$pi->ingredient_id] = ($incoming[$pi->ingredient_id] ?? 0) + $remaining;
        }
        $aiIngredients = [];
        $snap = [];
        $employeeBufferPct = max(0, min(20, (float) config('naichi.inventory.employee_consumption_buffer_pct', 7.5)));
        foreach ($ingredients as $ing) {
            $dimension = $ing->baseUnit->dimension ?? '';
            $unit = match ($dimension) {
                'mass', 'weight' => 'kg',
                'volume' => 'liter',
                'count' => 'pcs',
                default => null
            };
            if (!$unit) continue;
            $factor = (float)$ing->baseUnit->conversion_factor;
            if ($factor <= 0) continue;
            $current = (float)($ing->stock->quantity_on_hand ?? 0);
            $in = (float)($incoming[$ing->id] ?? 0);
            $net = $current + $in;
            $deficit = max(0, -$net);
            $available = max(0, $net);
            $aiIngredients[] = ['kode_bahan' => $ing->ingredient_code, 'nama_tampil' => $ing->name, 'satuan' => $unit, 'pemakaian_rata2_per_porsi' => max(0, (float)($avgPerPortion[$ing->id] ?? 0) * $factor), 'stok_saat_ini' => round($available * $factor, 3), 'reorder_point' => round((float)$ing->minimum_stock * $factor, 3), 'waste_buffer_pct' => $employeeBufferPct, 'stop_buy_aktif' => false];
            $snap[$ing->id] = ['ingredient' => $ing, 'unit' => $unit, 'factor' => $factor, 'current' => $current, 'incoming' => $in, 'deficit' => $deficit, 'average' => $avgPerPortion[$ing->id] ?? 0];
        }
        if (!$aiIngredients) return;
        PortionPredictionIngredient::where('portion_prediction_id', $prediction->id)->update(['status' => 'STALE']);
        $plannedTotal = (int)array_sum($productionMix);
        $payload = ['prediksi_porsi_besok' => max(1, $plannedTotal), 'daftar_bahan' => $aiIngredients];
        $result = $this->ai->shoppingRecommendation($payload);
        foreach (($result['rekomendasi'] ?? []) as $row) {
            $ing = Ingredient::where('ingredient_code', $row['kode_bahan'])->first();
            if (!$ing || !isset($snap[$ing->id])) continue;
            $s = $snap[$ing->id];
            $plannedTotal = (int)array_sum($productionMix);
            $predicted = round((float)$s['average'] * $plannedTotal, 3);
            $buffer = round($predicted * $employeeBufferPct / 100, 3);
            PortionPredictionIngredient::updateOrCreate(['portion_prediction_id' => $prediction->id, 'ingredient_id' => $ing->id], [
                'ingredient_snapshot' => ['id' => $ing->id, 'code' => $ing->ingredient_code, 'name' => $ing->name],
                'predicted_usage_quantity' => $predicted,
                'average_daily_usage_14' => round((float)$s['average'] * (array_sum($prediction->output_summary['historical_mix'] ?? []) / 14), 3),
                'current_stock_quantity' => $s['current'],
                'incoming_purchase_quantity' => $s['incoming'],
                'waste_buffer_pct' => $employeeBufferPct,
                'waste_buffer_quantity' => $buffer,
                'recommended_purchase_quantity' => ($row['status_stok'] === 'STOP_BUY_AKTIF' ? 0 : round(((float)$row['qty_rekomendasi_beli'] / $s['factor']) + $s['deficit'], 3)),
                'unit_name' => $s['ingredient']->baseUnit->symbol,
                'status' => $row['status_stok'],
                'input_snapshot' => $payload,
                'model_output' => $row,
                'template_pesan_wa' => $result['template_pesan_wa'] ?? null,
            ]);
        }
        $prediction->update(['output_summary' => array_merge($prediction->output_summary ?? [], ['shopping_recommendation' => $result])]);
    }
    public function updateProduction(PortionPredictionItem $item, int $portions, int $userId, bool $approve = false): PortionPredictionItem
    {
        if ($portions < 0) throw ValidationException::withMessages(['recommended_portions' => ['Jumlah produksi tidak boleh negatif.']]);

        [$prediction, $planned] = DB::transaction(function () use ($item, $portions, $userId, $approve) {
            $lockedItem = PortionPredictionItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $prediction = PortionPrediction::query()->whereKey($lockedItem->portion_prediction_id)->lockForUpdate()->firstOrFail();
            $snapshot = $lockedItem->recipe_snapshot ?? null;
            $requirements = [];
            if ($snapshot && !empty($snapshot['items'])) {
                foreach ($snapshot['items'] as $ri) {
                    $need = (float) $ri['quantity_required'] * ((float) $portions / max(0.001, (float) $snapshot['yield_portions'])) * (1 + (float) $ri['waste_percentage'] / 100);
                    $requirements[] = ['ingredient_id' => $ri['ingredient_id'], 'ingredient_code' => $ri['ingredient_code'], 'name' => $ri['name'], 'quantity' => round($need, 3), 'unit' => $ri['unit'] ?? null];
                }
            }
            $data = ['recommended_portions' => $portions, 'ingredient_requirements' => $requirements];
            if ($approve) $data += ['approved_by' => $userId, 'approved_at' => now()];
            else $data += ['approved_by' => null, 'approved_at' => null];
            $lockedItem->update($data);

            $planned = (int) PortionPredictionItem::query()
                ->where('portion_prediction_id', $prediction->id)
                ->get()
                ->sum(fn ($row) => (float) ($row->recommended_portions ?? $row->predicted_portions));
            $prediction->update(['recommended_total_portions' => $planned]);
            return [$prediction->fresh()->load('items'), $planned];
        }, 3);

        try {
            $this->buildShoppingRecommendation($prediction, $planned);
        } catch (\Throwable $e) {
            $prediction->update(['output_summary' => array_merge($prediction->output_summary ?? [], ['shopping_recommendation_error' => substr($e->getMessage(), 0, 1000)])]);
        }
        return $item->fresh();
    }

    public function recordActual(PortionPredictionItem $item, int $actual, int $userId, ?string $notes): PortionPredictionItem
    {
        if ($actual < 0) throw ValidationException::withMessages(['actual_portions' => ['Jumlah aktual tidak boleh negatif.']]);
        return DB::transaction(function () use ($item, $actual, $userId, $notes) {
            $locked = PortionPredictionItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if (!$locked->approved_at) throw ValidationException::withMessages(['production' => ['Jumlah produksi harus disetujui sebelum jumlah aktual dicatat.']]);
            $locked->update(['actual_portions' => $actual, 'actual_recorded_by' => $userId, 'actual_recorded_at' => now(), 'notes' => $notes]);
            return $locked->fresh();
        }, 3);
    }

}
