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
        $bookings = $this->blockingBookings($facility->id, $from, $to)->get(['starts_at', 'ends_at']);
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
                $bookings->contains(fn ($booking) => $overlaps($booking, $start, $end)) => 'Booked',
                default => 'Available',
            };
            $slots[] = ['start' => $start, 'end' => $end, 'status' => $status];
        }

        return $slots;
    }

    public function check(?Facility $facility, CarbonInterface $from, CarbonInterface $to): array {
        if ($reason = $this->localReason($facility,$from,$to)) return ['available'=>false,'reason'=>$reason,'schedule'=>[]];
        try { $schedule = $this->client->schedule($facility->id,$from,$to); }
        catch (\RuntimeException $e) { return ['available'=>false,'reason'=>$e->getMessage(),'schedule'=>[],'service_error'=>true]; }
        return ['available'=>count($schedule)===0,'reason'=>$schedule ? 'A pending or approved reservation overlaps this period.'
            : 'Available. Availability is checked again when you submit a booking.','schedule'=>$schedule];
    }
}
