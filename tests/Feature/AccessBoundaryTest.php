<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function facility(bool $active = true): Facility
    {
        return Facility::create([
            'name' => $active ? 'Active room' : 'Inactive room',
            'type' => 'Meeting room', 'capacity' => 6,
            'location' => 'Test block', 'is_active' => $active,
        ]);
    }

    public function test_public_facility_ids_allow_active_details_but_hide_inactive_details_and_photos(): void
    {
        Http::fake(fn ($request) => Http::response([
            'status' => 'S', 'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'requestID' => $request['requestID'], 'data' => [],
        ]));
        Storage::fake('local');
        Storage::disk('local')->put('facility-photos/qa.jpg', 'test image');
        $active = $this->facility();
        $inactive = $this->facility(false);
        $inactive->update(['photo_path' => 'facility-photos/qa.jpg']);

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get('/facilities/'.$active->id)->assertOk();
        $this->get('/facilities/'.$inactive->id)->assertNotFound();
        $this->get('/facilities/'.$inactive->id.'/photo')->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/facilities/'.$inactive->id.'/availability')->assertOk();
        $this->get('/admin/facilities/'.$inactive->id.'/photo')->assertOk();
        $this->get('/admin/facilities?status=inactive')->assertOk()
            ->assertSee(route('admin.facilities.photo', $inactive), false);
    }

    public function test_guests_members_and_inactive_accounts_cannot_enter_admin_routes(): void
    {
        $facility = $this->facility();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/my-bookings')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');

        foreach (['student'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get('/admin/users')->assertForbidden();
            $this->get('/admin/bookings')->assertForbidden();
            $this->post('/admin/facilities', [])->assertForbidden();
            $this->patch('/admin/bookings/1', ['status' => 'approved'])->assertForbidden();
            $this->delete('/admin/facilities/'.$facility->id)->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['status' => 'inactive']))
            ->get('/facilities')->assertRedirect('/login');
    }

    public function test_booking_and_notification_ids_are_owner_scoped(): void
    {
        $facility = $this->facility();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $booking = Booking::create([
            'user_id' => $owner->id, 'facility_id' => $facility->id,
            'unit_number' => 1, 'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHour(),
            'purpose' => 'QA', 'status' => 'pending',
        ]);
        $notification = BookingNotification::create([
            'user_id' => $owner->id, 'booking_id' => $booking->id,
            'message' => 'Private update',
        ]);

        $this->actingAs($other)->patch('/bookings/'.$booking->id.'/cancel')->assertForbidden();
        $this->patch('/notifications/'.$notification->id.'/read')->assertNotFound();
        $this->get('/notifications')->assertOk()->assertDontSee('Private update');
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_api_token_scopes_reject_cross_module_requests(): void
    {
        $bookingToken = 'booking-scope-test-token';
        $userToken = str_repeat('user-scope-test-token-', 2);
        config([
            'user_management.user_api_clients.booking' => hash('sha256', $bookingToken),
            'user_management.user_api_clients.user' => hash('sha256', $userToken),
            'user_management.user_booking_token' => $userToken,
        ]);
        $requestId = (string) Str::uuid();
        $this->getJson('/api/approval/bookings?requestID='.$requestId)->assertUnauthorized();
        $this->getJson('/api/approval/bookings?requestID='.$requestId,
            ['Authorization' => 'Bearer '.$bookingToken])->assertForbidden();
        $this->getJson('/api/bookings?userId=1&requestID='.$requestId,
            ['Authorization' => 'Bearer '.$userToken])->assertUnprocessable();
    }
}
