<?php

namespace App\Services;

use App\Models\User;
use App\Support\UserBookingProof;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** User Management's HTTP consumer of the Booking Management records API. */
final class BookingApiClient
{
    public function forUser(User $user): array
    {
        $endpoint = config('user_management.booking_endpoint') ?: rtrim((string) config('app.url'), '/').'/api/bookings';
        $unavailable = ['state' => 'unavailable', 'records' => []];
        if (!filter_var($endpoint, FILTER_VALIDATE_URL)
            || !in_array(parse_url($endpoint, PHP_URL_SCHEME), ['http', 'https'], true)
            || (app()->environment('production') && parse_url($endpoint, PHP_URL_SCHEME) !== 'https')) {
            return $unavailable;
        }

        $credential = config('user_management.user_booking_token');
        if (!is_string($credential) || strlen($credential) < 32) {
            return $unavailable;
        }

        try {
            $requestId = (string) Str::uuid();
            $issuedAt = time();
            $response = Http::acceptJson()->withToken($credential)->connectTimeout(3)->timeout(5)
                ->withoutRedirecting()->get($endpoint, [
                    'userId' => $user->id,
                    'requestID' => $requestId,
                    'issuedAt' => $issuedAt,
                    'userProof' => UserBookingProof::sign($user->id, $requestId, $issuedAt, $credential),
                ]);
            $body = $response->json();
        } catch (ConnectionException|\RuntimeException $e) {
            return $unavailable;
        }

        if (!$response->successful() || !is_array($body) || ($body['status'] ?? null) !== 'S'
            || ($body['requestID'] ?? null) !== $requestId
            || !is_string($body['timeStamp'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $body['timeStamp'])
            || !is_array($body['data'] ?? null) || !array_is_list($body['data'])) {
            return $unavailable;
        }

        $records = [];
        foreach ($body['data'] as $record) {
            if (!is_array($record) || ($record['userId'] ?? null) !== $user->id
                || !is_int($record['bookingId'] ?? null) || $record['bookingId'] < 1
                || !is_string($record['facilityName'] ?? null)
                || !is_string($record['assignedUnitLabel'] ?? null)
                || (isset($record['bookingMode']) && !in_array($record['bookingMode'], ['exclusive','shared_capacity'], true))
                || (isset($record['sportType']) && !is_string($record['sportType']))
                || !in_array($record['bookingStatus'] ?? null, ['pending', 'approved', 'rejected', 'cancelled'], true)
                || !is_string($record['startTime'] ?? null) || !is_string($record['endTime'] ?? null)
                || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/', $record['startTime'])
                || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/', $record['endTime'])) {
                return $unavailable;
            }
            try {
                $start = CarbonImmutable::parse($record['startTime']);
                $end = CarbonImmutable::parse($record['endTime']);
            } catch (\Throwable $e) {
                return $unavailable;
            }
            if ($end <= $start) {
                return $unavailable;
            }
            $records[] = [
                'id' => $record['bookingId'],
                'facilityName' => $record['facilityName'],
                'sportType' => $record['sportType'] ?? null,
                'bookingMode' => $record['bookingMode'] ?? 'exclusive',
                'assignedUnitLabel' => $record['assignedUnitLabel'],
                'startsAt' => $start->setTimezone('Asia/Kuala_Lumpur'),
                'endsAt' => $end->setTimezone('Asia/Kuala_Lumpur'),
                'status' => $record['bookingStatus'],
            ];
        }
        return ['state' => 'success', 'records' => $records];
    }
}
