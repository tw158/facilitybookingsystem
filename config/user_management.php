<?php
return [
    // Each approved server-side module receives its own credential.
    'user_api_clients' => [
        'facility' => env('USER_API_FACILITY_TOKEN_HASH'),
        'booking' => env('USER_API_BOOKING_TOKEN_HASH'),
        'approval' => env('USER_API_APPROVAL_TOKEN_HASH'),
        'user' => is_string(env('USER_BOOKING_SERVICE_TOKEN')) && strlen(env('USER_BOOKING_SERVICE_TOKEN')) >= 32
            ? hash('sha256', env('USER_BOOKING_SERVICE_TOKEN')) : null,
    ],
    'booking_endpoint' => env('BOOKING_API_ENDPOINT'),
    'booking_token' => env('BOOKING_API_TOKEN'),
    'approval_token' => env('USER_API_APPROVAL_TOKEN'),
    'user_booking_token' => env('USER_BOOKING_SERVICE_TOKEN'),
];

