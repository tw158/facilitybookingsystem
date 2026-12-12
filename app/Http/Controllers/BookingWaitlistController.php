<?php

namespace App\Http\Controllers;

use App\Models\BookingWaitlist;
use App\Services\BookingWaitlistService;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingWaitlistController extends Controller
{
    public function store(Request $request, BookingWaitlistService $waitlists): RedirectResponse
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'min:1'],
            'unit_number' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'],
        ]);
        if ($request->boolean('malaysia_time')) {
            foreach (['starts_at', 'ends_at'] as $field) {
                $data[$field] = CarbonImmutable::parse($data[$field], FacilityInput::VENUE_TIMEZONE)->toIso8601String();
            }
        }
        $entry = $waitlists->join($request->user(), $data);
        return redirect()->route('bookings.mine')->with('success', "Added to the waitlist at position {$entry->queue_position}.");
    }

    public function cancel(Request $request, BookingWaitlist $waitlist, BookingWaitlistService $waitlists): RedirectResponse
    {
        $waitlists->cancel($waitlist, $request->user());
        return redirect()->route('bookings.mine')->with('success', 'Waitlist entry cancelled.');
    }
}
