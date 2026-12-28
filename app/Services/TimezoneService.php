<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeZone;

class TimezoneService
{
    public const TZ_COLOMBO = 'Asia/Colombo';
    public const TZ_MELBOURNE = 'Australia/Melbourne';

    /**
     * Convert a client local time (e.g. "09:00") on a given date to Colombo equivalent.
     */
    public static function toEmployeeLocal(string $dateStr, string $timeStr, string $clientTz = self::TZ_MELBOURNE, string $empTz = self::TZ_COLOMBO): Carbon
    {
        $dt = Carbon::parse("{$dateStr} {$timeStr}", $clientTz);
        return $dt->copy()->setTimezone($empTz);
    }

    /**
     * Dual timezone display payload for a UTC timestamp.
     */
    public static function formatDual($utcTimestamp, string $clientTz = self::TZ_MELBOURNE, string $empTz = self::TZ_COLOMBO): array
    {
        $utc = Carbon::parse($utcTimestamp, 'UTC');
        $emp = $utc->copy()->setTimezone($empTz);
        $client = $utc->copy()->setTimezone($clientTz);

        return [
            'utc' => $utc->format('H:i') . ' UTC',
            'emp' => $emp->format('H:i') . ' ' . $emp->format('T'),
            'client' => $client->format('H:i') . ' ' . $client->format('T'),
            'emp_date' => $emp->toDateString(),
            'client_date' => $client->toDateString(),
        ];
    }

    /**
     * Detect upcoming DST transition for a client timezone within the next $days days.
     */
    public static function getUpcomingDstNotice(string $clientTz = self::TZ_MELBOURNE, string $empTz = self::TZ_COLOMBO, int $daysAhead = 120): ?array
    {
        try {
            $tz = new DateTimeZone($clientTz);
            $start = Carbon::now('UTC')->timestamp;
            $end = Carbon::now('UTC')->addDays($daysAhead)->timestamp;
            $transitions = $tz->getTransitions($start, $end);

            if (!$transitions || count($transitions) < 2) {
                return null;
            }

            $next = $transitions[1];
            $transDate = Carbon::createFromTimestamp($next['ts'], $clientTz);
            $before = Carbon::parse($transDate->copy()->subDay()->toDateString() . ' 09:00', $clientTz)->setTimezone($empTz);
            $after = Carbon::parse($transDate->copy()->addDay()->toDateString() . ' 09:00', $clientTz)->setTimezone($empTz);

            $direction = $after->format('H:i') > $before->format('H:i') ? 'go back' : 'go forward';
            $noticeDate = $transDate->copy()->subDays(7);

            return [
                'timezone' => $clientTz,
                'transition_date' => $transDate->format('D j M Y'),
                'notice_date' => $noticeDate->format('D j M'),
                'direction' => $direction,
                'client_time' => '09:00',
                'emp_before' => $before->format('H:i'),
                'emp_after' => $after->format('H:i'),
                'message' => "Melbourne clocks {$direction} on {$transDate->format('D j M Y')}. Shifts stay at 09:00 Melbourne, so in Colombo they move from {$before->format('H:i')} to {$after->format('H:i')}. Staff receive a notice on {$noticeDate->format('D j M')}.",
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }
}
