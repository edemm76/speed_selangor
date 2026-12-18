<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Working days for the Speed Selangor target: Monday to Friday, minus the
 * Selangor public holidays in config('speed.holidays').
 */
class WorkingDays
{
    public static function isWorkingDay(CarbonInterface $date): bool
    {
        return ! $date->isWeekend() && ! in_array($date->toDateString(), config('speed.holidays', []), true);
    }

    /**
     * Working days that have passed from $from to $to: the days after $from up to and
     * including $to. Submitted on Monday -> 0 on Monday, 1 on Tuesday.
     */
    public static function between(CarbonInterface $from, CarbonInterface $to): int
    {
        $day = Carbon::parse($from->toDateString());
        $end = Carbon::parse($to->toDateString());
        $count = 0;

        while ($day->lt($end)) {
            $day->addDay();
            if (self::isWorkingDay($day)) {
                $count++;
            }
        }

        return $count;
    }

    /** The date that is $days working days after $from (the target date) */
    public static function add(CarbonInterface $from, int $days): Carbon
    {
        $day = Carbon::parse($from->toDateString());

        while ($days > 0) {
            $day->addDay();
            if (self::isWorkingDay($day)) {
                $days--;
            }
        }

        return $day;
    }

    /**
     * Applications submitted BEFORE this date (start of day) have used more than
     * $days working days by today. Used by the "overdue" database query.
     */
    public static function overdueCutoff(int $days, ?CarbonInterface $today = null): Carbon
    {
        $today = Carbon::parse(($today ?? now())->toDateString());
        $day = $today->copy();

        while (self::between($day, $today) <= $days) {
            $day->subDay();
        }

        return $day->addDay();
    }
}
