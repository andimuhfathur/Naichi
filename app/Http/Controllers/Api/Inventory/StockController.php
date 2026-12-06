<?php
namespace App\Http\Controllers\Api\Inventory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Http\Resources\Inventory\StockMovementResource;
use App\Models\{Ingredient,IngredientStock,StockMovement};
use App\Services\StockMovementService;
use Illuminate\Http\Request;
class StockController extends Controller {
 public function __construct(private StockMovementService $service) {}
 public function index(Request $request) { $q=Ingredient::with('baseUnit','stock'); if($request->filled('search'))$q->where('name','like','%'.$request->string('search').'%'); return response()->json(['data'=>$q->orderBy('name')->paginate(30)]); }
 public function movements(Request $request) { $q=StockMovement::with('ingredient')->latest('occurred_at'); if($request->filled('ingredient_id'))$q->where('ingredient_id',$request->integer('ingredient_id')); return StockMovementResource::collection($q->paginate(30)); }
 public function adjust(StoreStockAdjustmentRequest $request) { $d=$request->validated(); $movement=$this->service->adjust($d['ingredient_id'],(float)$d['quantity'],$d['direction'],$request->user()->id,$d['reason']); return response()->json(['message'=>'Penyesuaian stok berhasil dicatat.','data'=>new StockMovementResource($movement->load('ingredient'))],201); }
}
