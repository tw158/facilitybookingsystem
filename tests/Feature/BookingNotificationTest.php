<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const APPROVAL_TOKEN = 'approval-notification-test-token';
    private const API_ENDPOINT = 'https://booking.example.test/api/bookings';

    public function test_members_see_their_own_unread_count_and_administrators_are_excluded(): void
    {
        $credential = str_repeat('test-notification-booking-history-', 2);
        config(['user_management.user_booking_token' => $credential,
            'user_management.user_api_clients.user' => hash('sha256', $credential)]);
        Http::fake(fn ($request) => Http::response([
            'status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'], 'data' => [],
        ]));
        $student = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $administrator = User::factory()->create(['role' => 'admin']);

        $studentNotification = $this->createNotification($student, 'Student unread');
        $this->createNotification($student, 'Student read', now()->subMinute()->toDateTimeString());
        $this->createNotification($otherStudent, 'Other student unread one');
        $this->createNotification($otherStudent, 'Other student unread two');

        $this->actingAs($student)->get('/dashboard')
            ->assertOk()
            ->assertSee('topbar-notifications', false)
            ->assertSee('aria-label="Notifications, 1 unread"', false);

        $this->get('/notifications')
            ->assertOk()
            ->assertSee('aria-label="Notifications, 1 unread"', false)
            ->assertSee('Student unread')
            ->assertSee('Student read')
            ->assertDontSee('Other student unread');

        $this->actingAs($otherStudent)->get('/notifications')
            ->assertOk()
            ->assertSee('aria-label="Notifications, 2 unread"', false)
            ->assertSee('Other student unread one')
            ->assertDontSee('Student unread');

        $this->actingAs($administrator)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Notifications');

        $this->get('/notifications')->assertForbidden();
        $this->patch('/notifications/'.$studentNotification->id.'/read')->assertForbidden();
        $this->assertNull($studentNotification->fresh()->read_at);
    }

    public function test_marking_own_notification_as_read_updates_read_at_and_badge(): void
    {
        $member = User::factory()->create();
        $notification = $this->createNotification($member, 'Please review this update');

        $this->actingAs($member)->get('/notifications')
            ->assertSee('aria-label="Notifications, 1 unread"', false)
            ->assertSee('Mark as Read');

        $this->patch('/notifications/'.$notification->id.'/read')
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->get('/notifications')
            ->assertOk()
            ->assertDontSee('aria-label="Notifications, 1 unread"', false)
            ->assertSee('Read')
            ->assertDontSee('Mark as Read');
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $member = User::factory()->create();
        $otherMember = User::factory()->create();
        $otherNotification = $this->createNotification($otherMember, 'Private update');

        $this->actingAs($member)
            ->patch('/notifications/'.$otherNotification->id.'/read')
            ->assertNotFound();

        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_existing_admin_approval_and_rejection_still_notify_the_booking_owner(): void
    {
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'admin']);
        $approvedBooking = $this->createBooking($owner);
        $rejectedBooking = $this->createBooking($owner);
        $this->configureBookingApi();
        $bookingOwners = [
            $approvedBooking->id => $owner->id,
            $rejectedBooking->id => $owner->id,
        ];
        Http::fake(function (HttpRequest $request) use ($bookingOwners) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            preg_match('~/api/bookings/(\d+)/decision$~', (string) parse_url($request->url(), PHP_URL_PATH), $matches);
            $bookingId = (int) ($matches[1] ?? 0);

            return Http::response([
                'status' => 'S',
                'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $query['requestID'] ?? null,
                'message' => 'Booking decision saved.',
                'data' => [
                    'bookingId' => $bookingId,
                    'userId' => $bookingOwners[$bookingId] ?? 0,
                    'bookingStatus' => $request['decision'],
                ],
            ]);
        });

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->patch('/admin/bookings/'.$approvedBooking->id, ['status' => 'approved'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHas('success', 'Booking decision saved and notification created.');

        $this->from('/admin/bookings')
            ->patch('/admin/bookings/'.$rejectedBooking->id, ['status' => 'rejected'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHas('success', 'Booking decision saved and notification created.');

        // The Approval controller delegates status updates to the API; it only writes its own notifications.
        $this->assertDatabaseHas('bookings', ['id' => $approvedBooking->id, 'status' => 'pending']);
        $this->assertDatabaseHas('bookings', ['id' => $rejectedBooking->id, 'status' => 'pending']);
        $this->assertDatabaseHas('booking_notifications', [
            'user_id' => $owner->id,
            'booking_id' => $approvedBooking->id,
            'message' => "Your booking #{$approvedBooking->id} has been approved.",
        ]);
        $this->assertDatabaseHas('booking_notifications', [
            'user_id' => $owner->id,
            'booking_id' => $rejectedBooking->id,
            'message' => "Your booking #{$rejectedBooking->id} has been rejected.",
        ]);
        Http::assertSentCount(2);
    }

    public function test_booking_api_failure_does_not_create_an_approval_notification(): void
    {
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'admin']);
        $booking = $this->createBooking($owner);
        $this->configureBookingApi();
        Http::fake(fn () => Http::response([], 503));

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->patch('/admin/bookings/'.$booking->id, ['status' => 'approved'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('booking_notifications', ['booking_id' => $booking->id]);
    }

    public function test_unconfirmed_success_response_does_not_create_a_notification(): void
    {
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'admin']);
        $booking = $this->createBooking($owner);
        $this->configureBookingApi();
        Http::fake(function (HttpRequest $request) use ($booking, $owner) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return Http::response([
                'status' => 'S',
                'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $query['requestID'] ?? null,
                'message' => 'Booking decision saved.',
                'data' => [
                    'bookingId' => $booking->id,
                    'userId' => $owner->id,
                    'bookingStatus' => 'rejected',
                ],
            ]);
        });

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->patch('/admin/bookings/'.$booking->id, ['status' => 'approved'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseMissing('booking_notifications', ['booking_id' => $booking->id]);
    }

    public function test_unsuccessful_retry_does_not_duplicate_a_notification(): void
    {
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'admin']);
        $booking = $this->createBooking($owner);
        $this->configureBookingApi();
        $attempt = 0;
        Http::fake(function (HttpRequest $request) use ($booking, $owner, &$attempt) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $attempt++;
            $payload = [
                'status' => $attempt === 1 ? 'S' : 'F',
                'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                'requestID' => $query['requestID'] ?? null,
                'message' => $attempt === 1 ? 'Booking decision saved.' : 'Only pending bookings can be decided.',
                'data' => $attempt === 1 ? [
                    'bookingId' => $booking->id,
                    'userId' => $owner->id,
                    'bookingStatus' => 'approved',
                ] : null,
            ];

            return Http::response($payload, $attempt === 1 ? 200 : 422);
        });

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->patch('/admin/bookings/'.$booking->id, ['status' => 'approved'])
            ->assertRedirect('/admin/bookings');

        $this->from('/admin/bookings')
            ->patch('/admin/bookings/'.$booking->id, ['status' => 'approved'])
            ->assertRedirect('/admin/bookings')
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('booking_notifications', 1);
        $this->assertDatabaseHas('booking_notifications', [
            'user_id' => $owner->id,
            'booking_id' => $booking->id,
            'message' => "Your booking #{$booking->id} has been approved.",
        ]);
    }

    private function configureBookingApi(): void
    {
        config([
            'user_management.booking_endpoint' => self::API_ENDPOINT,
            'user_management.approval_token' => self::APPROVAL_TOKEN,
            'user_management.user_api_clients.approval' => hash('sha256', self::APPROVAL_TOKEN),
        ]);
    }

    private function createNotification(User $user, string $message, ?string $readAt = null): BookingNotification
    {
        $booking = $this->createBooking($user);

        return BookingNotification::create([
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'message' => $message,
            'read_at' => $readAt,
        ]);
    }

    private function createBooking(User $user): Booking
    {
        $facility = Facility::firstOrCreate(['name' => 'Notification Test Room'], [
            'type' => 'Discussion room',
            'capacity' => 8,
            'location' => 'Test campus',
        ]);

        return Booking::create([
            'user_id' => $user->id,
            'facility_id' => $facility->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'purpose' => 'Notification test booking',
            'status' => 'pending',
        ]);
    }
}
