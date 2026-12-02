<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\OrderResource;

class TableSessionResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_code' => $this->session_code,
            'status' => $this->status,

            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),

            'booking' => $this->whenLoaded(
                'booking',
                function () {
                    $booking = $this->booking;

                    if (! $booking) {
                        return null;
                    }

                    return [
                        'id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $booking->customer_name,
                        'party_size' => $booking->party_size,
                        'status' => $booking->status,
                    ];
                }
            ),

            'tables' => $this->whenLoaded(
                'tableSessionTables',
                fn() => $this->tableSessionTables
                    ->map(fn($allocation) => [
                        'table_code' => $allocation->cafeTable?->table_code,
                    ])
                    ->values()
            ),

            'orders' => OrderResource::collection(
                $this->whenLoaded('orders')
            ),

            'settlement' => $this->whenLoaded(
                'settlements',
                function () {
                    $settlement = $this->settlements->first();

                    if (! $settlement) {
                        return null;
                    }

                    return [
                        'id' => $settlement->id,
                        'settlement_code' => $settlement->settlement_code,
                        'status' => $settlement->status,

                        'summary' => [
                            'subtotal' => $settlement->subtotal,
                            'tax' => [
                                'rate' => $settlement->tax_rate_snapshot,
                                'amount' => $settlement->tax_amount,
                            ],
                            'service_charge' => [
                                'rate' => $settlement->service_rate_snapshot,
                                'amount' => $settlement->service_amount,
                            ],
                            'gross_amount' => $settlement->gross_amount,
                            'booking_dp_credit' => $settlement->booking_dp_credit,
                            'amount_due' => $settlement->amount_due,
                        ],

                        'requested_at' => $settlement->requested_at?->toIso8601String(),
                        'paid_at' => $settlement->paid_at?->toIso8601String(),

                        'payments' => $settlement->payments
                            ->map(fn($payment) => [
                                'payment_code' => $payment->payment_code,
                                'purpose' => $payment->purpose,
                                'amount' => $payment->amount,
                                'method' => $payment->method,
                                'status' => $payment->status,
                                'paid_at' => $payment->paid_at?->toIso8601String(),
                            ])
                            ->values(),
                    ];
                }
            ),
            'running_total' => $this->resource->getAttribute('running_total'),
        ];
    }
}
