<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Services;
use Carbon\CarbonInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
class FacilityBookingClient implements BookingSchedule {
    public static function localToken(string $module = 'facility'): string {
        if (!in_array($module, ['facility','booking'], true)) throw new RuntimeException('Unknown local module.');
        $key = config('app.key');
        if (!$key) throw new RuntimeException('Application key is required for module authentication.');
        return hash_hmac('sha256',$module.'-booking-schedule-v1',$key);
    }
    public function schedule(int $facilityId, CarbonInterface $from, CarbonInterface $to): array {
        $id = (string) Str::uuid();
        try {
            $r = Http::acceptJson()->withToken(config('facility_management.booking_token') ?: self::localToken())
                ->connectTimeout(2)->timeout(5)->withoutRedirecting()
                ->get(config('facility_management.booking_schedule_url'),[
                    'facilityId'=>$facilityId,'from'=>$from->toIso8601String(),'to'=>$to->toIso8601String(),'requestID'=>$id]);
            $b = $r->json();
            if (!$r->successful() || !is_array($b) || ($b['status'] ?? '') !== 'S'
                || ($b['requestID'] ?? '') !== $id
                || !is_string($b['timeStamp'] ?? null)
                || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',$b['timeStamp'])
                || !is_array($b['data'] ?? null) || !array_is_list($b['data']))
                throw new RuntimeException('Invalid schedule response.');
            $schedule = [];
            foreach ($b['data'] as $record) {
                if (!is_array($record) || ($record['facilityId'] ?? null) !== $facilityId
                    || !in_array($record['bookingStatus'] ?? '',['pending','approved'],true)
                    || (array_key_exists('unitNumber', $record) && (!is_int($record['unitNumber']) || $record['unitNumber'] < 1))
                    || !is_string($record['startTime'] ?? null) || !is_string($record['endTime'] ?? null))
                    throw new RuntimeException('Invalid schedule record.');
                $start = CarbonImmutable::parse($record['startTime']);
                $end = CarbonImmutable::parse($record['endTime']);
                if ($end <= $start || $start >= $to || $end <= $from) throw new RuntimeException('Invalid schedule interval.');
                $schedule[] = ['unit_number' => $record['unitNumber'] ?? null,
                    'starts_at' => $start, 'ends_at' => $end, 'status'=>$record['bookingStatus']];
            }
            return $schedule;
        } catch (\Throwable $e) {
            throw new RuntimeException('Reservation schedule is temporarily unavailable. Please try again.',0,$e);
        }
    }
}
