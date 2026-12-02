<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_code' => $this->booking_code,

            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
            ],

            'reservation' => [
                'table_combination_id' => $this->table_combination_id,
                'starts_at' => $this->starts_at?->toIso8601String(),
                'slot_end_at' => $this->slot_end_at?->toIso8601String(),
                'party_size' => $this->party_size,
                'status' => $this->status,
                'expires_at' => $this->expires_at?->toIso8601String(),
            ],

            'tables' => $this->whenLoaded(
                'bookingTables',
                fn () => $this->bookingTables->map(fn ($allocation) => [
                    'table_id' => $allocation->cafe_table_id,
                    'table_code' => $allocation->cafeTable?->table_code,
                    'allocated_capacity' => $allocation->allocated_capacity,
                ])
            ),

            'payments' => $this->whenLoaded(
                'payments',
                fn() => $this->payments->map(fn($payment) => [
                    'id' => $payment->id,
                    'payment_code' => $payment->payment_code,
                    'purpose' => $payment->purpose,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'status' => $payment->status,
                    'provider' => $payment->provider,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                ])
            ),
            
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
