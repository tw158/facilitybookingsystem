<?php

namespace Tests\Feature;

use App\Models\{Booking, BookingNotification, BookingWaitlist, Facility, User};
use App\Services\{BookingService, BookingWaitlistService};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingWaitlistTest extends TestCase
{
    use RefreshDatabase;

    private function facility(): Facility
    {
        return Facility::create([
            'name' => 'Waitlist Court', 'type' => 'Sports facility', 'sport_type' => 'Badminton',
            'booking_mode' => 'exclusive', 'capacity' => 2, 'unit_count' => 1,
            'location' => 'Sports Centre', 'is_active' => true, 'operating_days' => range(1, 7),
            'opening_time' => '08:00:00', 'closing_time' => '22:00:00', 'slot_minutes' => 60,
        ]);
    }

    private function slot(): array
    {
        $from = CarbonImmutable::now('Asia/Kuala_Lumpur')->addDays(3)->setTime(10, 0)
            ->setTimezone(config('app.timezone'));
        return ['starts_at' => $from, 'ends_at' => $from->addHour()];
    }

    public function test_first_waiting_student_is_promoted_when_the_booking_is_cancelled(): void
    {
        $facility = $this->facility();
        $owner = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $slot = $this->slot();
        $twoHourSlot = ['starts_at' => $slot['starts_at'], 'ends_at' => $slot['ends_at']->addHour()];
        $booking = Booking::create(['user_id' => $owner->id, 'facility_id' => $facility->id,
            'unit_number' => 1, ...$twoHourSlot, 'purpose' => 'Practice', 'status' => 'pending']);

        $service = app(BookingWaitlistService::class);
        $oneHourSlot = ['starts_at' => $slot['starts_at']->addHour(), 'ends_at' => $twoHourSlot['ends_at']];
        $firstEntry = $service->join($first, ['facility_id' => $facility->id, 'unit_number' => 1, ...$oneHourSlot]);
        $secondEntry = $service->join($second, ['facility_id' => $facility->id, 'unit_number' => 1, ...$oneHourSlot]);
        $this->assertSame(1, $firstEntry->queue_position);
        $this->assertSame(2, $secondEntry->queue_position);

        app(BookingService::class)->cancel($booking, $owner);

        $firstEntry = $firstEntry->fresh();
        $this->assertSame('notified', $firstEntry->status);
        $this->assertNotNull($firstEntry->notified_at);
        $this->assertNotNull($firstEntry->promoted_booking_id);
        $this->assertDatabaseHas('bookings', ['id' => $firstEntry->promoted_booking_id,
            'user_id' => $first->id, 'starts_at' => $oneHourSlot['starts_at'],
            'ends_at' => $oneHourSlot['ends_at'], 'status' => 'pending']);
        $this->assertDatabaseHas('booking_notifications', ['user_id' => $first->id,
            'booking_id' => $firstEntry->promoted_booking_id]);
        $this->assertSame('waiting', $secondEntry->fresh()->status);
    }

    public function test_student_cannot_join_the_same_waitlist_twice(): void
    {
        $facility = $this->facility();
        $owner = User::factory()->create();
        $student = User::factory()->create();
        $slot = $this->slot();
        Booking::create(['user_id' => $owner->id, 'facility_id' => $facility->id,
            'unit_number' => 1, ...$slot, 'purpose' => 'Practice', 'status' => 'approved']);
        $service = app(BookingWaitlistService::class);
        $service->join($student, ['facility_id' => $facility->id, 'unit_number' => 1, ...$slot]);

        $this->expectException(ValidationException::class);
        $service->join($student, ['facility_id' => $facility->id, 'unit_number' => 1, ...$slot]);
    }
}
