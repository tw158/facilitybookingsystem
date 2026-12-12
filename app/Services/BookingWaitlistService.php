<?php

namespace App\Services;

use App\Models\{Booking, BookingNotification, BookingWaitlist, Facility, User};
use App\Support\FacilityInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BookingWaitlistService
{
    public function join(User $user, array $data): BookingWaitlist
    {
        [$from, $to] = FacilityInput::range(['from' => $data['starts_at'], 'to' => $data['ends_at']]);

        return DB::transaction(function () use ($user, $data, $from, $to) {
            $facility = Facility::whereKey($data['facility_id'])->lockForUpdate()->first();
            $requester = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$requester || $requester->status !== 'active' || $requester->role !== 'student') {
                throw ValidationException::withMessages(['waitlist' => 'Your account is not eligible to join a waitlist.']);
            }
            if ($requester->booking_cooldown_until?->isFuture()) {
                throw ValidationException::withMessages([
                    'waitlist' => 'You cannot join a waitlist while your booking cooldown is active.',
                ]);
            }
            if (!$facility || $facility->isSharedCapacity()) {
                throw ValidationException::withMessages(['facility_id' => 'Waitlists are available only for individual rooms and courts.']);
            }

            $unit = (int) ($data['unit_number'] ?? 1);
            if ($unit < 1 || $unit > $facility->unit_count) {
                throw ValidationException::withMessages(['unit_number' => 'Choose a valid '.strtolower($facility->unitLabel()).'.']);
            }
            $availability = app(FacilityAvailabilityService::class);
            if ($reason = $availability->localReason($facility, $from, $to, $unit)) {
                throw ValidationException::withMessages(['facility_id' => $reason]);
            }

            $slot = Booking::where('facility_id', $facility->id)
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_at', '<', $to)
                ->where('ends_at', '>', $from)
                ->where(fn ($query) => $query->where('unit_number', $unit)->orWhereNull('unit_number'))
                ->lockForUpdate();
            if (!$slot->exists()) {
                throw ValidationException::withMessages(['waitlist' => 'This slot is available. Please submit a booking request instead.']);
            }

            $duplicate = BookingWaitlist::where('user_id', $requester->id)
                ->where('facility_id', $facility->id)->where('unit_number', $unit)
                ->where('starts_at', $from)->where('ends_at', $to)
                ->whereIn('status', ['waiting', 'notified'])->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['waitlist' => 'You are already on this waitlist.']);
            }

            $position = BookingWaitlist::where('facility_id', $facility->id)->where('unit_number', $unit)
                ->where('starts_at', $from)->where('ends_at', $to)->where('status', 'waiting')->count() + 1;
            $entry = BookingWaitlist::create([
                'user_id' => $requester->id, 'facility_id' => $facility->id, 'unit_number' => $unit,
                'starts_at' => $from, 'ends_at' => $to, 'status' => 'waiting',
            ]);
            $entry->setAttribute('queue_position', $position);
            return $entry;
        }, 3);
    }

    public function cancel(BookingWaitlist $waitlist, User $user): BookingWaitlist
    {
        return DB::transaction(function () use ($waitlist, $user) {
            $locked = BookingWaitlist::whereKey($waitlist->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->id) abort(403);
            if (!in_array($locked->status, ['waiting', 'notified'], true)) {
                throw ValidationException::withMessages(['waitlist' => 'This waitlist entry can no longer be cancelled.']);
            }
            $locked->update(['status' => 'cancelled']);
            return $locked;
        }, 3);
    }

    public function promoteNextForReleasedSlot(Booking $booking): void
    {
        $waiting = BookingWaitlist::where('facility_id', $booking->facility_id)
            ->where('unit_number', $booking->unit_number ?? 1)
            // A two-hour cancellation can release a one-hour waitlist request
            // inside that interval, so find every overlapping queued slot.
            ->where('starts_at', '<', $booking->ends_at)
            ->where('ends_at', '>', $booking->starts_at)
            ->where('status', 'waiting')->orderBy('created_at')->lockForUpdate()->get();

        foreach ($waiting as $entry) {
            // Promote only if the complete waitlisted interval is now free. A
            // different booking may still overlap part of the released period.
            $stillBlocked = Booking::where('facility_id', $entry->facility_id)
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_at', '<', $entry->ends_at)
                ->where('ends_at', '>', $entry->starts_at)
                ->where(fn ($query) => $query->where('unit_number', $entry->unit_number)->orWhereNull('unit_number'))
                ->lockForUpdate()->exists();
            if ($stillBlocked) continue;

            $student = User::whereKey($entry->user_id)->lockForUpdate()->first();
            if (!$student || $student->status !== 'active' || $student->role !== 'student') {
                $entry->update(['status' => 'cancelled']);
                continue;
            }
            if ($student->booking_cooldown_until?->isFuture()) continue;
            $quota = max(1, (int) config('booking.max_active_per_student', 3));
            $activeBookings = Booking::where('user_id', $student->id)
                ->whereIn('status', ['pending', 'approved'])->where('starts_at', '>=', now())->count();
            if ($activeBookings >= $quota) {
                $entry->update(['status' => 'cancelled']);
                continue;
            }

            $promoted = Booking::create([
                'user_id' => $student->id, 'facility_id' => $entry->facility_id,
                'unit_number' => $entry->unit_number, 'starts_at' => $entry->starts_at,
                'ends_at' => $entry->ends_at, 'purpose' => 'Automatically created from the waitlist.',
                'status' => 'pending',
            ]);
            $entry->update([
                'status' => 'notified', 'notified_at' => now(), 'promoted_booking_id' => $promoted->id,
            ]);
            BookingNotification::create([
                'user_id' => $student->id, 'booking_id' => $promoted->id,
                'message' => 'Your waitlist entry was promoted. A booking request has been submitted for approval.',
            ]);
            return;
        }
    }
}
