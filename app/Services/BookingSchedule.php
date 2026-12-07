<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
namespace App\Services;

use Carbon\CarbonInterface;

/** Facility Management's view of a booking schedule. */
interface BookingSchedule
{
    /** @return list<array{unit_number:int|null,starts_at:\Carbon\CarbonImmutable,ends_at:\Carbon\CarbonImmutable}> */
    public function schedule(int $facilityId, CarbonInterface $from, CarbonInterface $to): array;
}
