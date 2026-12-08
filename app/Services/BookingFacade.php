<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Support\FacilityInput;

/** Booking Management Facade; AI-assisted integration prepared for Soo's review. */
class BookingFacade
{
    public function __construct(
        private readonly UserApiClient $users,
        private readonly FacilityApiClient $facilities,
        private readonly BookingService $bookings,
    ) {}

    public function submitBooking(User $requester, array $validatedData): Booking
    {
        // Complete remote preflight before BookingService starts its locked transaction.
        $this->users->verifyRequester($requester);
        [$from, $to] = FacilityInput::range([
            'from' => $validatedData['starts_at'],
            'to' => $validatedData['ends_at'],
        ]);
        $this->facilities->verify(
            (int) $validatedData['facility_id'],
            isset($validatedData['unit_number']) ? (int) $validatedData['unit_number'] : null,
            $from,
            $to,
        );

        return $this->bookings->create($requester, $validatedData);
    }

    public function cancelBooking(Booking $booking, User $requester): Booking
    {
        return $this->bookings->cancel($booking, $requester);
    }
}
