<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Approval\ApproveBookingCommand;
use App\Commands\Approval\RejectBookingCommand;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingNotification;
use App\Support\FacilityInput;
use App\Services\Approval\BookingApiClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingApprovalController extends Controller
{
    public function index(Request $request, BookingApiClient $bookingApi)
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::in(['all', 'pending', 'approved', 'rejected', 'cancelled'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $status = $filters['status'] ?? 'all';
        $pageNumber = (int) ($filters['page'] ?? 1);
        $perPage = 15;

        try {
            $response = $bookingApi->getAdminBookings($status, $pageNumber, $perPage);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        } catch (Throwable) {
            return back()->withErrors([
                'booking' => 'Booking requests could not be loaded. Please try again.',
            ])->withInput();
        }

        $data = $response['data'] ?? null;
        if (!is_array($data)) {
            return back()->withErrors([
                'booking' => 'Booking Management returned an invalid booking list.',
            ])->withInput();
        }

        $validator = Validator::make($data, [
            'records' => ['present', 'array'],
            'records.*.bookingId' => ['required', 'integer', 'min:1'],
            'records.*.userId' => ['required', 'integer', 'min:1'],
            'records.*.requesterName' => ['required', 'string'],
            'records.*.universityId' => ['nullable', 'string'],
            'records.*.facilityName' => ['required', 'string'],
            'records.*.sportType' => ['nullable', 'string'],
            'records.*.bookingMode' => ['sometimes', 'string', 'in:exclusive,shared_capacity'],
            'records.*.unitLabel' => ['required', 'string'],
            'records.*.unitNumber' => ['required', 'integer', 'min:1'],
            'records.*.purpose' => ['present', 'nullable', 'string'],
            'records.*.startTime' => ['required', 'date'],
            'records.*.endTime' => ['required', 'date'],
            'records.*.bookingStatus' => ['required', 'string', 'in:pending,approved,rejected,cancelled'],
            'page' => ['required', 'integer', 'min:1'],
            'per_page' => ['required', 'integer', 'min:1', 'max:100'],
            'total' => ['required', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors([
                'booking' => 'Booking Management returned an invalid booking list.',
            ])->withInput();
        }

        $data = $validator->validated();
        if ((int) $data['page'] !== $pageNumber || (int) $data['per_page'] !== $perPage) {
            return back()->withErrors([
                'booking' => 'Booking Management returned invalid pagination information.',
            ])->withInput();
        }

        $items = collect($data['records'])->map(fn (array $record): Booking => $this->bookingViewItem($record));
        $bookings = new LengthAwarePaginator(
            $items,
            (int) $data['total'],
            $perPage,
            $pageNumber,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin.bookings.index', compact('bookings', 'status'));
    }

    public function update(Request $request, string $booking)
    {
        $bookingId = filter_var($booking, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookingId === false) {
            return back()->withErrors(['booking' => 'A valid booking is required.'])->withInput();
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        try {
            $response = $data['status'] === 'approved'
                ? app(ApproveBookingCommand::class)->handle($bookingId)
                : app(RejectBookingCommand::class)->handle($bookingId);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        } catch (Throwable) {
            return back()->withErrors([
                'booking' => 'Booking Management could not confirm this decision. Please try again.',
            ])->withInput();
        }

        $decision = $response['data'] ?? null;
        if (($response['status'] ?? null) !== 'S'
            || !is_array($decision)
            || ($decision['bookingId'] ?? null) !== $bookingId
            || !is_int($decision['userId'] ?? null)
            || $decision['userId'] < 1
            || ($decision['bookingStatus'] ?? null) !== $data['status']) {
            return back()->withErrors([
                'booking' => 'Booking Management did not confirm this decision. No notification was created.',
            ])->withInput();
        }

        try {
            BookingNotification::create([
                'user_id' => $decision['userId'],
                'booking_id' => $decision['bookingId'],
                'message' => "Your booking #{$decision['bookingId']} has been {$decision['bookingStatus']}.",
            ]);
        } catch (Throwable) {
            return back()->withErrors([
                'booking' => 'The booking decision was saved, but its notification could not be created.',
            ])->withInput();
        }

        return back()->with('success', 'Booking decision saved and notification created.');
    }

    /**
     * Hydrate an in-memory Booking item for the existing Blade view; this performs no database query.
     */
    private function bookingViewItem(array $record): Booking
    {
        $booking = new class extends Booking {
            private string $apiUnitLabel = '';

            public function setApiUnitLabel(string $label): void
            {
                $this->apiUnitLabel = $label;
            }

            public function assignedUnitLabel(): string
            {
                return $this->apiUnitLabel;
            }
        };

        $booking->setRawAttributes([
            'id' => (int) $record['bookingId'],
            'user_id' => (int) $record['userId'],
            'unit_number' => (int) $record['unitNumber'],
            'purpose' => $record['purpose'],
            'starts_at' => Carbon::parse($record['startTime'], 'UTC')->setTimezone(FacilityInput::VENUE_TIMEZONE),
            'ends_at' => Carbon::parse($record['endTime'], 'UTC')->setTimezone(FacilityInput::VENUE_TIMEZONE),
            'status' => $record['bookingStatus'],
        ], true);
        $booking->setRelation('user', (object) [
            'name' => $record['requesterName'],
            'university_id' => $record['universityId'],
        ]);
        $booking->setRelation('facility', (object) ['name' => $record['facilityName'],
            'sport_type' => $record['sportType'] ?? null,
            'booking_mode' => $record['bookingMode'] ?? 'exclusive']);
        $booking->setApiUnitLabel(($record['bookingMode'] ?? 'exclusive') === 'shared_capacity'
            ? trim(($record['sportType'] ?? '').' · Personal reservation · 1 person', ' ·')
            : $record['unitLabel']);

        return $booking;
    }
}
