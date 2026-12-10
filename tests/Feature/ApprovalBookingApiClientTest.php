<?php

namespace Tests\Feature;

use App\Commands\Approval\ApproveBookingCommand;
use App\Commands\Approval\RejectBookingCommand;
use App\Services\Approval\BookingApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApprovalBookingApiClientTest extends TestCase
{
    private const TOKEN = 'approval-fixture-token';
    private const BOOKING_TOKEN = 'booking-fixture-token';
    private const ENDPOINT = 'https://booking.example.test/api/bookings';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'user_management.booking_endpoint' => self::ENDPOINT,
            'user_management.approval_token' => self::TOKEN,
            'user_management.booking_token' => self::BOOKING_TOKEN,
            'user_management.user_api_clients.facility' => null,
            'user_management.user_api_clients.booking' => hash('sha256', self::BOOKING_TOKEN),
            'user_management.user_api_clients.approval' => hash('sha256', self::TOKEN),
        ]);
    }

    public function test_admin_booking_list_uses_the_contract_query_and_returns_the_envelope(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->successEnvelope(
            $this->requestId($request),
            ['records' => [['bookingId' => 41, 'bookingStatus' => 'pending']], 'page' => 2, 'per_page' => 15, 'total' => 16],
        )));

        $response = app(BookingApiClient::class)->getAdminBookings('pending', 2, 15);

        $this->assertSame('S', $response['status']);
        $this->assertSame(41, $response['data']['records'][0]['bookingId']);
        Http::assertSent(function (HttpRequest $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/api/approval/bookings'
                && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
                && ($query['status'] ?? null) === 'pending'
                && ($query['page'] ?? null) === '2'
                && ($query['per_page'] ?? null) === '15'
                && Str::isUuid($query['requestID'] ?? '');
        });
    }

    public function test_cancelled_status_is_accepted_and_sent_to_the_api(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->successEnvelope(
            $this->requestId($request),
            ['records' => [], 'page' => 1, 'per_page' => 15, 'total' => 0],
        )));

        $response = app(BookingApiClient::class)->getAdminBookings('cancelled');

        $this->assertSame('S', $response['status']);
        Http::assertSent(function (HttpRequest $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && ($query['status'] ?? null) === 'cancelled'
                && ($query['page'] ?? null) === '1'
                && ($query['per_page'] ?? null) === '15';
        });
    }

    public function test_approve_command_sends_an_approval_decision(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->successEnvelope(
            $this->requestId($request), ['bookingId' => 41, 'bookingStatus' => 'approved'],
        )));

        $response = app(ApproveBookingCommand::class)->handle(41);

        $this->assertSame('S', $response['status']);
        $this->assertDecisionRequest(41, 'approved');
    }

    public function test_reject_command_sends_a_rejection_decision(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->successEnvelope(
            $this->requestId($request), ['bookingId' => 52, 'bookingStatus' => 'rejected'],
        )));

        $response = app(RejectBookingCommand::class)->handle(52);

        $this->assertSame('S', $response['status']);
        $this->assertDecisionRequest(52, 'rejected');
    }

    public function test_api_validation_failure_is_reported_safely(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->failureEnvelope(
            $this->requestId($request), 'Invalid request.',
        ), 422));

        try {
            app(BookingApiClient::class)->getAdminBookings();
            $this->fail('Expected a validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Booking Management rejected the request. Check the booking and filter values.',
                $exception->errors()['booking'][0],
            );
        }
    }

    public function test_unauthorized_api_response_is_reported_safely(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->failureEnvelope(
            $this->requestId($request), 'Unauthorized.',
        ), 401));

        $this->expectException(ValidationException::class);
        app(BookingApiClient::class)->getAdminBookings();
    }

    public function test_server_error_is_reported_safely(): void
    {
        Http::fake(fn (HttpRequest $request) => Http::response($this->failureEnvelope(
            $this->requestId($request), 'Unavailable.',
        ), 503));

        $this->expectException(ValidationException::class);
        app(BookingApiClient::class)->getAdminBookings();
    }

    public function test_timeout_is_reported_safely(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out.'));

        $this->expectException(ValidationException::class);
        app(BookingApiClient::class)->getAdminBookings();
    }

    public function test_malformed_response_is_rejected(): void
    {
        Http::fake(fn () => Http::response([
            'status' => 'S',
            'timeStamp' => '2026-12-09 00:00:00',
            'message' => 'Bookings retrieved.',
            'data' => ['records' => []],
        ]));

        $this->expectException(ValidationException::class);
        app(BookingApiClient::class)->getAdminBookings();
    }

    public function test_invalid_decision_values_are_rejected_without_an_http_request(): void
    {
        Http::fake();

        $this->expectException(ValidationException::class);
        app(BookingApiClient::class)->decide(41, 'cancelled');
    }

    public function test_missing_approval_token_does_not_fall_back_to_booking_token(): void
    {
        config(['user_management.approval_token' => null]);
        Http::fake();

        try {
            app(BookingApiClient::class)->getAdminBookings();
            $this->fail('Expected a configuration validation exception.');
        } catch (ValidationException $exception) {
            $this->assertSame('The Approval API token is not configured.', $exception->errors()['booking'][0]);
        }

        Http::assertNothingSent();
    }

    public function test_local_endpoint_defaults_to_app_url_when_no_override_is_configured(): void
    {
        config(['user_management.booking_endpoint' => null,
            'app.url' => 'http://localhost/facilitybookingsystem/public']);
        Http::fake(fn (HttpRequest $request) => Http::response($this->successEnvelope(
            $this->requestId($request), ['records' => [], 'page' => 1, 'per_page' => 15, 'total' => 0],
        )));

        app(BookingApiClient::class)->getAdminBookings();

        Http::assertSent(fn (HttpRequest $request) => str_starts_with(
            $request->url(), 'http://localhost/facilitybookingsystem/public/api/approval/bookings?',
        ));
    }

    private function assertDecisionRequest(int $bookingId, string $decision): void
    {
        Http::assertSent(function (HttpRequest $request) use ($bookingId, $decision): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $queryRequestId = $query['requestID'] ?? null;
            $bodyRequestId = $request['requestID'] ?? null;

            return $request->method() === 'PATCH'
                && parse_url($request->url(), PHP_URL_PATH) === '/api/bookings/'.$bookingId.'/decision'
                && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
                && ($request['decision'] ?? null) === $decision
                && Str::isUuid($queryRequestId ?? '')
                && $queryRequestId === $bodyRequestId;
        });
    }

    private function requestId(HttpRequest $request): string
    {
        if ($request->method() === 'GET') {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            return (string) ($query['requestID'] ?? '');
        }

        return (string) ($request['requestID'] ?? '');
    }

    private function successEnvelope(string $requestId, array $data): array
    {
        return [
            'status' => 'S',
            'timeStamp' => '2026-12-09 00:00:00',
            'requestID' => $requestId,
            'message' => 'Request completed.',
            'data' => $data,
        ];
    }

    private function failureEnvelope(string $requestId, string $message): array
    {
        return [
            'status' => 'F',
            'timeStamp' => '2026-12-09 00:00:00',
            'requestID' => $requestId,
            'message' => $message,
            'data' => null,
        ];
    }
}
