<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreSupplierRequest;
use App\Http\Requests\Inventory\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query()->withCount('purchases')->orderBy('name');
        if ($request->filled('search')) $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower((string) $request->string('search')) . '%']);
        if ($request->filled('merchant_status')) $query->where('merchant_status', $request->string('merchant_status'));
        if ($request->has('is_active')) $query->where('is_active', $request->boolean('is_active'));
        return response()->json($query->paginate(25));
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        return response()->json(['data' => Supplier::create($request->validated())], 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json(['data' => $supplier->loadCount('purchases')]);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $supplier->update($request->validated());
        return response()->json(['data' => $supplier->fresh()]);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->purchases()->exists()) {
            $supplier->update(['is_active' => false]);
            return response()->json(['message' => 'Pemasok memiliki riwayat pembelian, sehingga dinonaktifkan dan tidak dihapus.']);
        }
        $supplier->delete();
        return response()->json(['message' => 'Pemasok berhasil dihapus.']);
    }
}
