<?php

namespace App\Services\Approval;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** HTTP client for the Approval module's Booking Management API. */
final class BookingApiClient
{
    private const TIMEOUT_SECONDS = 5;
    private const CONNECT_TIMEOUT_SECONDS = 2;

    /**
     * Retrieve the paginated approval queue using the agreed Booking API contract.
     * The response data is returned as supplied by the API; its record schema
     * has not yet been finalized by Booking Management.
     */
    public function getAdminBookings(string $status = 'all', int $page = 1, int $perPage = 15): array
    {
        $filters = Validator::make([
            'status' => $status,
            'page' => $page,
            'per_page' => $perPage,
        ], [
            'status' => ['required', 'string', 'in:all,pending,approved,rejected,cancelled'],
            'page' => ['required', 'integer', 'min:1'],
            'per_page' => ['required', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $requestId = (string) Str::uuid();

        return $this->send(
            method: 'GET',
            path: '/approval/bookings',
            requestId: $requestId,
            query: [
                'requestID' => $requestId,
                'status' => $filters['status'],
                'page' => $filters['page'],
                'per_page' => $filters['per_page'],
            ],
            listResponse: true,
        );
    }

    /** Send a decision request without loading or changing any Eloquent model. */
    public function decide(int $bookingId, string $decision): array
    {
        if ($bookingId < 1) {
            throw ValidationException::withMessages(['booking' => 'A valid booking ID is required.']);
        }

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages(['decision' => 'Decision must be approved or rejected.']);
        }

        $requestId = (string) Str::uuid();

        return $this->send(
            method: 'PATCH',
            path: '/bookings/'.$bookingId.'/decision',
            requestId: $requestId,
            query: ['requestID' => $requestId],
            body: ['requestID' => $requestId, 'decision' => $decision],
        );
    }

    /** @param array<string, scalar|null> $query
     *  @param array<string, scalar|null>|null $body
     */
    private function send(
        string $method,
        string $path,
        string $requestId,
        array $query = [],
        ?array $body = null,
        bool $listResponse = false,
    ): array {
        $url = $this->apiBaseUrl().$path;

        try {
            $request = Http::acceptJson()
                ->withToken($this->approvalToken())
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->withoutRedirecting();

            $response = $method === 'GET'
                ? $request->get($url, $query)
                : $request->patch($query ? $url.'?'.http_build_query($query) : $url, $body ?? []);
        } catch (ConnectionException) {
            $this->fail('Booking Management could not be reached. Please try again.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            $this->fail('Booking Management did not authorize the Approval service.');
        }

        if ($response->status() === 422) {
            $this->fail('Booking Management rejected the request. Check the booking and filter values.');
        }

        if ($response->serverError()) {
            $this->fail('Booking Management is temporarily unavailable. Please try again.');
        }

        if (!$response->successful()) {
            $this->fail('Booking Management could not process the request.');
        }

        $payload = $response->json();
        if (!is_array($payload)
            || ($payload['status'] ?? null) !== 'S'
            || !is_string($payload['timeStamp'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $payload['timeStamp'])
            || ($payload['requestID'] ?? null) !== $requestId
            || !is_string($payload['message'] ?? null)
            || !array_key_exists('data', $payload)
            || ($listResponse && !is_array($payload['data']))
            || (!$listResponse && $payload['data'] !== null && !is_array($payload['data']))) {
            $this->fail('Booking Management returned an invalid response.');
        }

        return $payload;
    }

    /** Use the local Booking API unless a separately hosted endpoint is configured. */
    private function apiBaseUrl(): string
    {
        $endpoint = config('user_management.booking_endpoint')
            ?: rtrim((string) config('app.url'), '/').'/api/bookings';
        $parts = is_string($endpoint) ? parse_url($endpoint) : false;

        if (!is_array($parts)
            || !in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            $this->fail('The Booking API endpoint is not configured correctly.');
        }

        if (app()->environment('production') && $parts['scheme'] !== 'https') {
            $this->fail('The Booking API must use HTTPS in production.');
        }

        $path = rtrim($parts['path'] ?? '', '/');
        if (!str_ends_with($path, '/bookings')) {
            $this->fail('BOOKING_API_ENDPOINT must point to the /api/bookings endpoint.');
        }

        $apiPath = substr($path, 0, -strlen('/bookings'));
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $parts['scheme'].'://'.$parts['host'].$port.rtrim($apiPath, '/');
    }

    /** Ensure the configured raw token identifies this module, not Booking. */
    private function approvalToken(): string
    {
        $token = config('user_management.approval_token');
        $approvalHash = config('user_management.user_api_clients.approval');

        if (!is_string($token) || $token === '') {
            $this->fail('The Approval API token is not configured.');
        }

        if (!is_string($approvalHash) || !preg_match('/^[a-f0-9]{64}$/', $approvalHash)) {
            $this->fail('The Approval service token hash is not configured correctly.');
        }

        if (!hash_equals($approvalHash, hash('sha256', $token))) {
            $this->fail('The configured Approval API token does not match the Approval service hash.');
        }

        foreach (['facility', 'booking'] as $otherModule) {
            $otherHash = config('user_management.user_api_clients.'.$otherModule);
            if (is_string($otherHash)
                && preg_match('/^[a-f0-9]{64}$/', $otherHash)
                && hash_equals($otherHash, hash('sha256', $token))) {
                $this->fail('The configured API token is shared with another module.');
            }
        }

        return $token;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}
