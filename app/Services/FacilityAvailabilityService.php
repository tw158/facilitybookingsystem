<?php
namespace App\Services;
use App\Models\{Facility,Booking};
use Carbon\CarbonInterface;
class FacilityAvailabilityService {
    public function __construct(private FacilityBookingClient $client) {}
    public function blockingBookings(int $id, CarbonInterface $from, CarbonInterface $to) {
        return Booking::where('facility_id',$id)->whereIn('status',['pending','approved'])
            ->where('starts_at','<',$to)->where('ends_at','>',$from);
    }
    public function freeUnitNumbers(Facility $facility, array $occupied): array {
        return array_values(array_diff(range(1, $facility->unit_count), $occupied));
    }

    public function localReason(?Facility $facility, CarbonInterface $from, CarbonInterface $to): ?string {
        if (!$facility || $facility->trashed()) return 'Facility not found or archived.';
        if (!$facility->is_active) return 'This facility is inactive.';
        if ($from <= now() || $to <= $from) return 'Choose a future start time and a later end time.';
        if ($facility->maintenancePeriods()->where('starts_at','<',$to)->where('ends_at','>',$from)->exists())
            return 'This facility is closed for maintenance during the selected period.';
        return null;
    }
    public function slotsForDay(Facility $facility, CarbonInterface $day): array {
        $opens = $day->setTime(9, 0);
        $closes = $day->setTime(18, 0);
        $from = $opens->copy()->setTimezone(config('app.timezone'));
        $to = $closes->copy()->setTimezone(config('app.timezone'));
        $bookings = $this->blockingBookings($facility->id, $from, $to)->get(['starts_at', 'ends_at', 'unit_number']);
        $maintenance = $facility->maintenancePeriods()
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get(['starts_at', 'ends_at']);
        $overlaps = static fn ($interval, $start, $end) =>
            $interval->starts_at < $end && $interval->ends_at > $start;

        $slots = [];
        $now = now();
        for ($start = $opens; $start < $closes; $start = $end) {
            $end = $start->copy()->addHour();
            $status = match (true) {
                $start <= $now => 'Past',
                $maintenance->contains(fn ($period) => $overlaps($period, $start, $end)) => 'Maintenance',
                default => 'Available',
            };
            $freeUnits = [];
            if ($status === 'Available') {
                $occupied = $bookings->filter(fn ($booking) => $overlaps($booking, $start, $end))
                    ->pluck('unit_number')->all();
                $freeUnits = $this->freeUnitNumbers($facility, $occupied);
                $status = $freeUnits ? 'Available' : 'Booked';
            }

            $slots[] = ['start' => $start, 'end' => $end, 'status' => $status, 'free_units' => $freeUnits];
        }

        return $slots;
    }

    public function check(?Facility $facility, CarbonInterface $from, CarbonInterface $to): array {
        if ($reason = $this->localReason($facility,$from,$to)) return ['available'=>false,'reason'=>$reason,'schedule'=>[]];
        try { $schedule = $this->client->schedule($facility->id,$from,$to); }
        catch (\RuntimeException $e) { return ['available'=>false,'reason'=>$e->getMessage(),'schedule'=>[],'service_error'=>true]; }
        $occupied = array_column($schedule, 'unitNumber');
        // Older schedule providers may omit the unit. Treat those overlaps as unassigned.
        $available = count($occupied) === count($schedule) && $this->freeUnitNumbers($facility, $occupied) !== [];
        return ['available'=>$available,'reason'=>!$available ? 'No court or room is available for the selected period.'
            : 'Available. Availability is checked again when you submit a booking.','schedule'=>$schedule];
    }
}
