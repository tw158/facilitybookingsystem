<?php
namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class BookingApiClient
{
    /**
     * Proposed IFA only until the Booking team supplies and verifies its endpoint.
     */
    public function forUser(User $user): array
    {
        $endpoint = config('user_management.booking_endpoint');
        $token = config('user_management.booking_token');
        if (!$endpoint || !$token) {
            return ['state' => 'pending', 'records' => []];
        }
        $unavailable = ['state' => 'unavailable', 'records' => []];
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || !in_array(parse_url($endpoint, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return $unavailable;
        }
        if (app()->environment('production') && parse_url($endpoint, PHP_URL_SCHEME) !== 'https') {
            return $unavailable;
        }

        $requestId = (string) Str::uuid();
        try {
            $response = Http::acceptJson()->withToken($token)->connectTimeout(3)->timeout(5)
                ->withoutRedirecting()->get($endpoint, ['userId' => $user->id, 'requestID' => $requestId]);
        } catch (ConnectionException) {
            return $unavailable;
        }

        $body = $response->json();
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
                || !is_int($record['bookingId'] ?? null)
                || !is_string($record['facilityName'] ?? null)
                || !is_string($record['startTime'] ?? null)
                || !is_string($record['endTime'] ?? null)
                || !is_string($record['bookingStatus'] ?? null)) {
                return $unavailable;
            }

            $records[] = array_intersect_key($record, array_flip([
                'bookingId', 'facilityName', 'startTime', 'endTime', 'bookingStatus',
            ]));
        }

        return ['state' => 'success', 'records' => $records];
    }
}

