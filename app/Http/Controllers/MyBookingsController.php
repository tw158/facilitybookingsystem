<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MyBookingsController extends Controller
{
    public function index(Request $request)
    {
        $facilities = Facility::where('is_active', true)->orderBy('name')->get();
        $selection = Validator::make($request->query(), [
            'facility_id' => ['required', 'integer', 'min:1'],
            'unit_number' => ['nullable', 'integer', 'min:1'],
            'from' => ['required', 'date_format:Y-m-d\TH:i'],
            'to' => ['required', 'date_format:Y-m-d\TH:i', 'after:from'],
        ]);
        $slot = null;
        if ($selection->passes()) {
            $data = $selection->validated();
            $facility = $facilities->find((int) $data['facility_id']);
            $unit = (int) ($data['unit_number'] ?? 0);
            if ($facility && (!$facility->requiresUnitSelection() || ($unit >= 1 && $unit <= $facility->unit_count))) {
                $slot = [
                    'facility' => $facility,
                    'unit' => $facility->requiresUnitSelection() ? $unit : null,
                    'start' => CarbonImmutable::parse($data['from'], FacilityInput::VENUE_TIMEZONE),
                    'end' => CarbonImmutable::parse($data['to'], FacilityInput::VENUE_TIMEZONE),
                ];
            }
        }

        $statuses = [
            'pending' => 'Pending approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        ];
        $status = $request->query('status');
        $status = is_string($status) && isset($statuses[$status]) ? $status : null;
        $records = Booking::query()->with('facility')
            ->where('user_id', $request->user()->id)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('starts_at')->get();
        $now = now();
        [$upcoming, $history] = $records->partition(fn (Booking $booking) =>
            $booking->starts_at > $now && in_array($booking->status, ['pending', 'approved'], true)
        );

        return view('bookings.mine', [
            'records' => $upcoming->reverse()->concat($history),
            'statuses' => $statuses,
            'status' => $status,
            'facilities' => $facilities->reject(fn (Facility $facility) => $facility->requiresUnitSelection()),
            'notifications' => $request->user()->bookingNotifications()->latest()->take(5)->get(),
            'slot' => $slot,
        ]);
    }
}

