<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreGoodsReceiptRequest;
use App\Models\Purchase;
use App\Services\GoodsReceiptService;

class GoodsReceiptController extends Controller
{
    public function __construct(private GoodsReceiptService $service) {}
    public function store(StoreGoodsReceiptRequest $request, Purchase $purchase)
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        if ($idempotencyKey !== null && (strlen($idempotencyKey) < 8 || strlen($idempotencyKey) > 128)) {
            return response()->json(['message' => 'Header Idempotency-Key harus 8 sampai 128 karakter.'], 422);
        }
        $receipt = $this->service->receive($purchase, $request->validated()['items'], $request->user()->id, $request->validated()['notes'] ?? null, $request->validated()['gps'], $idempotencyKey);
        return response()->json(['message' => 'Penerimaan barang berhasil dicatat.', 'data' => $receipt], 201);
    }
    public function index(Purchase $purchase)
    {
        return response()->json(['data' => $purchase->goodsReceipts()->with('items.purchaseItem.ingredient', 'receiver')->latest()->paginate(20)]);
    }
}
