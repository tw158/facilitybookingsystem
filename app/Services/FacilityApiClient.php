<?php
// Booking Management integration with Facility Management API; module owner: Soo Bing Cheng.
// Error-handling adjustment was prepared with AI assistance for Soo's review.
namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FacilityApiClient {
    public function verify(int $facilityId, ?int $unit, CarbonInterface $from, CarbonInterface $to): void {
        $base = rtrim(config('app.url'), '/').'/api/facilities/'.$facilityId;
        $token = FacilityBookingClient::localToken('booking');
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
                } elseif (($body['data']['active'] ?? null) !== true
                    || !is_int($body['data']['unitCount'] ?? null)) {
                    throw new \RuntimeException('This facility or unit is unavailable.');
                } elseif (($unit === null && ($body['data']['requiresUnitSelection'] ?? false) === true)
                    || ($unit !== null && $unit > $body['data']['unitCount'])) {
                    throw ValidationException::withMessages(['unit_number'=>'Choose a valid room or court.']);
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
