<?php

namespace Tests\Feature;

use App\Models\{Booking, Facility, User};
use App\Services\{BookingService, BookingWaitlistService};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingCancellationCooldownTest extends TestCase
{
    use RefreshDatabase;

    private function facility(): Facility
    {
        return Facility::create([
            'name' => 'Cooldown Pool', 'type' => 'Sports facility', 'sport_type' => 'Swimming',
            'booking_mode' => 'shared_capacity', 'capacity' => 10, 'unit_count' => 1,
            'location' => 'Sports Centre', 'is_active' => true, 'operating_days' => range(1, 7),
            'opening_time' => '08:00:00', 'closing_time' => '22:00:00', 'slot_minutes' => 60,
        ]);
    }

    private function slot(int $day = 3): array
    {
        $from = CarbonImmutable::now('Asia/Kuala_Lumpur')->addDays($day)->setTime(10, 0)
            ->setTimezone(config('app.timezone'));
        return ['starts_at' => $from, 'ends_at' => $from->addHour()];
    }

    private function reject(callable $operation, string $field): void
    {
        try { $operation(); $this->fail('Expected a validation error.'); }
        catch (ValidationException $exception) { $this->assertArrayHasKey($field, $exception->errors()); }
    }

    public function test_three_self_cancellations_start_a_one_hour_booking_cooldown(): void
    {
        config(['booking.cancellation_limit' => 3, 'booking.cancellation_window_hours' => 24,
            'booking.cancellation_cooldown_minutes' => 60]);
        $facility = $this->facility();
        $student = User::factory()->create(['role' => 'student']);
        $service = app(BookingService::class);

        for ($day = 3; $day <= 5; $day++) {
            $slot = $this->slot($day);
            $booking = Booking::create(['user_id' => $student->id, 'facility_id' => $facility->id,
                'unit_number' => 1, ...$slot, 'purpose' => 'Practice', 'status' => 'pending']);
            $service->cancel($booking, $student);
        }

        $student->refresh();
        $this->assertNotNull($student->booking_cooldown_until);
        $this->assertTrue($student->booking_cooldown_until->isFuture());
        $slot = $this->slot(6);
        $this->reject(fn () => $service->create($student, ['facility_id' => $facility->id, ...$slot]), 'booking');
        $this->reject(fn () => app(BookingWaitlistService::class)->join($student, [
            'facility_id' => $facility->id, 'unit_number' => 1, ...$slot,
        ]), 'waitlist');
        $this->assertDatabaseHas('booking_notifications', ['user_id' => $student->id, 'booking_id' => $booking->id]);
    }

    public function test_booking_is_allowed_again_after_the_cooldown_expires(): void
    {
        $facility = $this->facility();
        $student = User::factory()->create(['booking_cooldown_until' => now()->subMinute()]);
        $slot = $this->slot();

        $booking = app(BookingService::class)->create($student, ['facility_id' => $facility->id, ...$slot]);

        $this->assertSame('pending', $booking->status);
    }
}
