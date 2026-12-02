<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TableAvailabilityResource;
use App\Services\TableAvailabilityService;
use Illuminate\Http\Request;

class TableAvailabilityController extends Controller
{
    public function __construct(
        protected TableAvailabilityService $availabilityService
    ) {}

    /**
     * Ketersediaan meja berdasarkan tanggal pilihan pelanggan.
     */
    public function byDate(Request $request)
    {
        $validated = $request->validate([
            'date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ]);

        $tables = $this->availabilityService
            ->getAvailabilityByDate($validated['date']);

        return TableAvailabilityResource::collection($tables)
            ->additional([
                'date' => $validated['date'],
                'timezone' => config('app.timezone'),
            ]);
    }

    /**
     * Status meja berdasarkan tanggal operasional saat ini.
     */
    public function operational()
    {
        $operationalDate = $this->availabilityService
            ->getOperationalDate();

        $tables = $this->availabilityService
            ->getOperationalTableStatus();

        return TableAvailabilityResource::collection($tables)
            ->additional([
                'date' => $operationalDate,
                'timezone' => config('app.timezone'),
            ]);
    }
}