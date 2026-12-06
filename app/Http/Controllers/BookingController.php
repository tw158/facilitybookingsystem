<?php
// Author: Soo Bing Cheng (25WMR09861)

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View { return view('bookings.mine', ['records' => $request->user()->bookings()->latest('starts_at')->get()]); }
    public function store(Request $request, BookingService $service): RedirectResponse
    {
        $data = $request->validate(['facility_id' => ['required', 'integer', 'min:1'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'purpose' => ['required', 'string', 'max:500']]);
        $service->create($request->user(), $data);
        return redirect()->route('bookings.mine')->with('success', 'Booking request submitted for approval.');
    }
    public function cancel(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $service->cancel($booking, $request->user());
        return redirect()->route('bookings.mine')->with('success', 'Booking cancelled.');
    }
}
