<?php
// Booking Management integration with Facility Management API; module owner: Soo Bing Cheng.
// Error-handling adjustment was prepared with AI assistance for Soo's review.
namespace App\Services;

use App\Models\Facility;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FacilityApiClient {
    public function verify(int $facilityId, ?int $unit, CarbonInterface $from, CarbonInterface $to): void {
        $base = rtrim(config('app.url'), '/').'/api/facilities/'.$facilityId;
        $token = FacilityBookingClient::localToken('booking');
        $mode = null;
        try {
            foreach ([$base, $base.'/availability'] as $url) {
                $id = (string) Str::uuid();
                $query = ['requestID'=>$id];
                if (str_ends_with($url, '/availability')) {
                    $query += ['from'=>$from->toIso8601String(),'to'=>$to->toIso8601String()];
                    if ($unit !== null) $query['unitNumber'] = $unit;
                }
                $response = Http::acceptJson()->withToken($token)->connectTimeout(2)->timeout(5)
                    ->withoutRedirecting()->get($url,$query);
                $body = $response->json();
                if (!$response->successful() || !is_array($body) || ($body['status'] ?? null) !== 'S'
                    || ($body['requestID'] ?? null) !== $id || !is_string($body['timeStamp'] ?? null)
                    || !is_array($body['data'] ?? null) || ($body['data']['facilityId'] ?? null) !== $facilityId)
                    throw new \RuntimeException('Invalid Facility API response.');
                if (str_ends_with($url, '/availability')) {
                    if (($body['data']['available'] ?? null) !== true)
                        throw ValidationException::withMessages(['facility_id' =>
                            is_string($body['data']['reason'] ?? null)
                                ? $body['data']['reason'] : 'This space is unavailable.']);
                    if ($mode === 'shared_capacity' && (($body['data']['bookingMode'] ?? null) !== $mode
                        || !is_int($body['data']['remainingCapacity'] ?? null)
                        || $body['data']['remainingCapacity'] < 1
                        || !is_array($body['data']['slots'] ?? null)
                        || collect($body['data']['slots'])->contains(static fn ($slot) =>
                            !is_array($slot) || ($slot['available'] ?? null) !== true))) {
                        throw new \RuntimeException('Invalid shared-capacity availability response.');
                    }
                } elseif (($body['data']['active'] ?? null) !== true
                    || !is_int($body['data']['unitCount'] ?? null)) {
                    throw new \RuntimeException('This facility or unit is unavailable.');
                } elseif (!in_array($body['data']['bookingMode'] ?? 'exclusive', Facility::BOOKING_MODES, true)) {
                    throw new \RuntimeException('Invalid facility booking mode.');
                } elseif (($unit === null && ($body['data']['requiresUnitSelection'] ?? false) === true)
                    || ($unit !== null && $unit > $body['data']['unitCount'])) {
                    throw ValidationException::withMessages(['unit_number'=>'Choose a valid room or court.']);
                }
                if (!str_ends_with($url, '/availability')) {
                    $mode = $body['data']['bookingMode'] ?? 'exclusive';
                    if ($mode === 'shared_capacity' && (($body['data']['maxPeoplePerBooking'] ?? null) !== 1
                        || !is_int($body['data']['maxCapacity'] ?? null)
                        || $body['data']['maxCapacity'] < 1 || $body['data']['unitCount'] !== 1
                        || ($unit !== null && $unit !== 1))) {
                        throw ValidationException::withMessages(['facility_id'=>
                            'Shared Capacity Booking is for one personal space only.']);
                    }
                }
            }
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable $error) {
            throw ValidationException::withMessages(['facility_id'=>
                'Facility availability could not be verified. Please try again.']);
        }
    }
}
