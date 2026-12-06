<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMovement extends Model
{
    protected $fillable = ['movement_code', 'ingredient_id', 'movement_type', 'direction', 'quantity', 'stock_before', 'stock_after', 'purchase_item_id', 'goods_receipt_item_id', 'order_item_id', 'reversed_movement_id', 'performed_by', 'reference_code', 'notes', 'occurred_at'];
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'stock_before' => 'decimal:3', 'stock_after' => 'decimal:3', 'occurred_at' => 'datetime'];
    }
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }
    public function goodsReceiptItem(): BelongsTo
    {
        return $this->belongsTo(GoodsReceiptItem::class);
    }
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
    public function reversedMovement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_movement_id');
    }
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversed_movement_id');
    }
}
