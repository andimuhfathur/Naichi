<?php
namespace App\Http\Resources\Inventory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class RecipeResource extends JsonResource { public function toArray(Request $request): array { return ['id'=>$this->id,'menu'=>['id'=>$this->menu?->id,'name'=>$this->menu?->name],'version'=>$this->version,'yield_portions'=>$this->yield_portions,'status'=>$this->status,'notes'=>$this->notes,'items'=>$this->whenLoaded('items',fn()=>$this->items->map(fn($i)=>['id'=>$i->id,'ingredient_id'=>$i->ingredient_id,'ingredient'=>$i->ingredient?->name,'base_unit'=>$i->ingredient?->baseUnit?->symbol,'quantity_required'=>$i->quantity_required,'waste_percentage'=>$i->waste_percentage,'quantity_with_waste'=>$i->quantity_with_waste,'notes'=>$i->notes])),'created_at'=>$this->created_at]; } }
