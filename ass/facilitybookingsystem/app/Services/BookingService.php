<?php
// Author: Soo Bing Cheng (25WMR09861)

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BookingService
{
    public function create(User $user, array $data): Booking
    {
        $startsAt = CarbonImmutable::parse($data['starts_at']);
        $endsAt = CarbonImmutable::parse($data['ends_at']);
        if ($startsAt->lessThanOrEqualTo(now()) || $endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['starts_at' => 'Choose a future start time and a later end time.']);
        }
        if (!Facility::query()->whereKey($data['facility_id'])->where('is_active', true)->exists()) throw ValidationException::withMessages(['facility_id' => 'Choose an active facility.']);
        return DB::transaction(function () use ($user, $data, $startsAt, $endsAt): Booking {
            $conflict = Booking::query()->where('facility_id', $data['facility_id'])
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->lockForUpdate()->exists();
            if ($conflict) throw ValidationException::withMessages(['starts_at' => 'This facility is already requested for the selected time.']);
            return Booking::create(['user_id' => $user->id, 'facility_id' => $data['facility_id'], 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'purpose' => $data['purpose'], 'status' => 'pending']);
        });
    }

    public function cancel(Booking $booking, User $user): Booking
    {
        if ($booking->user_id !== $user->id && $user->role !== 'admin') abort(403);
        if (!in_array($booking->status, ['pending', 'approved'], true) || $booking->starts_at->isPast()) {
            throw ValidationException::withMessages(['booking' => 'This booking can no longer be cancelled.']);
        }
        $booking->update(['status' => 'cancelled']);
        return $booking->refresh();
    }
}
