<?php
namespace App\Services;

use App\Models\{Ingredient,IngredientStock,OrderItem,Recipe,StockMovement};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Carbon\CarbonImmutable;

class StockMovementService
{
    public function consumeForOrderItem(OrderItem $item, int $userId): array
    {
        return DB::transaction(function () use ($item,$userId) {
            $item = OrderItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $existing = StockMovement::where('order_item_id',$item->id)->exists();
            if ($existing) return StockMovement::where('order_item_id',$item->id)->get();
            if (!$item->menu_id) throw ValidationException::withMessages(['recipe'=>['Menu item tidak memiliki menu sumber.']]);
            $recipe = Recipe::query()->where('menu_id',$item->menu_id)->where('status','active')->lockForUpdate()->first();
            if (!$recipe) throw ValidationException::withMessages(['recipe'=>['Resep aktif untuk menu ini belum tersedia.']]);
            $recipe->load('items.ingredient');

            $created=[];
            foreach ($recipe->items->sortBy('ingredient_id') as $recipeItem) {
                $ingredient = Ingredient::query()->whereKey($recipeItem->ingredient_id)->lockForUpdate()->firstOrFail();
                if (!$ingredient->is_active) throw ValidationException::withMessages(['ingredient'=>["Bahan {$ingredient->name} tidak aktif."]]);
                $needed = (float)$recipeItem->quantity_required * ((float)$item->quantity / (float)$recipe->yield_portions);
                $needed *= 1 + ((float)$recipeItem->waste_percentage / 100);
                $needed = round($needed,3);
                if ($needed <= 0) continue;
                $stock = IngredientStock::query()->firstOrCreate(['ingredient_id'=>$ingredient->id],['quantity_on_hand'=>0]);
                $stock = IngredientStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();
                $before=(float)$stock->quantity_on_hand; $after=round($before-$needed,3);
                if (!config('naichi.inventory.allow_negative', true) && $after < 0) throw ValidationException::withMessages(['stock' => ["Stok {$ingredient->name} tidak mencukupi."]]);
                $stock->update(['quantity_on_hand'=>$after,'last_updated_at'=>now(),'updated_by'=>$userId]);
                $movement=StockMovement::create([
                    'movement_code'=>'SM-'.Str::upper(Str::random(12)), 'ingredient_id'=>$ingredient->id,
                    'movement_type'=>'consumption','direction'=>'out','quantity'=>$needed,
                    'stock_before'=>$before,'stock_after'=>$after,'order_item_id'=>$item->id,
                    'performed_by'=>$userId,'reference_code'=>'ORDER-ITEM-'.$item->id,
                    'notes'=>'Konsumsi BOM saat Kitchen memulai produksi. Resep '.$recipe->id.' versi '.$recipe->version,
                    'occurred_at'=>CarbonImmutable::now()->utc(),
                ]);
                $newDeficit=max(0,-$after)-max(0,-$before);
                if($newDeficit>0) \App\Models\StockShortage::create(['ingredient_id'=>$ingredient->id,'order_item_id'=>$item->id,'stock_movement_id'=>$movement->id,'shortage_quantity'=>round($newDeficit,3),'remaining_quantity'=>round($newDeficit,3),'status'=>'open','notes'=>'Kekurangan stok akibat konsumsi BOM; perlu evaluasi pengadaan.']);
                $created[]=$movement;
            }
            return $created;
        },3);
    }

    public function reverseForCancelledOrderItem(OrderItem $item, int $userId, string $reason): array
    {
        return DB::transaction(function () use ($item,$userId,$reason) {
            $movements=StockMovement::query()->where('order_item_id',$item->id)->where('movement_type','consumption')->orderBy('id')->lockForUpdate()->get();
            $created=[];
            foreach ($movements as $movement) {
                if ($movement->reversal()->exists()) continue;
                $stock=IngredientStock::query()->where('ingredient_id',$movement->ingredient_id)->lockForUpdate()->firstOrFail();
                $before=(float)$stock->quantity_on_hand; $after=round($before+(float)$movement->quantity,3);
                $stock->update(['quantity_on_hand'=>$after,'last_updated_at'=>now(),'updated_by'=>$userId]);
                $created[]=StockMovement::create([
                    'movement_code'=>'SM-'.Str::upper(Str::random(12)), 'ingredient_id'=>$movement->ingredient_id,
                    'movement_type'=>'reversal','direction'=>'in','quantity'=>$movement->quantity,
                    'stock_before'=>$before,'stock_after'=>$after,'reversed_movement_id'=>$movement->id,
                    'performed_by'=>$userId,'reference_code'=>'REVERSAL-ORDER-ITEM-'.$item->id,
                    'notes'=>$reason,'occurred_at'=>CarbonImmutable::now()->utc(),
                ]);
            }
            \App\Models\StockShortage::where('order_item_id',$item->id)->whereIn('status',['open','partially_fulfilled'])->update(['status'=>'fulfilled','remaining_quantity'=>0]);
            return $created;
        },3);
    }

    public function adjust(int $ingredientId, float $quantity, string $direction, int $userId, string $reason): StockMovement
    {
        return DB::transaction(function () use ($ingredientId,$quantity,$direction,$userId,$reason) {
            if ($quantity<=0 || !in_array($direction,['in','out'],true)) throw ValidationException::withMessages(['quantity'=>['Jumlah harus positif dan arah harus in/out.']]);
            $ingredient=Ingredient::query()->whereKey($ingredientId)->lockForUpdate()->firstOrFail();
            $stock=IngredientStock::query()->firstOrCreate(['ingredient_id'=>$ingredient->id],['quantity_on_hand'=>0]);
            $stock=IngredientStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $before=(float)$stock->quantity_on_hand; $after=round($before+($direction==='in'?$quantity:-$quantity),3);
            if (!config('naichi.inventory.allow_negative', true) && $after < 0) throw ValidationException::withMessages(['stock' => ['Penyesuaian akan membuat stok negatif.']]);
            $stock->update(['quantity_on_hand'=>$after,'last_updated_at'=>now(),'updated_by'=>$userId]);
            $movement=StockMovement::create(['movement_code'=>'SM-'.Str::upper(Str::random(12)),'ingredient_id'=>$ingredient->id,'movement_type'=>'adjustment','direction'=>$direction,'quantity'=>round($quantity,3),'stock_before'=>$before,'stock_after'=>$after,'performed_by'=>$userId,'reference_code'=>'ADJUSTMENT','notes'=>$reason,'occurred_at'=>CarbonImmutable::now()->utc()]);
            if ($direction === 'in') {
                $available = round($quantity, 3);
                $shortages = \App\Models\StockShortage::query()->where('ingredient_id', $ingredient->id)->whereIn('status', ['open', 'partially_fulfilled'])->orderBy('id')->lockForUpdate()->get();
                foreach ($shortages as $shortage) {
                    if ($available <= 0) break;
                    $covered = min($available, (float) $shortage->remaining_quantity);
                    $remaining = round((float) $shortage->remaining_quantity - $covered, 3);
                    $shortage->update(['remaining_quantity' => $remaining, 'status' => $remaining <= 0 ? 'fulfilled' : 'partially_fulfilled']);
                    $available = round($available - $covered, 3);
                }
            }
            $deficit=max(0,-$after)-max(0,-$before);
            if($deficit>0) \App\Models\StockShortage::create(['ingredient_id'=>$ingredient->id,'stock_movement_id'=>$movement->id,'shortage_quantity'=>round($deficit,3),'remaining_quantity'=>round($deficit,3),'status'=>'open','notes'=>'Defisit dari stock adjustment: '.$reason]);
            return $movement;
        },3);
    }
}
