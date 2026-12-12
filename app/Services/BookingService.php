<?php
// Booking Management transaction service; local account recheck added with AI assistance for Soo's review.
namespace App\Services;
use App\Models\{Booking,BookingNotification,Facility,User};
use App\Support\FacilityInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class BookingService {
    public function create(User $user, array $data): Booking {
        [$from,$to] = FacilityInput::range(['from'=>$data['starts_at'],'to'=>$data['ends_at']]);
        if ($from->diffInSeconds($to) > 7200) {
            throw ValidationException::withMessages(['ends_at' => 'A booking can be at most 2 hours.']);
        }

        return DB::transaction(function () use ($user,$data,$from,$to) {
            // Serialize booking, maintenance and archive writes with the same facility row lock.
            $facility = Facility::whereKey($data['facility_id'])->lockForUpdate()->first();
            if (!$facility) throw ValidationException::withMessages(['facility_id'=>'Facility not found or archived.']);
            // Recheck locally after API preflight so a disabled account cannot submit.
            $requester = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$requester || $requester->status !== 'active'
                || $requester->role !== 'student') {
                throw ValidationException::withMessages([
                    'booking' => 'Your account is not eligible to book facilities.',
                ]);
            }
            if ($requester->booking_cooldown_until?->isFuture()) {
                $until = $requester->booking_cooldown_until->copy()
                    ->setTimezone(FacilityInput::VENUE_TIMEZONE)->format('d M Y, g:i A');
                throw ValidationException::withMessages([
                    'booking' => "Booking is temporarily unavailable because of repeated cancellations. Try again after {$until}.",
                ]);
            }
            // The locked requester row serializes that student's submissions, so the
            // quota cannot be bypassed by sending concurrent booking requests.
            $quota = max(1, (int) config('booking.max_active_per_student', 3));
            $activeBookings = Booking::where('user_id', $requester->id)
                ->whereIn('status', ['pending', 'approved'])
                ->where('starts_at', '>=', now())
                ->count();
            if ($activeBookings >= $quota) {
                throw ValidationException::withMessages([
                    'booking' => "You may have at most {$quota} active future bookings at a time.",
                ]);
            }
            $availability = app(FacilityAvailabilityService::class);
            $unit = isset($data['unit_number']) ? (int) $data['unit_number'] : null;
            if ($facility->isSharedCapacity()) {
                if ($unit !== null && $unit !== 1) throw ValidationException::withMessages([
                    'unit_number' => 'Shared Capacity Booking is for one personal space only.',
                ]);
                if ($reason = $availability->localReason($facility,$from,$to,1))
                    throw ValidationException::withMessages(['facility_id'=>$reason]);
                $active = $availability->blockingBookings($facility->id, $from, $to)
                    ->lockForUpdate()->get();
                if ($active->contains('user_id', $requester->id)) throw ValidationException::withMessages([
                    'starts_at' => 'You already have a reservation for this facility at that time.',
                ]);
                $records = $active->map(static fn (Booking $booking) => [
                    'starts_at'=>$booking->starts_at, 'ends_at'=>$booking->ends_at,
                ])->all();
                if (!SharedCapacity::hasRoomForEverySlot($records, $from, $to,
                    $facility->slot_minutes ?: 60, $facility->capacity)) {
                    throw ValidationException::withMessages(['starts_at'=>'This time slot is fully booked.']);
                }
                return Booking::create(['user_id'=>$requester->id,'facility_id'=>$facility->id,
                    'unit_number'=>1,'starts_at'=>$from,'ends_at'=>$to,
                    'purpose'=>$data['purpose'] ?? '', 'status'=>'pending']);
            }
            if (($unit === null && $facility->requiresUnitSelection()) || ($unit !== null && ($unit < 1 || $unit > $facility->unit_count))) {
                throw ValidationException::withMessages([
                    'unit_number' => 'Choose a valid '.strtolower($facility->unitLabel()).' from the facility page.',
                ]);
            }

            $unit ??= 1;
            if ($reason = $availability->localReason($facility,$from,$to,$unit))
                throw ValidationException::withMessages(['facility_id'=>$reason]);
            if ($availability->blockingBookings($facility->id, $from, $to)
                ->where(fn ($q) => $q->where('unit_number', $unit)->orWhereNull('unit_number'))
                ->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'starts_at' => 'This '.strtolower($facility->unitLabel()).' is already requested for the selected time.',
                ]);
            }

            return Booking::create(['user_id'=>$requester->id,'facility_id'=>$facility->id,'unit_number'=>$unit,'starts_at'=>$from,
                'ends_at'=>$to,'purpose'=>$data['purpose'] ?? '','status'=>'pending']);
        },3);
    }
    public function cancel(Booking $booking, User $user): Booking {
        return DB::transaction(function () use ($booking,$user) {
            Facility::withTrashed()->whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $user->id && $user->role !== 'admin') abort(403);
            if (!in_array($locked->status,['pending','approved'],true) || $locked->starts_at->isPast())
                throw ValidationException::withMessages(['booking'=>'This booking can no longer be cancelled.']);
            $locked->update(['status'=>'cancelled']);
            // Only a student's own cancellation counts. Administrative cancellations
            // are operational decisions and do not create a student penalty.
            if ($locked->user_id === $user->id && $user->role === 'student') {
                $requester = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $limit = max(1, (int) config('booking.cancellation_limit', 3));
                $windowHours = max(1, (int) config('booking.cancellation_window_hours', 24));
                $recentCancellations = Booking::where('user_id', $requester->id)
                    ->where('status', 'cancelled')
                    ->where('updated_at', '>=', now()->subHours($windowHours))
                    ->count();
                if ($recentCancellations >= $limit) {
                    $cooldownMinutes = max(1, (int) config('booking.cancellation_cooldown_minutes', 60));
                    $until = now()->addMinutes($cooldownMinutes);
                    // This is a system-only account state, so it is deliberately
                    // not mass assignable from profile or request input.
                    $requester->forceFill(['booking_cooldown_until' => $until])->save();
                    BookingNotification::create([
                        'user_id' => $requester->id,
                        'booking_id' => $locked->id,
                        'message' => "You cancelled {$recentCancellations} bookings within {$windowHours} hours. New bookings are unavailable until ".
                            $until->copy()->setTimezone(FacilityInput::VENUE_TIMEZONE)->format('d M Y, g:i A').'.',
                    ]);
                }
            }
            app(BookingWaitlistService::class)->promoteNextForReleasedSlot($locked);
            return $locked;
        },3);
    }
}
