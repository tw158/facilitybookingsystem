<?php
// Author: Soo Bing Cheng (25WMR09861) — Booking Management Module API

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\InterfaceResponse;
use App\Support\UserBookingProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class BookingInfoController extends Controller
{
    public function index(Request $request)
    {
        $module = $request->attributes->get('service_module');
        if (!in_array($module, ['booking', 'approval', 'user'], true)) {
            return InterfaceResponse::make($request, 'F', 403, 'This module is not authorised.');
        }
        $rules = [
            'userId' => ['required', 'integer', 'min:1'],
            'requestID' => ['required', 'uuid'],
        ];
        if ($module === 'user') {
            $rules += [
                'issuedAt' => ['required', 'integer'],
                'userProof' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            ];
        }
        $validator = Validator::make($request->query(), $rules);
        if ($validator->fails()) {
            return InterfaceResponse::make($request, 'F', 422, 'Invalid booking history request.');
        }

        // The User Management caller signs the user ID it obtained from the authenticated
        // session. An altered userId cannot be used with the same signed assertion.
        if ($module === 'user') {
            $userId = (int) $request->query('userId');
            $requestId = $request->query('requestID');
            $issuedAt = (int) $request->query('issuedAt');
            $credential = config('user_management.user_booking_token');
            if (!is_string($credential) || strlen($credential) < 32) {
                return InterfaceResponse::make($request, 'F', 403, 'Booking history authorisation failed.');
            }
            $expected = UserBookingProof::sign($userId, $requestId, $issuedAt, $credential);
            if (abs(time() - $issuedAt) > 90 || !hash_equals($expected, $request->query('userProof'))) {
                return InterfaceResponse::make($request, 'F', 403, 'Booking history authorisation failed.');
            }
            // Reject replays, even when the token and signature are otherwise valid.
            $nonceKey = 'booking-history-request:'.hash('sha256', $requestId);
            if (!Cache::add($nonceKey, true, now()->addMinutes(3))) {
                return InterfaceResponse::make($request, 'F', 403, 'Booking history authorisation failed.');
            }
        }

        $data = Booking::with('facility')
            ->where('user_id', (int) $request->query('userId'))
            ->orderByDesc('starts_at')->get()
            ->map(fn (Booking $booking) => [
                'bookingId' => $booking->id,
                'userId' => $booking->user_id,
                'facilityName' => $booking->facility?->name ?? 'Facility #'.$booking->facility_id,
                'sportType' => $booking->facility?->sport_type,
                'bookingMode' => $booking->facility?->booking_mode ?? 'exclusive',
                'assignedUnitLabel' => $booking->assignedUnitLabel(),
                'startTime' => $booking->starts_at->copy()->setTimezone('Asia/Kuala_Lumpur')->toIso8601String(),
                'endTime' => $booking->ends_at->copy()->setTimezone('Asia/Kuala_Lumpur')->toIso8601String(),
                'bookingStatus' => $booking->status,
            ])->all();

        return InterfaceResponse::make($request, 'S', 200, 'Bookings retrieved.', $data);
    }
}
