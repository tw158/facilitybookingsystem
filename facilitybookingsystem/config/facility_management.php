<?php
return [
    // Use Apache or a separate worker so this HTTP request cannot call a single-worker server itself.
    'booking_schedule_url'=>env('FACILITY_BOOKING_SCHEDULE_URL')
        ?: rtrim(env('APP_URL', 'http://localhost'), '/').'/api/bookings/schedule',
    'booking_token'=>env('FACILITY_BOOKING_API_TOKEN'),
];
