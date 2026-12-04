<?php
return [
    // Use Apache for the API when the browser uses artisan serve: no single-worker self-call.
    'booking_schedule_url'=>env('FACILITY_BOOKING_SCHEDULE_URL','http://127.0.0.1/facilitybookingsystem/facilitybookingsystem/public/api/bookings/schedule'),
    'booking_token'=>env('FACILITY_BOOKING_API_TOKEN'),
];
