<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TableSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashierController extends Controller
{
    /**
     * Menampilkan daftar sesi meja untuk kasir.
     *
     * GET /api/admin/cashier/table-sessions
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:50',
            ],
            'search' => [
                'sometimes',
                'string',
                'max:100',
            ],
        ]);

        $perPage = $validated['per_page'] ?? 15;
        $search = trim($validated['search'] ?? '');

        $sessions = TableSession::query()
            ->where('status', 'active')

            // Informasi booking pelanggan.
            ->with('booking:id,booking_code,customer_name,party_size,status')

            // Hanya alokasi meja yang belum dilepas.
            ->with([
                'tableSessionTables' => fn($query) =>
                $query
                    ->whereNull('released_at')
                    ->with('cafeTable:id,table_code'),
            ])

            // Satu sesi dapat memiliki satu settlement.
            ->with([
                'settlements' => fn($query) =>
                $query
                    ->select([
                        'id',
                        'table_session_id',
                        'settlement_code',
                        'status',
                        'amount_due',
                        'requested_at',
                        'paid_at',
                    ])
                    ->orderByDesc('id'),
            ])

            // Menghitung jumlah order tanpa mengambil seluruh datanya.
            ->withCount('orders')

            // Filter berdasarkan kode sesi, kode booking,
            // atau nama pelanggan.
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('session_code', 'ilike', "%{$search}%")
                        ->orWhereHas('booking', function ($bookingQuery) use ($search) {
                            $bookingQuery
                                ->where('booking_code', 'ilike', "%{$search}%")
                                ->orWhere(
                                    'customer_name',
                                    'ilike',
                                    "%{$search}%"
                                );
                        });
                });
            })

            // Sesi terbaru ditampilkan lebih dahulu.
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $data = $sessions->getCollection()->map(
            function (TableSession $session) {
                $settlement = $session->settlements->first();

                return [
                    'id' => $session->id,
                    'session_code' => $session->session_code,
                    'status' => $session->status,

                    'customer' => [
                        'type' => $session->booking_id !== null
                            ? 'booking'
                            : 'walk_in',

                        'name' => $session->booking?->customer_name,
                        'booking_code' => $session->booking?->booking_code,
                        'party_size' => $session->booking?->party_size,
                    ],

                    'tables' => $session->tableSessionTables
                        ->map(fn($allocation) => [
                            'table_code' => $allocation->cafeTable?->table_code,
                        ])
                        ->values(),

                    'orders_count' => $session->orders_count,

                    'started_at' => $session->started_at
                        ?->toIso8601String(),

                    'settlement' => $settlement ? [
                        'id' => $settlement->id,
                        'settlement_code' => $settlement->settlement_code,
                        'status' => $settlement->status,
                        'amount_due' => $settlement->amount_due,
                        'requested_at' => $settlement->requested_at
                            ?->toIso8601String(),
                        'paid_at' => $settlement->paid_at
                            ?->toIso8601String(),
                    ] : null,
                ];
            }
        );

        return response()->json([
            'message' => 'Daftar sesi kasir berhasil diambil.',

            'data' => $data,

            'meta' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
        ]);
    }
}
