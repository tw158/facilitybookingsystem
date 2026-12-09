<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use RefreshDatabase;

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
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $administrator = User::factory()->create(['role' => 'admin']);

        $studentNotification = $this->createNotification($student, 'Student unread');
        $this->createNotification($student, 'Student read', now()->subMinute()->toDateTimeString());
        $this->createNotification($lecturer, 'Lecturer unread one');
        $this->createNotification($lecturer, 'Lecturer unread two');

        $this->actingAs($student)->get('/dashboard')
            ->assertOk()
            ->assertSee('topbar-notifications', false)
            ->assertSee('aria-label="Notifications, 1 unread"', false);

        $this->get('/notifications')
            ->assertOk()
            ->assertSee('aria-label="Notifications, 1 unread"', false)
            ->assertSee('Student unread')
            ->assertSee('Student read')
            ->assertDontSee('Lecturer unread');

        $this->actingAs($lecturer)->get('/notifications')
            ->assertOk()
            ->assertSee('aria-label="Notifications, 2 unread"', false)
            ->assertSee('Lecturer unread one')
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

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->patch('/admin/bookings/'.$approvedBooking->id, ['status' => 'approved'])
            ->assertRedirect();

        $this->from('/admin/bookings')
            ->patch('/admin/bookings/'.$rejectedBooking->id, ['status' => 'rejected'])
            ->assertRedirect();

        $this->assertDatabaseHas('bookings', ['id' => $approvedBooking->id, 'status' => 'approved']);
        $this->assertDatabaseHas('bookings', ['id' => $rejectedBooking->id, 'status' => 'rejected']);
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
