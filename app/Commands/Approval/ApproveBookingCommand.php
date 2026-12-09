<?php

namespace App\Commands\Approval;

use App\Services\Approval\BookingApiClient;

/** Command representing an Approval module request to approve one booking. */
final class ApproveBookingCommand
{
    public function __construct(private readonly BookingApiClient $bookingApi)
    {
    }

    public function handle(int $bookingId): array
    {
        return $this->bookingApi->decide($bookingId, 'approved');
    }
}
