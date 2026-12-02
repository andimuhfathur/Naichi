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
];
