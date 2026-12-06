<?php
namespace App\Http\Controllers\Api\Inventory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StorePurchaseRequest;
use App\Http\Resources\Inventory\PurchaseResource;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
class PurchaseController extends Controller {
 public function __construct(private PurchaseService $service) {}
 public function index(Request $request) { $q=Purchase::with('supplier','location','items.ingredient')->latest(); if($request->filled('status'))$q->where('status',$request->string('status')); return PurchaseResource::collection($q->paginate(20)); }
 public function show(Purchase $purchase) { return new PurchaseResource($purchase->load('supplier','location','items.ingredient','items')); }
 public function store(StorePurchaseRequest $request) { return response()->json(['message'=>'Purchase berhasil dibuat.','data'=>new PurchaseResource($this->service->create($request->validated(),$request->user()->id))],201); }
}
