<?php
// Booking Management transaction service; local account recheck added with AI assistance for Soo's review.
namespace App\Services;
use App\Models\{Booking,Facility,User};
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
            return $locked;
        },3);
    }
}
