<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Facility;
use App\Support\InterfaceResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApprovalBookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'status' => ['sometimes', 'string', 'in:all,pending,approved,rejected,cancelled'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return InterfaceResponse::make($request, 'F', 422, 'The status or pagination values are invalid.');
        }

        $filters = $validator->validated();
        $status = $filters['status'] ?? 'all';
        $pageNumber = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 15);

        $query = Booking::with(['user', 'facility'])->orderByDesc('created_at');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $page = $query->paginate($perPage, ['*'], 'page', $pageNumber);
        $records = $page->getCollection()->map(static function (Booking $booking): array {
            return [
                'bookingId' => (int) $booking->id,
                'userId' => (int) $booking->user_id,
                'requesterName' => $booking->user?->name ?? 'User #'.$booking->user_id,
                'universityId' => $booking->user?->university_id,
                'facilityName' => $booking->facility?->name ?? 'Facility #'.$booking->facility_id,
                'sportType' => $booking->facility?->sport_type,
                'bookingMode' => $booking->facility?->booking_mode ?? 'exclusive',
                'unitLabel' => $booking->assignedUnitLabel(),
                'unitNumber' => (int) $booking->unit_number,
                'purpose' => $booking->purpose,
                'startTime' => $booking->starts_at->format('Y-m-d H:i:s'),
                'endTime' => $booking->ends_at->format('Y-m-d H:i:s'),
                'bookingStatus' => $booking->status,
            ];
        })->values()->all();

        return InterfaceResponse::make($request, 'S', 200, 'Bookings retrieved.', [
            'records' => $records,
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ]);
    }

    public function decide(Request $request, string $bookingId): JsonResponse
    {
        $id = filter_var($bookingId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return InterfaceResponse::make($request, 'F', 422, 'A valid booking ID is required.');
        }

        $queryRequestId = $request->query('requestID');
        $bodyRequestId = $request->json('requestID');
        $decision = $request->json('decision');
        $validator = Validator::make([
            'requestID' => $bodyRequestId,
            'decision' => $decision,
        ], [
            'requestID' => ['required', 'uuid'],
            'decision' => ['required', 'string', 'in:approved,rejected'],
        ]);

        if ($validator->fails()) {
            return InterfaceResponse::make($request, 'F', 422, 'A valid requestID and approval decision are required.');
        }

        if (!is_string($queryRequestId) || $queryRequestId !== $bodyRequestId) {
            return InterfaceResponse::make($request, 'F', 422, 'The query and body requestID values must match.');
        }

        $result = DB::transaction(function () use ($id, $decision): array {
            $booking = Booking::query()->select(['id', 'facility_id'])->whereKey($id)->first();
            if (!$booking) {
                return ['error' => 'booking_not_found'];
            }

            // Keep the Facility-then-Booking lock order used by the existing decision and archive flows.
            $facility = Facility::withTrashed()->whereKey($booking->facility_id)->lockForUpdate()->first();
            if (!$facility) {
                return ['error' => 'facility_not_found'];
            }

            $locked = Booking::query()->whereKey($id)->lockForUpdate()->first();
            if (!$locked) {
                return ['error' => 'booking_not_found'];
            }

            if ($locked->status !== 'pending') {
                return ['error' => 'booking_not_pending'];
            }

            $locked->update(['status' => $decision]);

            return ['data' => [
                'bookingId' => (int) $locked->id,
                'userId' => (int) $locked->user_id,
                'bookingStatus' => $locked->status,
            ]];
        }, 3);

        if (isset($result['error'])) {
            return match ($result['error']) {
                'booking_not_found' => InterfaceResponse::make($request, 'F', 404, 'Booking not found.'),
                'facility_not_found' => InterfaceResponse::make($request, 'F', 404, 'Facility not found for this booking.'),
                'booking_not_pending' => InterfaceResponse::make($request, 'F', 422, 'Only pending bookings can be decided.'),
                default => InterfaceResponse::make($request, 'F', 500, 'The booking decision could not be saved.'),
            };
        }

        return InterfaceResponse::make($request, 'S', 200, 'Booking decision saved.', $result['data']);
    }
}
