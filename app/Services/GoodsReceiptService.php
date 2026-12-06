<?php

namespace App\Services;

use App\Models\{Purchase, PurchaseItem, GoodsReceipt, IngredientStock, StockMovement};
use App\Services\AI\{GeoFenceService, ProcurementAuditService};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

class GoodsReceiptService
{
    public function __construct(private GeoFenceService $geo, private ProcurementAuditService $audit) {}
    public function receive(Purchase $purchase, array $items, int $userId, ?string $notes = null, ?array $gps = null, ?string $idempotencyKey = null): GoodsReceipt
    {
        if (!$gps) throw ValidationException::withMessages(['gps' => ['Data GPS saat penerimaan barang wajib dikirim.']]);
        $wasReplay = false;
        $receipt = DB::transaction(function () use ($purchase, $items, $userId, $notes, $gps, $idempotencyKey, &$wasReplay) {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($idempotencyKey) {
                $existingReceipt = GoodsReceipt::query()->where('purchase_id', $purchase->id)->where('idempotency_key', $idempotencyKey)->first();
                if ($existingReceipt) {
                    $wasReplay = true;
                    return $existingReceipt->load('items.purchaseItem.ingredient', 'receiver', 'purchase');
                }
            }
            if (in_array($purchase->status, ['received', 'cancelled'], true)) throw ValidationException::withMessages(['purchase' => ['Pembelian sudah selesai atau dibatalkan.']]);
            $receipt = GoodsReceipt::create(['receipt_code' => 'GR-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)), 'purchase_id' => $purchase->id, 'received_by' => $userId, 'received_at' => CarbonImmutable::now()->utc(), 'notes' => $notes, 'idempotency_key' => $idempotencyKey]);
            foreach ($items as $row) {
                $item = PurchaseItem::whereKey($row['purchase_item_id'])->where('purchase_id', $purchase->id)->lockForUpdate()->firstOrFail();
                $qty = round((float)$row['received_quantity'], 3);
                $base = round($qty * (float)$item->base_quantity_per_unit, 3);
                $remaining = round((float)$item->quantity - (float)$item->received_quantity, 3);
                if ($qty <= 0 || $qty > $remaining + 0.0001) throw ValidationException::withMessages(['items' => ["Jumlah penerimaan {$item->ingredient->name} melebihi sisa pesanan ({$remaining})."]]);
                \App\Models\Ingredient::whereKey($item->ingredient_id)->lockForUpdate()->firstOrFail();
                $receiptItem = $receipt->items()->create(['purchase_item_id' => $item->id, 'received_quantity' => $qty, 'received_base_quantity' => $base, 'notes' => $row['notes'] ?? null]);
                $item->update(['received_quantity' => round((float)$item->received_quantity + $qty, 3), 'received_base_quantity' => round((float)$item->received_base_quantity + $base, 3)]);
                $stock = IngredientStock::firstOrCreate(['ingredient_id' => $item->ingredient_id], ['quantity_on_hand' => 0]);
                $stock = IngredientStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
                $before = (float)$stock->quantity_on_hand;
                $after = round($before + $base, 3);
                $stock->update(['quantity_on_hand' => $after, 'last_updated_at' => now(), 'updated_by' => $userId]);
                $available = $base;
                $shortages = \App\Models\StockShortage::where('ingredient_id', $item->ingredient_id)->whereIn('status', ['open', 'partially_fulfilled'])->orderBy('id')->lockForUpdate()->get();
                foreach ($shortages as $shortage) {
                    if ($available <= 0) break;
                    $covered = min($available, (float)$shortage->remaining_quantity);
                    $remainingShort = round((float)$shortage->remaining_quantity - $covered, 3);
                    $shortage->update(['remaining_quantity' => $remainingShort, 'status' => $remainingShort <= 0 ? 'fulfilled' : 'partially_fulfilled']);
                    $available = round($available - $covered, 3);
                }
                StockMovement::create(['movement_code' => 'SM-' . Str::upper(Str::random(12)), 'ingredient_id' => $item->ingredient_id, 'movement_type' => 'purchase_receipt', 'direction' => 'in', 'quantity' => $base, 'stock_before' => $before, 'stock_after' => $after, 'purchase_item_id' => $item->id, 'goods_receipt_item_id' => $receiptItem->id, 'performed_by' => $userId, 'reference_code' => $receipt->receipt_code, 'notes' => $row['notes'] ?? 'Penerimaan barang', 'occurred_at' => CarbonImmutable::now()->utc()]);
            }
            $all = $purchase->items()->get()->every(fn($i) => (float)$i->received_quantity >= (float)$i->quantity - 0.0001);
            $any = $purchase->items()->where('received_quantity', '>', 0)->exists();
            $purchase->update(['status' => $all ? 'received' : ($any ? 'partially_received' : 'submitted'), 'received_by' => $userId, 'received_at' => $all ? now() : null]);
            // Receiving GPS is recorded, but is not compared with the market geofence.
            $this->geo->recordReceiving($purchase, $userId, $gps);
            return $receipt->fresh()->load('items.purchaseItem.ingredient', 'receiver', 'purchase');
        }, 3);
        if ($wasReplay) return $receipt;
        $purchase->refresh()->load('location');
        $this->audit->auditReceiving($purchase->fresh());
        return $receipt;
    }
}
