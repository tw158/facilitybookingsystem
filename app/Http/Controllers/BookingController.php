<?php
// Author: Soo Bing Cheng (25WMR09861)

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use App\Services\FacilityApiClient;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View { return view('bookings.mine', ['records' => $request->user()->bookings()->latest('starts_at')->get()]); }
    public function store(Request $request, BookingService $service, FacilityApiClient $facilities): RedirectResponse
    {
        $data = $request->validate(['facility_id' => ['required', 'integer', 'min:1'], 'unit_number' => ['nullable', 'integer', 'min:1'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'purpose' => ['nullable', 'string', 'max:500']]);
        if ($request->boolean('malaysia_time')) {
            foreach (['starts_at', 'ends_at'] as $field) {
                $data[$field] = CarbonImmutable::parse($data[$field], FacilityInput::VENUE_TIMEZONE)->toIso8601String();
            }
        }

        [$from,$to] = FacilityInput::range(['from'=>$data['starts_at'],'to'=>$data['ends_at']]);
        $facilities->verify((int)$data['facility_id'],isset($data['unit_number']) ? (int)$data['unit_number'] : null,$from,$to);
        $service->create($request->user(), $data);
        return redirect()->route('bookings.mine')->with('success', 'Booking request submitted for approval.');
    }
    public function cancel(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $service->cancel($booking, $request->user());
        return redirect()->route('bookings.mine')->with('success', 'Booking cancelled.');
    }
}
