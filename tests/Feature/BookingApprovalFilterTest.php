<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingApprovalFilterTest extends TestCase
{
    use RefreshDatabase;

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

        foreach (['pending', 'approved', 'rejected'] as $status) {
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
        }
        $this->createBooking($owner, 'approved', 'Approved request');

        $this->actingAs($administrator)->get('/admin/bookings?status=pending')
            ->assertOk()
            ->assertSee('status=pending', false)
            ->assertSee('page=2', false)
            ->assertDontSee('Approved request');
    }

    public function test_unknown_status_filter_is_rejected(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->from('/admin/bookings')
            ->get('/admin/bookings?status=unknown')
            ->assertSessionHasErrors('status');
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
