<?php

namespace App\Services;

use Carbon\CarbonInterface;

/** Half-open intervals: an ending booking does not occupy the next slot. */
final class SharedCapacity
{
    public static function reservedFor(array $records, CarbonInterface $from, CarbonInterface $to): int
    {
        return count(array_filter($records, static fn (array $record) =>
            $record['starts_at'] < $to && $record['ends_at'] > $from));
    }

    public static function hasRoomForEverySlot(array $records, CarbonInterface $from,
        CarbonInterface $to, int $slotMinutes, int $capacity): bool
    {
        foreach (self::slots($records, $from, $to, $slotMinutes, $capacity) as $slot) {
            if ($slot['remainingCapacity'] === 0) return false;
        }
        return true;
    }

    public static function slots(array $records, CarbonInterface $from, CarbonInterface $to,
        int $slotMinutes, int $capacity): array
    {
        $slots = [];
        for ($start = $from->copy(); $start < $to; $start = $end) {
            $end = $start->copy()->addMinutes($slotMinutes);
            if ($end > $to) $end = $to->copy();
            $reserved = self::reservedFor($records, $start, $end);
            $slots[] = ['startTime'=>$start->toIso8601String(), 'endTime'=>$end->toIso8601String(),
                'reservedCapacity'=>$reserved, 'remainingCapacity'=>max(0, $capacity - $reserved),
                'maxCapacity'=>$capacity, 'available'=>$reserved < $capacity];
        }
        return $slots;
    }

    public static function peak(array $records, CarbonInterface $after): int
    {
        $events = [];
        foreach ($records as $record) {
            if ($record['ends_at'] <= $after) continue;
            $events[] = [max($record['starts_at']->getTimestamp(), $after->getTimestamp()), 1];
            $events[] = [$record['ends_at']->getTimestamp(), -1];
        }
        usort($events, static fn ($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
        $current = $peak = 0;
        foreach ($events as [, $change]) $peak = max($peak, $current += $change);
        return $peak;
    }
}
