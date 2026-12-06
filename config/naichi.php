<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'booking' => [
        'dp_per_table' => 20000,
        'hold_minutes' => 10,
        'checkin_grace_minutes' => 30,
    ],

    'inventory' => [
        'allow_negative' => false,
        'employee_consumption_buffer_pct' => (float) env('NAICHI_EMPLOYEE_CONSUMPTION_BUFFER_PCT', 7.5),
    ],

    // GPS dipakai sebagai bukti pendukung kedatangan, bukan bukti anti-spoof mutlak.
    'gps' => [
        'stale_reading_warning_minutes' => (int) env('NAICHI_GPS_STALE_WARNING_MINUTES', 15),
        'low_accuracy_warning_meters' => (int) env('NAICHI_GPS_LOW_ACCURACY_WARNING_METERS', 100),
        'future_timestamp_tolerance_minutes' => (int) env('NAICHI_GPS_FUTURE_TOLERANCE_MINUTES', 2),
    ],
];
