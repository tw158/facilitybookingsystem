<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Services;
use App\Models\{Facility,Booking};
use Carbon\CarbonInterface;
class FacilityAvailabilityService {
    public function __construct(private BookingSchedule $client) {}
    public function blockingBookings(int $id, CarbonInterface $from, CarbonInterface $to) {
        return Booking::where('facility_id',$id)->whereIn('status',['pending','approved'])
            ->where('starts_at','<',$to)->where('ends_at','>',$from);
    }
    public function freeUnitNumbers(Facility $facility, array $occupied): array {
        return array_values(array_diff(range(1, $facility->unit_count), $occupied));
    }

    public function localReason(?Facility $facility, CarbonInterface $from, CarbonInterface $to, ?int $unit = null): ?string {
        if (!$facility || $facility->trashed()) return 'Facility not found or archived.';
        if (!$facility->is_active) return 'This facility is inactive.';
        if ($from <= now() || $to <= $from) return 'Choose a future start time and a later end time.';
        if ($facility->operating_days && $facility->opening_time && $facility->closing_time) {
            $localFrom = $from->copy()->setTimezone(\App\Support\FacilityInput::VENUE_TIMEZONE);
            $localTo = $to->copy()->setTimezone(\App\Support\FacilityInput::VENUE_TIMEZONE);
            if ($localFrom->toDateString() !== $localTo->toDateString()
                || !in_array($localFrom->dayOfWeekIso, $facility->operating_days, true)
                || $localFrom->format('H:i:s') < $facility->opening_time
                || $localTo->format('H:i:s') > $facility->closing_time)
                return 'This facility is closed outside its operating days or hours.';
            $slot = $facility->slot_minutes ?: 60;
            $openingMinute = ((int) substr($facility->opening_time,0,2))*60 + (int) substr($facility->opening_time,3,2);
            $startMinute = $localFrom->hour*60 + $localFrom->minute;
            $duration = $localFrom->diffInMinutes($localTo);
            if ($localFrom->second !== 0 || $localTo->second !== 0
                || ($startMinute-$openingMinute) % $slot !== 0
                || $duration < $slot || $duration % $slot !== 0)
                return 'Choose complete booking slots aligned with the facility timetable.';
        }
        if ($facility->maintenancePeriods()->where('starts_at','<',$to)->where('ends_at','>',$from)->exists())
            return 'This facility is closed for maintenance during the selected period.';
        $closures = $facility->closures()->whereNull('reopened_at')->where('starts_at','<',$to)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at','>',$from));
        if ($unit !== null) $closures->where(fn ($q) => $q->whereNull('unit_number')->orWhere('unit_number',$unit));
        else $closures->whereNull('unit_number');
        if ($closures->exists()) return 'This facility or selected unit is closed for the chosen time.';
        return null;
    }
    public function slotsForDay(Facility $facility, CarbonInterface $day): array {
        $opens = $day->setTime(9, 0);
        $closes = $day->setTime(18, 0);
        if ($facility->opening_time && $facility->closing_time) {
            [$openHour,$openMinute] = array_map('intval', explode(':', $facility->opening_time));
            [$closeHour,$closeMinute] = array_map('intval', explode(':', $facility->closing_time));
            $opens = $day->setTime($openHour, $openMinute);
            $closes = $day->setTime($closeHour, $closeMinute);
        }
        $from = $opens->copy()->setTimezone(config('app.timezone'));
        $to = $closes->copy()->setTimezone(config('app.timezone'));
        try { $bookings = $this->client->schedule($facility->id, $from, $to); }
        catch (\RuntimeException $e) { $bookings = null; }
        $maintenance = $facility->maintenancePeriods()
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get(['starts_at', 'ends_at']);
        $closures = $facility->closures()->whereNull('reopened_at')
            ->where('starts_at','<',$to)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at','>',$from))
            ->get(['unit_number','starts_at','ends_at']);
        $overlaps = static fn ($interval, $start, $end) =>
            $interval->starts_at < $end && $interval->ends_at > $start;

        $slots = [];
        $now = now();
        for ($start = $opens; $start < $closes; $start = $end) {
            $end = $start->copy()->addMinutes($facility->slot_minutes ?: 60);
            if ($end > $closes) break;
            $status = match (true) {
                $start <= $now => 'Past',
                $facility->operating_days && !in_array($day->dayOfWeekIso, $facility->operating_days, true) => 'Closed',
                $maintenance->contains(fn ($period) => $overlaps($period, $start, $end)) => 'Maintenance',
                $closures->contains(fn ($closure) => $closure->unit_number === null && $closure->starts_at < $end
                    && ($closure->ends_at === null || $closure->ends_at > $start)) => 'Closed',
                $bookings === null => 'Unavailable',
                default => 'Available',
            };
            if ($facility->isSharedCapacity()) {
                $reserved = $bookings === null ? 0 : self::sharedReserved($bookings, $start, $end);
                $remaining = max(0, $facility->capacity - $reserved);
                if ($status === 'Available' && $remaining === 0) $status = 'Fully booked';
                $slots[] = ['start'=>$start, 'end'=>$end, 'status'=>$status,
                    'reserved_capacity'=>$reserved, 'remaining_capacity'=>$remaining,
                    'max_capacity'=>$facility->capacity,
                    'free_units'=>$status === 'Available' ? [1] : [], 'unit_states'=>[1=>$status]];
                continue;
            }
            $freeUnits = [];
            $closedUnits = [];
            $overlapping = [];
            if ($status === 'Available') {
                $overlapping = array_values(array_filter($bookings, fn ($booking) =>
                    $booking['starts_at'] < $end && $booking['ends_at'] > $start));
                $occupied = array_column($overlapping, 'unit_number');
                if (count($occupied) !== count($overlapping) || in_array(null, $occupied, true)) {
                    $status = 'Unavailable';
                } else {
                    $closedUnits = $closures->filter(fn ($closure) => $closure->unit_number !== null
                        && $closure->starts_at < $end && ($closure->ends_at === null || $closure->ends_at > $start))
                        ->pluck('unit_number')->all();
                    $freeUnits = $this->freeUnitNumbers($facility, array_merge($occupied,$closedUnits));
                    $status = $freeUnits ? 'Available' : 'Booked';
                }
            }
            $unitStates = [];
            for ($unitNumber = 1; $unitNumber <= $facility->unit_count; $unitNumber++) {
                $unitStates[$unitNumber] = $status;
                if ($status !== 'Available' && $status !== 'Booked') continue;
                $unitStates[$unitNumber] = 'Available';
                if (in_array($unitNumber, $closedUnits, true)) $unitStates[$unitNumber] = 'Closed';
                foreach ($overlapping as $record) {
                    if ($record['unit_number'] === null) { $unitStates[$unitNumber] = 'Unknown'; break; }
                    if ($record['unit_number'] === $unitNumber)
                        $unitStates[$unitNumber] = $record['status'] === 'pending' ? 'Pending Approval' : 'Booked';
                }
            }
            $slots[] = ['start' => $start, 'end' => $end, 'status' => $status,
                'free_units' => $freeUnits, 'unit_states'=>$unitStates];
        }

        return $slots;
    }

