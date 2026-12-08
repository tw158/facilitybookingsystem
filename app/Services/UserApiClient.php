<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Booking Management integration with the User Information API; AI-assisted, pending Soo's review. */
class UserApiClient
{
    public function verifyRequester(User $requester): void
    {
        $requestId = (string) Str::uuid();
        $url = rtrim(config('app.url'), '/').'/api/users/'.$requester->id;

        try {
            $response = Http::acceptJson()
                ->withToken(FacilityBookingClient::localToken('booking'))
                ->connectTimeout(2)->timeout(5)->withoutRedirecting()
                ->get($url, ['requestID' => $requestId]);
            $body = $response->json();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'booking' => 'Your account could not be verified. Please try again.',
            ]);
        }

        if (!$response->successful() || !is_array($body)
            || ($body['status'] ?? null) !== 'S'
            || ($body['requestID'] ?? null) !== $requestId
            || !is_string($body['timeStamp'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $body['timeStamp'])
            || !is_string($body['message'] ?? null)
            || !is_array($body['data'] ?? null)
            || ($body['data']['userId'] ?? null) !== $requester->id) {
            throw ValidationException::withMessages([
                'booking' => 'Your account could not be verified. Please try again.',
            ]);
        }

        if (!in_array($body['data']['role'] ?? null, ['student', 'lecturer'], true)
            || ($body['data']['accountStatus'] ?? null) !== 'active'
            || $body['data']['role'] !== $requester->role
            || $requester->status !== 'active') {
            throw ValidationException::withMessages([
                'booking' => 'Your account is not eligible to book facilities.',
            ]);
        }
    }
}
