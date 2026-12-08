<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use App\Services\BookingFacade;
use App\Services\FacilityBookingClient;
use App\Services\UserApiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** AI-assisted Booking Management regression tests; pending Soo's review. */
class BookingFacadeTest extends TestCase
{
    use RefreshDatabase;

    private function facility(array $changes = []): Facility
    {
        return Facility::create(array_replace([
            'name' => 'Test court', 'type' => 'Sports facility', 'sport_type' => 'Badminton',
            'capacity' => 8, 'unit_count' => 2, 'location' => 'Sports centre',
            'description' => 'Test facility', 'is_active' => true,
        ], $changes));
    }

    private function bookingData(Facility $facility, int $unit = 1): array
    {
        $start = now()->addDays(3)->startOfHour();
        return [
            'facility_id' => $facility->id, 'unit_number' => $unit,
            'starts_at' => $start->toIso8601String(),
            'ends_at' => $start->copy()->addHour()->toIso8601String(),
            'purpose' => 'Practice',
        ];
    }

    private function fakeApis(User $user, ?callable $override = null, ?array &$calls = null): void
    {
        Http::fake(function ($request) use ($user, $override, &$calls) {
            $endpoint = str_contains($request->url(), '/api/users/') ? 'user'
                : (str_contains($request->url(), '/availability') ? 'availability' : 'facility');
            $calls[] = $endpoint;
            if ($override && ($response = $override($endpoint, $request)) !== null) {
                return $response;
            }
            $data = match ($endpoint) {
                'user' => ['userId' => $user->id, 'universityId' => $user->university_id,
                    'userName' => $user->name, 'role' => $user->role,
                    'accountStatus' => $user->status],
                'facility' => [],
                default => [],
            };
            if ($endpoint !== 'user') {
                preg_match('~/api/facilities/(\d+)~', $request->url(), $match);
                $id = (int) ($match[1] ?? 0);
                $data = $endpoint === 'availability'
                    ? ['facilityId' => $id, 'available' => true, 'reason' => 'Available']
                    : ['facilityId' => $id, 'active' => true, 'unitCount' => 2,
                        'requiresUnitSelection' => true];
            }
            return Http::response(['status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $request['requestID'], 'message' => 'Verified.', 'data' => $data]);
        });
    }

    public function test_student_and_lecturer_submit_through_facade_with_user_first(): void
    {
        $facility = $this->facility();
        foreach (['student', 'lecturer'] as $unit => $role) {
            $user = User::factory()->create(['role' => $role]);
            $calls = [];
            Http::swap(new \Illuminate\Http\Client\Factory());
            $this->fakeApis($user, null, $calls);
            $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility, $unit + 1))
                ->assertSessionHasNoErrors()->assertRedirect(route('bookings.mine'));
            $this->assertSame(['user', 'facility', 'availability'], $calls);
            $this->assertDatabaseHas('bookings', ['user_id' => $user->id,
                'facility_id' => $facility->id, 'unit_number' => $unit + 1, 'status' => 'pending']);
            Http::assertSent(fn ($request) => str_contains($request->url(), '/api/users/'.$user->id)
                && Str::isUuid($request['requestID'])
                && $request->hasHeader('Authorization', 'Bearer '.FacilityBookingClient::localToken('booking')));
        }
    }

    public function test_controller_delegates_submission_to_booking_facade(): void
    {
        $user = User::factory()->create();
        $facility = $this->facility();
        $mock = \Mockery::mock(BookingFacade::class);
        $mock->shouldReceive('submitBooking')->once()
            ->withArgs(fn ($requester, $data) => $requester->is($user)
                && $data['facility_id'] === $facility->id)
            ->andReturn(new Booking());
        $this->app->instance(BookingFacade::class, $mock);
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility))
            ->assertSessionHasNoErrors()->assertRedirect(route('bookings.mine'));
    }

    public function test_user_api_rejects_invalid_responses_and_never_creates_a_booking(): void
    {
        $facility = $this->facility();
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach (['inactive', 'admin', 'wrong-user', 'wrong-request', 'malformed', 'unauthorized', 'unavailable', 'timeout'] as $case) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            $calls = [];
            $this->fakeApis($user, function ($endpoint, $request) use ($case, $other) {
                if ($endpoint !== 'user') return null;
                if ($case === 'timeout') throw new ConnectionException('Internal connection detail');
                if ($case === 'unauthorized') return Http::response([], 401);
                if ($case === 'unavailable') return Http::response([], 503);
                if ($case === 'malformed') return Http::response(['status' => 'S'], 200);
                return Http::response([
                    'status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                    'requestID' => $case === 'wrong-request' ? (string) Str::uuid() : $request['requestID'],
                    'message' => 'User found.',
                    'data' => ['userId' => $case === 'wrong-user' ? $other->id : (int) basename(parse_url($request->url(), PHP_URL_PATH)),
                        'role' => $case === 'admin' ? 'admin' : 'student',
                        'accountStatus' => $case === 'inactive' ? 'inactive' : 'active'],
                ]);
            }, $calls);
            $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility))
                ->assertSessionHasErrors('booking');
            $this->assertSame(['user'], $calls);
            $this->assertDatabaseCount('bookings', 0);
        }
    }

    public function test_facility_api_failure_stops_before_transaction(): void
    {
        $facility = $this->facility();
        $user = User::factory()->create();
        $calls = [];
        $this->fakeApis($user, fn ($endpoint) => $endpoint === 'facility'
            ? Http::response([], 503) : null, $calls);
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility))
            ->assertSessionHasErrors('facility_id');
        $this->assertSame(['user', 'facility'], $calls);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_final_local_conflict_rejects_booking_after_successful_api_preflight(): void
    {
        $facility = $this->facility();
        $user = User::factory()->create();
        $data = $this->bookingData($facility);
        Booking::create($data + ['user_id' => $user->id, 'status' => 'pending']);
        $calls = [];
        $this->fakeApis($user, null, $calls);
        $this->actingAs($user)->post(route('bookings.store'), $data)
            ->assertSessionHasErrors('starts_at');
        $this->assertSame(['user', 'facility', 'availability'], $calls);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_final_local_account_check_rejects_account_disabled_after_api_preflight(): void
    {
        $facility = $this->facility();
        $user = User::factory()->create();
        $calls = [];
        $this->fakeApis($user, function ($endpoint) use ($user) {
            if ($endpoint === 'availability') {
                User::whereKey($user->id)->update(['status' => 'inactive']);
            }
            return null;
        }, $calls);
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility))
            ->assertSessionHasErrors('booking');
        $this->assertSame(['user', 'facility', 'availability'], $calls);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_unavailable_facility_unit_stops_before_transaction(): void
    {
        $facility = $this->facility();
        $user = User::factory()->create();
        $calls = [];
        $this->fakeApis($user, fn ($endpoint, $request) => $endpoint === 'availability'
            ? Http::response(['status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $request['requestID'], 'message' => 'Unavailable.',
                'data' => ['facilityId' => $facility->id, 'available' => false,
                    'reason' => 'Court closed for maintenance.']]) : null, $calls);
        $this->actingAs($user)->post(route('bookings.store'), $this->bookingData($facility))
            ->assertSessionHasErrors('facility_id');
        $this->assertSame(['user', 'facility', 'availability'], $calls);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_user_client_uses_only_authenticated_user_identity(): void
    {
        $user = User::factory()->create();
        $calls = [];
        $this->fakeApis($user, null, $calls);
        app(UserApiClient::class)->verifyRequester($user);
        $this->assertSame(['user'], $calls);
        Http::assertSentCount(1);
    }
}
