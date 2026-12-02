<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Services\BookingLifecycleService;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CheckInRequest;
use App\Http\Resources\TableSessionResource;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService
    ) {}

    /**
     * Membuat reservasi baru.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $booking = $this->bookingService->create($data);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(201);
    }



// Tambahkan ke dalam class BookingController.

    /**
     * Membatalkan booking.
     */
    public function cancel(
        int $booking,
        BookingLifecycleService $lifecycleService
    ): JsonResponse {
        $result = $lifecycleService->cancel($booking);

        return response()->json([
            'message' => 'Booking berhasil dibatalkan.',
            'data' => new BookingResource($result),
        ]);
    }

    /**
     * Menyelesaikan sesi booking.
     */
    public function complete(
        int $booking,
        BookingLifecycleService $lifecycleService
    ): JsonResponse {
        $result = $lifecycleService->completeSession($booking);

        

        return response()->json([
            'message' => 'Sesi meja berhasil diselesaikan.',
            'data' => new BookingResource($result),
        ]);
    }


    /**
     * Check-in customer menggunakan booking code.
     */
    public function checkIn(
        CheckInRequest $request,
        BookingLifecycleService $lifecycleService
    ): JsonResponse {
        $session = $lifecycleService->checkIn(
            $request->validated('booking_code'),
            $request->validated('table_code')
        );

        return (new TableSessionResource($session))
            ->response()
            ->setStatusCode(201);
    }
}