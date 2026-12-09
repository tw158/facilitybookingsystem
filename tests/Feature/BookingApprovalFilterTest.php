<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingApprovalFilterTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVAL_TOKEN = 'approval-filter-test-token';
    private const API_ENDPOINT = 'https://booking.example.test/api/bookings';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'user_management.booking_endpoint' => self::API_ENDPOINT,
            'user_management.approval_token' => self::APPROVAL_TOKEN,
            'user_management.user_api_clients.approval' => hash('sha256', self::APPROVAL_TOKEN),
        ]);

        Http::fake(function (HttpRequest $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $filters);
            $query = Booking::with(['user', 'facility'])->orderByDesc('created_at');
            if (($filters['status'] ?? 'all') !== 'all') {
                $query->where('status', $filters['status']);
            }

            $page = $query->paginate(
                (int) ($filters['per_page'] ?? 15),
                ['*'],
                'page',
                (int) ($filters['page'] ?? 1),
            );
            $records = $page->getCollection()->map(static fn (Booking $booking): array => [
                'bookingId' => (int) $booking->id,
                'userId' => (int) $booking->user_id,
                'requesterName' => $booking->user?->name ?? 'User #'.$booking->user_id,
                'universityId' => $booking->user?->university_id,
                'facilityName' => $booking->facility?->name ?? 'Facility #'.$booking->facility_id,
                'unitLabel' => $booking->assignedUnitLabel(),
                'unitNumber' => (int) $booking->unit_number,
                'purpose' => $booking->purpose,
                'startTime' => $booking->starts_at->format('Y-m-d H:i:s'),
                'endTime' => $booking->ends_at->format('Y-m-d H:i:s'),
                'bookingStatus' => $booking->status,
            ])->all();

            return Http::response([
                'status' => 'S',
                'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $filters['requestID'] ?? null,
                'message' => 'Bookings retrieved.',
                'data' => [
                    'records' => $records,
                    'page' => $page->currentPage(),
                    'per_page' => $page->perPage(),
                    'total' => $page->total(),
                ],
            ]);
        });
    }

    public function test_all_is_the_default_and_includes_every_booking_status(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();

        foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status) {
            $this->createBooking($owner, $status, 'Purpose '.$status);
        }

        $this->actingAs($administrator)->get('/admin/bookings')
            ->assertOk()
            ->assertSee('value="all" selected', false)
            ->assertSee('Purpose pending')
            ->assertSee('Purpose approved')
            ->assertSee('Purpose rejected')
            ->assertSee('Purpose cancelled');

        Http::assertSent(function (HttpRequest $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/api/approval/bookings'
                && $request->hasHeader('Authorization', 'Bearer '.self::APPROVAL_TOKEN)
                && ($query['status'] ?? null) === 'all'
                && ($query['per_page'] ?? null) === '15'
                && Str::isUuid($query['requestID'] ?? '');
        });

        $this->get('/admin/bookings?status=all')
            ->assertOk()
            ->assertSee('Purpose cancelled');
    }

    public function test_each_available_status_filter_shows_only_matching_bookings(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();

        foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status) {
            $this->createBooking($owner, $status, 'Purpose '.$status);
        }

        $this->actingAs($administrator);

        foreach (['pending', 'approved', 'rejected', 'cancelled'] as $status) {
            $response = $this->get('/admin/bookings?status='.$status)
                ->assertOk()
                ->assertSee('value="'.$status.'" selected', false)
                ->assertSee('Purpose '.$status);

            foreach (['pending', 'approved', 'rejected', 'cancelled'] as $otherStatus) {
                if ($otherStatus !== $status) {
                    $response->assertDontSee('Purpose '.$otherStatus);
                }
            }
        }
    }

    public function test_pagination_links_keep_the_selected_status_filter(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();

        for ($number = 1; $number <= 16; $number++) {
            $this->createBooking($owner, 'pending', 'Pending request '.$number);
            $this->createBooking($owner, 'cancelled', 'Cancelled request '.$number);
        }
        $this->createBooking($owner, 'approved', 'Approved request');

        $this->actingAs($administrator)->get('/admin/bookings?status=pending')
            ->assertOk()
            ->assertSee('status=pending', false)
            ->assertSee('page=2', false)
            ->assertDontSee('Approved request');

        $this->get('/admin/bookings?status=cancelled')
            ->assertOk()
            ->assertSee('value="cancelled" selected', false)
            ->assertSee('status=cancelled', false)
            ->assertSee('page=2', false)
            ->assertDontSee('Pending request');
    }

    public function test_empty_filtered_result_is_a_valid_booking_list(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $this->createBooking($owner, 'approved', 'Approved only');

        $this->actingAs($administrator)->get('/admin/bookings?status=pending')
            ->assertOk()
            ->assertSee('0 records')
            ->assertSee('No bookings found.');
    }

    public function test_unknown_status_filter_is_rejected(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->get('/admin/bookings?status=unknown')
            ->assertSessionHasErrors('status');

        Http::assertNothingSent();
    }

    public function test_booking_api_failure_shows_an_error_instead_of_using_local_booking_data(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $this->createBooking($owner, 'pending', 'Local-only booking must not appear');
        Http::swap(new HttpFactory());
        Http::fake(fn () => Http::response([], 503));

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->get('/admin/bookings')
            ->assertRedirect('/admin/bookings')
            ->assertSessionHasErrors('booking');

        Http::assertSentCount(1);
    }

    public function test_existing_admin_authorization_and_login_redirect_are_preserved(): void
    {
        $this->get('/admin/bookings')->assertRedirect('/login');

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get('/admin/bookings')->assertForbidden();
        $this->patch('/admin/bookings/1', ['status' => 'approved'])->assertForbidden();

        Http::assertNothingSent();
    }

    private function createBooking(User $owner, string $status, string $purpose): Booking
    {
        return Booking::create([
            'user_id' => $owner->id,
            'facility_id' => 1,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'purpose' => $purpose,
            'status' => $status,
        ]);
    }
}
