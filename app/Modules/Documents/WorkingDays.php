<?php

namespace App\Modules\Documents;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class WorkingDays
{
    public const TIMEZONE = 'Asia/Manila';

    public function deadline(string $receivedOn, int $workingDays): string
    {
        $day = CarbonImmutable::parse($receivedOn, self::TIMEZONE);
        $holidays = array_fill_keys(DB::table('holidays')->where('date', '>', $receivedOn)->pluck('date')->all(), true);

        while ($workingDays > 0) {
            $day = $day->addDay();

            if (! $day->isWeekend() && ! isset($holidays[$day->toDateString()])) {
                $workingDays--;
            }
        }

        return $day->toDateString();
    }

    /** Without any, deadlines count every weekday. */
    public static function hasUpcomingHolidays(): bool
    {
        return DB::table('holidays')->where('date', '>=', self::today())->exists();
    }

    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }
}
