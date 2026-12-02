<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CafeTable;
use App\Models\TableSessionTable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class TableAvailabilityService
{
    private const TIMEZONE = 'Asia/Makassar';

    private const OPERATIONAL_RESET_HOUR = 2;

    /**
     * Mengambil ketersediaan meja berdasarkan tanggal pilihan pelanggan.
     */
    public function getAvailabilityByDate(
        string $date,
        bool $operationalWindow = false): Collection
    {
        $selectedDate = CarbonImmutable::createFromFormat(
            'Y-m-d',
            $date,
            self::TIMEZONE
        );

        if (!$selectedDate || $selectedDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }

        if ($operationalWindow) {
            $startOfDay = $selectedDate
                ->startOfDay()
                ->addHours(self::OPERATIONAL_RESET_HOUR)
                ->utc();

            $endOfDay = $selectedDate
                ->addDay()
                ->startOfDay()
                ->addHours(self::OPERATIONAL_RESET_HOUR)
                ->utc();
        } else {
            $startOfDay = $selectedDate
                ->startOfDay()
                ->utc();

            $endOfDay = $selectedDate
                ->addDay()
                ->startOfDay()
                ->utc();
        }

        $now = CarbonImmutable::now(self::TIMEZONE)->utc();

        // Ambil meja aktif beserta area-nya.
        $tables = CafeTable::query()
            ->with('area')
            ->where('is_active', true)
            ->whereHas('area', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('area_id')
            ->orderBy('table_code')
            ->get();

        // Booking yang masih memiliki dampak terhadap ketersediaan.
        $bookings = Booking::query()
            ->with('bookingTables')
            ->where('starts_at', '>=', $startOfDay)
            ->where('starts_at', '<', $endOfDay)
            ->whereIn('status', [
                'pending_payment',
                'confirmed',
                'checked_in',
            ])
            ->get();

        // Petakan status booking ke setiap meja.
        $bookingStatuses = [];

        foreach ($bookings as $booking) {
            foreach ($booking->bookingTables as $allocation) {
                $tableId = $allocation->cafe_table_id;

                if (
                    $booking->status === 'pending_payment'
                    && $booking->expires_at
                    && $booking->expires_at->greaterThan($now)
                ) {
                    $bookingStatuses[$tableId] = 'temporary_hold';
                    continue;
                }

                if (in_array($booking->status, ['confirmed', 'checked_in'])) {
                    $bookingStatuses[$tableId] = 'reserved';
                }
            }
        }

        // Sesi aktif hanya memengaruhi tanggal operasional saat ini.
        $operationalDate = $this->getOperationalDate();

        $occupiedTableIds = collect();

        if ($selectedDate->toDateString() === $operationalDate) {
            $occupiedTableIds = TableSessionTable::query()
                ->whereNull('released_at')
                ->whereHas('tableSession', function ($query) use ($now) {
                    $query
                        ->where('status', 'active')
                        ->whereNull('ended_at')
                        ->where('started_at', '<=', $now);
                })
                ->pluck('cafe_table_id')
                ->unique();
        }

        // Susun status akhir setiap meja.
        return $tables->map(function (CafeTable $table) use (
            $bookingStatuses,
            $occupiedTableIds
        ) {
            $status = 'available';

            if (!$table->is_reservable) {
                $status = 'not_reservable';
            } elseif ($occupiedTableIds->contains($table->id)) {
                $status = 'occupied';
            } elseif (isset($bookingStatuses[$table->id])) {
                $status = $bookingStatuses[$table->id];
            }

            return [
                'id' => $table->id,
                'area_id' => $table->area_id,
                'area_name' => $table->area?->name,
                'table_code' => $table->table_code,
                'capacity' => $table->capacity,
                'position_x' => $table->position_x,
                'position_y' => $table->position_y,
                'rotation' => $table->rotation,
                'is_reservable' => $table->is_reservable,
                'availability_status' => $status,
                'is_available' => $status === 'available',
            ];
        });
    }

    /**
     * Mengambil tanggal operasional berdasarkan reset pukul 02.00 WITA.
     */
    public function getOperationalDate(): string
    {
        $now = CarbonImmutable::now(self::TIMEZONE);

        if ($now->hour < self::OPERATIONAL_RESET_HOUR) {
            return $now->subDay()->toDateString();
        }

        return $now->toDateString();
    }

    /**
     * Mengambil status meja untuk tanggal operasional saat ini.
     */
    public function getOperationalTableStatus(): Collection
    {
        return $this->getAvailabilityByDate(
            $this->getOperationalDate(),
            true
        );
    }
}