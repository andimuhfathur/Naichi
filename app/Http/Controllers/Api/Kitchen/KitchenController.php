<?php

namespace App\Http\Controllers\Api\Kitchen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kitchen\UpdateOrderItemStatusRequest;
use App\Services\KitchenService;
use Illuminate\Http\JsonResponse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\KitchenStatusLog;
use App\Http\Resources\Kitchen\KitchenOrderResource;
use App\Http\Resources\Kitchen\KitchenStatusLogResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KitchenController extends Controller
{
    public function __construct(
        protected KitchenService $kitchenService
    ) {}

    public function updateItemStatus(
        UpdateOrderItemStatusRequest $request,
        int $item
    ): JsonResponse {

        $validated = $request->validated();

        $orderItem = $this->kitchenService->updateItemStatus(
            itemId: $item,
            newStatus: $validated['status'],
            userId: (int) $request->user()->id,
            notes: $validated['notes'] ?? null,
            cancellationReason: $validated['cancellation_reason'] ?? null,
        );

        return response()->json([
            'message' => 'Status item berhasil diperbarui.',
            'data' => [
                'item' => new \App\Http\Resources\Kitchen\KitchenOrderItemResource(
                    $orderItem
                ),
                'order_status' => $orderItem->order->status,
            ],
        ]);
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'array'],
            'status.*' => [
                'string',
                Rule::in(['received', 'preparing', 'ready']),
            ],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $statuses = $validated['status'] ?? [
            'received',
            'preparing',
            'ready',
        ];

        $perPage = $validated['per_page'] ?? 15;

        $orders = Order::query()
            ->whereIn('status', $statuses)
            ->with([
                'items' => fn($query) => $query
                    ->with([
                        'options',
                        'menu.category',
                    ])
                    ->orderBy('created_at')
                    ->orderBy('id'),

                'tableSession.tableSessionTables.cafeTable',
            ])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->paginate($perPage);

        return KitchenOrderResource::collection($orders);
    }

    public function show(int $order)
    {
        $order = Order::query()
            ->whereKey($order)
            ->whereIn('status', [
                'received',
                'preparing',
                'ready',
            ])
            ->with([
                'items' => fn($query) => $query
                    ->with([
                        'options',
                        'menu.category',
                        'kitchenStatusLogs.changedBy',
                    ])
                    ->orderBy('created_at')
                    ->orderBy('id'),

                'tableSession.tableSessionTables.cafeTable',
            ])
            ->firstOrFail();

        return new KitchenOrderResource($order);
    }

    public function itemLogs(int $item)
    {
        $orderItem = OrderItem::query()
            ->whereKey($item)
            ->firstOrFail();

        $logs = KitchenStatusLog::query()
            ->where('order_item_id', $orderItem->id)
            ->with('changedBy')
            ->orderBy('changed_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return KitchenStatusLogResource::collection($logs);
    }
}
