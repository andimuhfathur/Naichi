<?php
namespace App\Http\Controllers\Api\Inventory;
use App\Http\Controllers\Controller;
use App\Models\StockShortage;
use Illuminate\Http\Request;
class StockShortageController extends Controller {
 public function index(Request $request) { $q=StockShortage::with('ingredient.baseUnit','orderItem')->whereIn('status',['open','partially_fulfilled'])->latest(); if($request->filled('ingredient_id'))$q->where('ingredient_id',$request->integer('ingredient_id')); return response()->json(['data'=>$q->paginate(30)]); }
}
