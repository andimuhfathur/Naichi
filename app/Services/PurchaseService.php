<?php

namespace App\Services;

use App\Models\{Purchase, Ingredient, Supplier, PurchaseLocation};
use App\Services\AI\{GeoFenceService, ProcurementAuditService};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private GeoFenceService $geo, private ProcurementAuditService $audit) {}
    public function create(array $data, int $userId): Purchase
    {
        $gps = $data['gps'] ?? null;
        unset($data['gps']);
        if (!empty($data['purchase_location_id']) && !$gps) throw ValidationException::withMessages(['gps' => ['Data GPS saat tiba di lokasi pembelian wajib dikirim.']]);
        $purchase = DB::transaction(function () use ($data, $userId, $gps) {
            $total = 0;
            foreach ($data['items'] as $row) {
                $ingredient = Ingredient::with('baseUnit')->findOrFail($row['ingredient_id']);
                if (!$ingredient->is_active) throw ValidationException::withMessages(['items' => ['Ingredient tidak aktif.']]);
                $total += (float)$row['quantity'] * (float)$row['unit_price'];
            }
            $purchaseLocationId = $data['purchase_location_id'] ?? null;
            if ($purchaseLocationId) {
                $location = PurchaseLocation::query()->whereKey($purchaseLocationId)->lockForUpdate()->firstOrFail();
                if (!$location->is_active) throw ValidationException::withMessages(['purchase_location_id' => ['Lokasi pembelian tidak aktif.']]);
            }
            $supplier = !empty($data['supplier_id'])
                ? Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id'])
                : (!empty($data['merchant_code']) ? Supplier::query()->where('supplier_code', $data['merchant_code'])->lockForUpdate()->first() : null);
            if ($supplier && !$supplier->is_active) throw ValidationException::withMessages(['supplier_id' => ['Pemasok tidak aktif.']]);
            $supplierId = $supplier?->id ?? ($data['supplier_id'] ?? null);
            $merchantStatus = $supplier?->merchant_status ?? ($data['merchant_status'] ?? 'normal');
            $purchase = Purchase::create(['purchase_code' => 'PO-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)), 'supplier_id' => $supplierId, 'purchase_location_id' => $purchaseLocationId, 'purchased_by' => $userId, 'merchant_code' => $supplier?->supplier_code ?? ($data['merchant_code'] ?? null), 'merchant_status' => $merchantStatus, 'purchase_channel' => $data['purchase_channel'], 'purchased_at' => $data['purchased_at'] ?? now(), 'status' => 'submitted', 'total_amount' => round($total, 2), 'notes' => $data['notes'] ?? null]);
            foreach ($data['items'] as $row) $purchase->items()->create($row + ['received_quantity' => 0, 'received_base_quantity' => 0, 'subtotal' => round((float)$row['quantity'] * (float)$row['unit_price'], 2)]);
            if ($purchase->purchase_location_id && $gps) {
                $this->geo->record($purchase->load('location'), $userId, $gps, 'location_update');
            }
            return $purchase->fresh()->load('items.ingredient.baseUnit', 'supplier', 'location');
        }, 3);
        // GPS tersimpan atomik bersama pembelian; kegagalan AI tidak membatalkan pembelian.
        $this->audit->auditPurchase($purchase);
        return $purchase->fresh()->load('items.ingredient', 'supplier', 'location');
    }
}
