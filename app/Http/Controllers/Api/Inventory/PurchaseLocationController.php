<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StorePurchaseLocationRequest;
use App\Http\Requests\Inventory\UpdatePurchaseLocationRequest;
use App\Models\PurchaseLocation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PurchaseLocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PurchaseLocation::query()->withCount('purchases')->orderBy('name');
        if ($request->filled('search')) $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower((string) $request->string('search')) . '%']);
        if ($request->has('is_active')) $query->where('is_active', $request->boolean('is_active'));
        return response()->json($query->paginate(25));
    }

    public function store(StorePurchaseLocationRequest $request): JsonResponse
    {
        return response()->json(['data' => PurchaseLocation::create($request->validated())], 201);
    }

    public function show(PurchaseLocation $purchaseLocation): JsonResponse
    {
        return response()->json(['data' => $purchaseLocation->loadCount('purchases')]);
    }

    public function update(UpdatePurchaseLocationRequest $request, PurchaseLocation $purchaseLocation): JsonResponse
    {
        $purchaseLocation->update($request->validated());
        return response()->json(['data' => $purchaseLocation->fresh()]);
    }

    public function destroy(PurchaseLocation $purchaseLocation): JsonResponse
    {
        if ($purchaseLocation->purchases()->exists()) {
            $purchaseLocation->update(['is_active' => false]);
            return response()->json(['message' => 'Lokasi memiliki riwayat pembelian, sehingga dinonaktifkan dan tidak dihapus.']);
        }
        $purchaseLocation->delete();
        return response()->json(['message' => 'Lokasi pembelian berhasil dihapus.']);
    }
}