    private static function sharedReserved(array $bookings, CarbonInterface $from, CarbonInterface $to): int
    {
        return SharedCapacity::reservedFor($bookings, $from, $to);
    }

    public function check(?Facility $facility, CarbonInterface $from, CarbonInterface $to, ?int $unit = null): array {
        $effectiveUnit = $unit ?? ($facility && $facility->unit_count === 1 ? 1 : null);
        if ($reason = $this->localReason($facility,$from,$to,$effectiveUnit)) return ['available'=>false,'reason'=>$reason,'schedule'=>[]];
        try { $schedule = $this->client->schedule($facility->id,$from,$to); }
        catch (\RuntimeException $e) { return ['available'=>false,'reason'=>$e->getMessage(),'schedule'=>[],'service_error'=>true]; }
        if ($facility->isSharedCapacity()) {
            $slots = SharedCapacity::slots($schedule, $from, $to,
                $facility->slot_minutes ?: 60, $facility->capacity);
            $remaining = min(array_column($slots, 'remainingCapacity'));
            $available = ($unit === null || $unit === 1) && $remaining > 0;
            return ['available'=>$available,
                'reason'=>$available ? 'A personal space is available. Capacity is checked again when you submit.'
                    : 'This time slot is fully booked or the selected unit is invalid.',
                'schedule'=>$schedule, 'capacity_slots'=>$slots,
                'reserved_capacity'=>$facility->capacity - $remaining,
                'remaining_capacity'=>$remaining, 'max_capacity'=>$facility->capacity];
        }
        $occupied = array_column($schedule, 'unit_number');
        $closedUnits = $facility->closures()->whereNull('reopened_at')->whereNotNull('unit_number')
            ->where('starts_at','<',$to)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at','>',$from))
            ->pluck('unit_number')->all();
        // Older schedule providers may omit the unit. Treat those overlaps as unassigned.
        $available = count($occupied) === count($schedule) && !in_array(null, $occupied, true)
            && ($effectiveUnit === null ? $this->freeUnitNumbers($facility, array_merge($occupied,$closedUnits)) !== []
                : !in_array($effectiveUnit,$occupied,true) && !in_array($effectiveUnit,$closedUnits,true));
        return ['available'=>$available,'reason'=>!$available ? 'No court or room is available for the selected period.'
            : 'Available. Availability is checked again when you submit a booking.','schedule'=>$schedule];
    }
}
