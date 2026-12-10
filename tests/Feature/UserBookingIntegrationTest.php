<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use App\Support\UserBookingProof;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserBookingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $credential = str_repeat('test-booking-history-token-', 2);

        config([
            'user_management.user_booking_token' => $credential,
            'user_management.user_api_clients.user' => hash('sha256', $credential),
        ]);
    }

    private function bookingFor(User $user): Booking
    {
        // Reuse the facility if it already exists.
        $facility = Facility::firstOrCreate(
            ['name' => 'Integration Room'],
            [
                'type' => 'Meeting room',
                'capacity' => 6,
                'location' => 'Test campus',
                'is_active' => true,
                'unit_count' => 1,
            ]
        );

        // Purpose is required by the bookings table.
        return Booking::create([
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'unit_number' => 1,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'pending',
            'purpose' => 'API integration testing',
        ]);
    }

    private function signedQuery(User $user): array
    {
        $requestId = (string) Str::uuid();
        $issuedAt = time();
        $token = config('user_management.user_booking_token');

        return [
            'userId' => $user->id,
            'requestID' => $requestId,
            'issuedAt' => $issuedAt,
            'userProof' => UserBookingProof::sign(
                $user->id,
                $requestId,
                $issuedAt,
                $token
            ),
        ];
    }

    public function test_booking_api_accepts_signed_user_identity_and_rejects_substitution_and_replay(): void
    {
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);

        $bookingA = $this->bookingFor($studentA);
        $bookingB = $this->bookingFor($studentB);

        $headers = [
            'Authorization' => 'Bearer ' . config('user_management.user_booking_token'),
        ];

        $query = $this->signedQuery($studentA);
        $url = '/api/bookings?' . http_build_query($query);

        // Request without authentication must fail.
        $this->getJson(
            '/api/bookings?' . http_build_query($this->signedQuery($studentA))
        )->assertUnauthorized();

        // Valid request can retrieve only Student A's booking.
        $this->getJson(
            '/api/bookings?' . http_build_query($query + ['unused' => 'x']),
            $headers
        )
            ->assertOk()
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('data.0.bookingId', $bookingA->id)
            ->assertJsonPath('data.0.assignedUnitLabel', 'Room 1')
            ->assertJsonMissing(['bookingId' => $bookingB->id]);

        // The same signed request cannot be replayed.
        $this->getJson($url, $headers)->assertForbidden();

        // Student A's proof cannot be used to retrieve Student B's data.
        $forged = $this->signedQuery($studentA);
        $forged['userId'] = $studentB->id;

        $this->getJson(
            '/api/bookings?' . http_build_query($forged),
            $headers
        )->assertForbidden();

        // Expired proof must be rejected.
        $expired = $this->signedQuery($studentA);
        $expired['issuedAt'] -= 180;

        $expired['userProof'] = UserBookingProof::sign(
            $studentA->id,
            $expired['requestID'],
            $expired['issuedAt'],
            config('user_management.user_booking_token')
        );

        $this->getJson(
            '/api/bookings?' . http_build_query($expired),
            $headers
        )->assertForbidden();
    }

    public function test_my_bookings_uses_authenticated_user_id_in_http_request_and_renders_data(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);

        Http::fake(fn ($request) => Http::response([
            'status' => 'S',
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'],
            'data' => [[
                'bookingId' => 42,
                'userId' => $user->id,
                'facilityName' => 'API Facility Room',
                'assignedUnitLabel' => 'Room 2',
                'startTime' => now()
                    ->addDay()
                    ->setTimezone('Asia/Kuala_Lumpur')
                    ->toIso8601String(),
                'endTime' => now()
                    ->addDay()
                    ->addHour()
                    ->setTimezone('Asia/Kuala_Lumpur')
                    ->toIso8601String(),
                'bookingStatus' => 'pending',
            ]],
        ]));

        $this->actingAs($user)
            ->get('/my-bookings?userId=' . $other->id)
            ->assertOk()
            ->assertSee('API Facility Room')
            ->assertSee('Room 2')
            ->assertSee('#42')
            ->assertSee('>Cancel</button>', false);

        Http::assertSent(fn ($request) =>
            (int) $request['userId'] === $user->id
            && $request->hasHeader(
                'Authorization',
                'Bearer ' . config('user_management.user_booking_token')
            )
        );
    }

    public function test_outage_is_not_reported_as_empty_history(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        Http::fake(fn ($request) =>
            Http::response(['status' => 'E'], 503)
        );

        $this->actingAs($user)
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee('Booking history is temporarily unavailable.')
            ->assertDontSee('No bookings yet');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('—');
    }

    public function test_past_approved_rejected_and_cancelled_bookings_remain_visible(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $records = [];
        foreach (['approved', 'rejected', 'cancelled'] as $index => $status) {
            $start = now()->subDays($index + 2)->setTimezone('Asia/Kuala_Lumpur');
            $records[] = [
                'bookingId' => 100 + $index,
                'userId' => $user->id,
                'facilityName' => 'Historical Room '.$status,
                'assignedUnitLabel' => 'Room '.($index + 1),
                'startTime' => $start->toIso8601String(),
                'endTime' => $start->copy()->addHour()->toIso8601String(),
                'bookingStatus' => $status,
            ];
        }
        Http::fake(fn ($request) => Http::response([
            'status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'], 'data' => $records,
        ]));

        $page = $this->actingAs($user)->get('/my-bookings')->assertOk();
        foreach (['approved', 'rejected', 'cancelled'] as $index => $status) {
            $page->assertSee('Historical Room '.$status)->assertSee('#'.(100 + $index));
        }
        $page->assertDontSee('>Cancel</button>', false);
        $this->get('/my-bookings?status=rejected')->assertOk()
            ->assertSee('Historical Room rejected')->assertDontSee('Historical Room approved');
    }

    public function test_valid_empty_api_result_displays_no_bookings(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        Http::fake(fn ($request) => Http::response([
            'status' => 'S',
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'],
            'data' => [],
        ]));

        $this->actingAs($user)
            ->get('/my-bookings')
            ->assertOk()
            ->assertSee('No bookings yet')
            ->assertDontSee('Booking history is temporarily unavailable.');
    }
}
