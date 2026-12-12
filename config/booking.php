<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Active Booking Quota
    |--------------------------------------------------------------------------
    |
    | The maximum number of future pending or approved bookings that one
    | student may hold at a time. Cancelled and rejected bookings do not count.
    |
    */
    'max_active_per_student' => (int) env('BOOKING_MAX_ACTIVE_PER_STUDENT', 3),
];
