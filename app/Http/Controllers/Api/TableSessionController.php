<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TableSessionResource;
use App\Models\TableSession;
use App\Services\BookingLifecycleService;
use Illuminate\Http\JsonResponse;
use App\Services\SessionSummaryService;

class TableSessionController extends Controller
{
    public function complete(
        int $session,
        BookingLifecycleService $lifecycleService
    ): JsonResponse {
        $completedSession = $lifecycleService->completeSession($session);

        return (new TableSessionResource($completedSession))
            ->response()
            ->setStatusCode(200);
    }



    public function show(
        string $sessionCode,
        SessionSummaryService $summaryService
    ): TableSessionResource|JsonResponse {
        $session = TableSession::query()
            ->where('session_code', $sessionCode)
            ->with([
                'booking',

                'tableSessionTables' => fn($query) =>
                $query->whereNull('released_at'),

                'tableSessionTables.cafeTable',

                'orders' => fn($query) =>
                $query->orderBy('created_at'),

                'orders.items' => fn($query) =>
                $query->orderBy('id'),

                'orders.items.options',

                'settlements' => fn($query) =>
                $query->with('payments')
                    ->latest('id'),
            ])
            ->firstOrFail();

        if (! in_array($session->status, ['active', 'completed'], true)) {
            return response()->json([
                'success' => false,
                'code' => 'SESSION_NOT_AVAILABLE',
                'message' => 'Sesi meja ini tidak tersedia.',
            ], 409);
        }

        $session->setAttribute(
            'running_total',
            $summaryService->calculate($session)
        );

        return new TableSessionResource($session);
    }
}