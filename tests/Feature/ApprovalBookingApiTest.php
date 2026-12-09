<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApprovalBookingApiTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVAL_TOKEN = 'approval-api-test-token';
    private const BOOKING_TOKEN = 'booking-api-test-token';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'user_management.user_api_clients.approval' => hash('sha256', self::APPROVAL_TOKEN),
            'user_management.user_api_clients.booking' => hash('sha256', self::BOOKING_TOKEN),
        ]);
    }

    public function test_admin_booking_list_returns_the_shared_envelope_and_required_fields(): void
    {
        $user = User::factory()->create([
            'name' => 'Aisha Requester',
            'university_id' => 'U123456',
        ]);
        $facility = $this->createFacility();
        $booking = $this->createBooking($user, $facility);
        $requestId = (string) Str::uuid();

        $this->getJson($this->listUrl($requestId), $this->approvalHeaders())
            ->assertOk()
            ->assertJsonStructure([
                'status', 'timeStamp', 'requestID', 'message',
                'data' => [
                    'records' => [[
                        'bookingId', 'userId', 'requesterName', 'universityId', 'facilityName',
                        'unitLabel', 'unitNumber', 'purpose', 'startTime', 'endTime', 'bookingStatus',
                    ]],
                    'page', 'per_page', 'total',
                ],
            ])
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('requestID', $requestId)
            ->assertJsonPath('data.records.0.bookingId', $booking->id)
            ->assertJsonPath('data.records.0.userId', $user->id)
            ->assertJsonPath('data.records.0.requesterName', 'Aisha Requester')
            ->assertJsonPath('data.records.0.universityId', 'U123456')
            ->assertJsonPath('data.records.0.facilityName', 'Test Sports Hall')
            ->assertJsonPath('data.records.0.unitLabel', $booking->assignedUnitLabel())
            ->assertJsonPath('data.records.0.unitLabel', 'Court 3')
            ->assertJsonPath('data.records.0.unitNumber', 3)
            ->assertJsonPath('data.records.0.purpose', 'Study group')
            ->assertJsonPath('data.records.0.bookingStatus', 'pending')
            ->assertJsonPath('data.page', 1)
            ->assertJsonPath('data.per_page', 15)
            ->assertJsonPath('data.total', 1);
    }

    public function test_approval_list_all_includes_cancelled_and_status_filters_match(): void
    {
        $user = User::factory()->create();
        $facility = $this->createFacility();
        $pending = $this->createBooking($user, $facility, 'pending');
        $approved = $this->createBooking($user, $facility, 'approved');
        $rejected = $this->createBooking($user, $facility, 'rejected');
        $cancelled = $this->createBooking($user, $facility, 'cancelled');
        $requestId = (string) Str::uuid();

        $this->getJson($this->listUrl($requestId), $this->approvalHeaders())
            ->assertOk()
            ->assertJsonPath('data.total', 4)
            ->assertJsonCount(4, 'data.records')
            ->assertJsonFragment(['bookingId' => $cancelled->id, 'bookingStatus' => 'cancelled']);

        foreach ([
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
        ] as $status => $booking) {
            $this->getJson($this->listUrl((string) Str::uuid(), ['status' => $status]), $this->approvalHeaders())
                ->assertOk()
                ->assertJsonPath('data.total', 1)
                ->assertJsonPath('data.records.0.bookingId', $booking->id)
                ->assertJsonPath('data.records.0.bookingStatus', $status);
        }
    }

    public function test_admin_booking_list_paginates_with_requested_page_size(): void
    {
        $user = User::factory()->create();
        $facility = $this->createFacility();
        for ($number = 0; $number < 16; $number++) {
            $this->createBooking($user, $facility);
        }

        $this->getJson($this->listUrl((string) Str::uuid(), ['page' => 2, 'per_page' => 10]), $this->approvalHeaders())
            ->assertOk()
            ->assertJsonPath('data.page', 2)
            ->assertJsonPath('data.per_page', 10)
            ->assertJsonPath('data.total', 16)
            ->assertJsonCount(6, 'data.records');
    }

    public function test_admin_booking_list_requires_the_approval_service_token(): void
    {
        $url = $this->listUrl((string) Str::uuid());

        $this->getJson($url)
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');

        $this->getJson($url, ['Authorization' => 'Bearer invalid-token'])
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');

        $this->getJson($url, ['Authorization' => 'Bearer '.self::BOOKING_TOKEN])
            ->assertForbidden()
            ->assertJsonPath('status', 'F');
    }

    public function test_admin_booking_list_rejects_missing_invalid_request_id_and_invalid_status(): void
    {
        $this->getJson('/api/approval/bookings', $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $this->getJson('/api/approval/bookings?requestID=bad', $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $this->getJson($this->listUrl((string) Str::uuid(), ['status' => 'cancelled']), $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');
    }

    public function test_approval_api_can_approve_a_pending_booking_without_creating_a_notification(): void
    {
        $booking = $this->createBooking();
        $requestId = (string) Str::uuid();

        $this->patchJson($this->decisionUrl($booking->id, $requestId), [
            'requestID' => $requestId,
            'decision' => 'approved',
        ], $this->approvalHeaders())
            ->assertOk()
            ->assertJsonStructure(['status', 'timeStamp', 'requestID', 'message', 'data' => ['bookingId', 'userId', 'bookingStatus']])
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('requestID', $requestId)
            ->assertJsonPath('data.bookingId', $booking->id)
            ->assertJsonPath('data.userId', $booking->user_id)
            ->assertJsonPath('data.bookingStatus', 'approved');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'approved']);
        $this->assertDatabaseMissing('booking_notifications', ['booking_id' => $booking->id]);
    }

    public function test_approval_api_can_reject_a_pending_booking(): void
    {
        $booking = $this->createBooking();
        $requestId = (string) Str::uuid();

        $this->patchJson($this->decisionUrl($booking->id, $requestId), [
            'requestID' => $requestId,
            'decision' => 'rejected',
        ], $this->approvalHeaders())
            ->assertOk()
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('data.bookingId', $booking->id)
            ->assertJsonPath('data.userId', $booking->user_id)
            ->assertJsonPath('data.bookingStatus', 'rejected');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'rejected']);
    }

    public function test_decision_rejects_invalid_values_missing_body_id_and_mismatched_request_ids(): void
    {
        $booking = $this->createBooking();
        $queryId = (string) Str::uuid();

        $this->patchJson($this->decisionUrl($booking->id, $queryId), [
            'requestID' => $queryId,
            'decision' => 'cancelled',
        ], $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $this->patchJson($this->decisionUrl($booking->id, (string) Str::uuid()), [
            'decision' => 'approved',
        ], $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $bodyId = (string) Str::uuid();
        $this->patchJson($this->decisionUrl($booking->id, $queryId), [
            'requestID' => $bodyId,
            'decision' => 'approved',
        ], $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_decision_rejects_non_pending_and_missing_bookings(): void
    {
        $approved = $this->createBooking(status: 'approved');
        $requestId = (string) Str::uuid();

        $this->patchJson($this->decisionUrl($approved->id, $requestId), [
            'requestID' => $requestId,
            'decision' => 'rejected',
        ], $this->approvalHeaders())
            ->assertUnprocessable()
            ->assertJsonPath('status', 'F');

        $this->assertDatabaseHas('bookings', ['id' => $approved->id, 'status' => 'approved']);

        $missingId = $approved->id + 1000;
        $missingRequestId = (string) Str::uuid();
        $this->patchJson($this->decisionUrl($missingId, $missingRequestId), [
            'requestID' => $missingRequestId,
            'decision' => 'approved',
        ], $this->approvalHeaders())
            ->assertNotFound()
            ->assertJsonPath('status', 'F');
    }

    private function createFacility(): Facility
    {
        return Facility::create([
            'name' => 'Test Sports Hall',
            'type' => 'Sports facility',
            'sport_type' => 'Badminton',
            'capacity' => 20,
            'unit_count' => 4,
            'location' => 'Block A',
            'description' => 'Feature test facility',
            'is_active' => true,
        ]);
    }

    private function createBooking(?User $user = null, ?Facility $facility = null, string $status = 'pending'): Booking
    {
        $user ??= User::factory()->create();
        $facility ??= $this->createFacility();
        $start = now()->addDays(2)->startOfHour();

        return Booking::create([
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'unit_number' => 3,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'purpose' => 'Study group',
            'status' => $status,
        ]);
    }

    private function listUrl(string $requestId, array $filters = []): string
    {
        return '/api/approval/bookings?'.http_build_query(['requestID' => $requestId] + $filters);
    }

    private function decisionUrl(int $bookingId, string $requestId): string
    {
        return '/api/bookings/'.$bookingId.'/decision?'.http_build_query(['requestID' => $requestId]);
    }

    private function approvalHeaders(): array
    {
        return ['Authorization' => 'Bearer '.self::APPROVAL_TOKEN];
    }
}
