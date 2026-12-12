<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\BookingApiClient;
use App\Support\FacilityInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MyBookingsController extends Controller
{
    public function index(Request $request, BookingApiClient $bookingApi)
    {
        $selection = Validator::make($request->query(), [
            'facility_id' => ['required', 'integer', 'min:1'],
            'unit_number' => ['nullable', 'integer', 'min:1'],
            'from' => ['required', 'date_format:Y-m-d\TH:i'],
            'to' => ['required', 'date_format:Y-m-d\TH:i', 'after:from'],
        ]);
        $slot = null;
        if ($selection->passes()) {
            $data = $selection->validated();
            // This facility selection is part of Booking's submission form; its
            // history listing, below, consumes the Booking REST API exclusively.
            $facility = Facility::where('is_active', true)->find((int) $data['facility_id']);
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

        $result = $bookingApi->forUser($request->user());
        $records = $result['records'];
        if ($result['state'] === 'success') {
            if ($status !== null) {
                $records = array_values(array_filter($records, fn (array $record) => $record['status'] === $status));
            }
            usort($records, fn (array $a, array $b) => $b['startsAt']->getTimestamp() <=> $a['startsAt']->getTimestamp());
            $now = now();
            $upcoming = array_values(array_filter($records, fn (array $record) =>
                $record['startsAt'] > $now && in_array($record['status'], ['pending', 'approved'], true)
            ));
            $history = array_values(array_filter($records, fn (array $record) =>
                !($record['startsAt'] > $now && in_array($record['status'], ['pending', 'approved'], true))
            ));
            $records = array_merge(array_reverse($upcoming), $history);
        }

        return view('bookings.mine', [
            'records' => $records,
            'bookingState' => $result['state'],
            'statuses' => $statuses,
            'status' => $status,
            'notifications' => $request->user()->bookingNotifications()->latest()->take(5)->get(),
            'waitlists' => $request->user()->bookingWaitlists()->with('facility')->where('status', 'waiting')
                ->where('starts_at', '>=', now())->orderBy('starts_at')->get(),
            'slot' => $slot,
        ]);
    }
}
