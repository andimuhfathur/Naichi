<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CafeTable;
use App\Models\TableSession;
use App\Models\TableSessionTable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DineInService
{
    private const TIMEZONE = 'Asia/Makassar';

    public function start(string $tableCode): array
    {
        return DB::transaction(function () use ($tableCode) {

            /*
        |--------------------------------------------------------------------------
        | 1. Cari dan kunci meja
        |--------------------------------------------------------------------------
        */

            $table = CafeTable::query()
                ->where('table_code', $tableCode)
                ->lockForUpdate()
                ->first();

            if (!$table) {
                throw ValidationException::withMessages([
                    'table_code' => ['Meja tidak ditemukan.'],
                ]);
            }

            if (!$table->is_active) {
                throw ValidationException::withMessages([
                    'table_code' => ['Meja sedang tidak aktif.'],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 2. Tentukan rentang tanggal operasional
        |--------------------------------------------------------------------------
        |
        | Operasional dimulai pukul 02.00 WITA dan berakhir
        | pukul 02.00 WITA hari berikutnya.
        |
        */

            $now = CarbonImmutable::now(self::TIMEZONE);

            $operationalStart = $now->hour < 2
                ? $now->subDay()->startOfDay()->addHours(2)
                : $now->startOfDay()->addHours(2);

            $operationalEnd = $operationalStart->addDay();

            $startUtc = $operationalStart->utc();
            $endUtc = $operationalEnd->utc();
            $nowUtc = $now->utc();

            /*
        |--------------------------------------------------------------------------
        | 3. Periksa booking pada tanggal operasional
        |--------------------------------------------------------------------------
        |
        | Booking confirmed selalu memblokir meja.
        | Booking pending_payment memblokir meja selama DP hold
        | belum kedaluwarsa.
        |
        */

            $hasBookingToday = Booking::query()
                ->where('starts_at', '>=', $startUtc)
                ->where('starts_at', '<', $endUtc)
                ->where(function ($query) use ($nowUtc) {

                    $query
                        ->where('status', 'confirmed')

                        ->orWhere(function ($pendingQuery) use ($nowUtc) {
                            $pendingQuery
                                ->where('status', 'pending_payment')
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '>', $nowUtc);
                        });
                })
                ->whereHas('cafeTables', function ($query) use ($table) {
                    $query->where('cafe_tables.id', $table->id);
                })
                ->exists();

            if ($hasBookingToday) {
                return [
                    'status' => 'booked',
                    'session' => null,
                ];
            }

            /*
        |--------------------------------------------------------------------------
        | 4. Periksa sesi meja yang belum dilepas
        |--------------------------------------------------------------------------
        */

            $allocation = TableSessionTable::query()
                ->where('cafe_table_id', $table->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->with([
                    'tableSession.booking',
                    'tableSession.tableSessionTables.cafeTable',
                ])
                ->first();

            if ($allocation) {

                $existingSession = $allocation->tableSession;

                if (
                    $existingSession
                    && $existingSession->status === 'active'
                    && $existingSession->ended_at === null
                ) {
                    return [
                        'status' => 'existing',
                        'session' => $existingSession,
                    ];
                }

                throw ValidationException::withMessages([
                    'table_code' => [
                        'Status penggunaan meja perlu diperiksa oleh admin.',
                    ],
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | 5. Buat sesi dine-in baru
        |--------------------------------------------------------------------------
        */

            $session = TableSession::query()->create([
                'booking_id' => null,
                'session_code' => 'NC-SES-' . Str::upper(Str::random(12)),
                'started_at' => $nowUtc,
                'status' => 'active',
            ]);

            TableSessionTable::query()->create([
                'table_session_id' => $session->id,
                'cafe_table_id' => $table->id,
            ]);

            $session->load([
                'booking',
                'tableSessionTables.cafeTable',
            ]);

            return [
                'status' => 'created',
                'session' => $session,
            ];
        }, 3);
    }
}