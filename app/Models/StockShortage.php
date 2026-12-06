<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StockShortage extends Model {
 protected $fillable=['ingredient_id','order_item_id','stock_movement_id','shortage_quantity','remaining_quantity','status','notes'];
 protected function casts(): array { return ['shortage_quantity'=>'decimal:3','remaining_quantity'=>'decimal:3']; }
 public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
 public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
 public function movement(): BelongsTo { return $this->belongsTo(StockMovement::class,'stock_movement_id'); }
}
