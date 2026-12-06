<?php
namespace App\Http\Resources\Inventory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class StockMovementResource extends JsonResource { public function toArray(Request $request): array { return ['id'=>$this->id,'movement_code'=>$this->movement_code,'ingredient_id'=>$this->ingredient_id,'ingredient'=>$this->ingredient?->name,'movement_type'=>$this->movement_type,'direction'=>$this->direction,'quantity'=>$this->quantity,'stock_before'=>$this->stock_before,'stock_after'=>$this->stock_after,'reference_code'=>$this->reference_code,'notes'=>$this->notes,'occurred_at'=>$this->occurred_at]; } }
