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

    // Repeated self-cancellations can temporarily block new booking requests.
    'cancellation_limit' => (int) env('BOOKING_CANCELLATION_LIMIT', 3),
    'cancellation_window_hours' => (int) env('BOOKING_CANCELLATION_WINDOW_HOURS', 24),
    'cancellation_cooldown_minutes' => (int) env('BOOKING_CANCELLATION_COOLDOWN_MINUTES', 60),
];
