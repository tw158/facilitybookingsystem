<?php
return [
    // Each approved server-side module receives its own credential.
    'user_api_clients' => [
        'facility' => env('USER_API_FACILITY_TOKEN_HASH'),
        'booking' => env('USER_API_BOOKING_TOKEN_HASH'),
        'approval' => env('USER_API_APPROVAL_TOKEN_HASH'),
    ],
    'booking_endpoint' => env('BOOKING_API_ENDPOINT'),
    'booking_token' => env('BOOKING_API_TOKEN'),
    'approval_token' => env('USER_API_APPROVAL_TOKEN'),
];

