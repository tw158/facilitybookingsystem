<?php
// Author: Soo Bing Cheng (25WMR09861)
// Booking Facade integration below was prepared with AI assistance for Soo's review.

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingFacade;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View { return view('bookings.mine', ['records' => $request->user()->bookings()->latest('starts_at')->get()]); }
    public function store(Request $request, BookingFacade $bookings): RedirectResponse
    {
        $data = $request->validate(['facility_id' => ['required', 'integer', 'min:1'], 'unit_number' => ['nullable', 'integer', 'min:1'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'purpose' => ['nullable', 'string', 'max:500']]);
        if ($request->boolean('malaysia_time')) {
            foreach (['starts_at', 'ends_at'] as $field) {
                $data[$field] = CarbonImmutable::parse($data[$field], FacilityInput::VENUE_TIMEZONE)->toIso8601String();
            }
        }

        $bookings->submitBooking($request->user(), $data);
        return redirect()->route('bookings.mine')->with('success', 'Booking request submitted for approval.');
    }
    public function cancel(Request $request, Booking $booking, BookingFacade $bookings): RedirectResponse
    {
        $bookings->cancelBooking($booking, $request->user());
        return redirect()->route('bookings.mine')->with('success', 'Booking cancelled.');
    }
}
