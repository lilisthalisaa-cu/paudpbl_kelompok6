<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class AcademicYear
{
    public static function fromDate(DateTimeInterface|string|null $date): string
    {
        if ($date instanceof DateTimeInterface) {
            $carbon = Carbon::instance($date);
        } elseif (is_string($date) && trim($date) !== '') {
            $carbon = Carbon::parse($date);
        } else {
            $carbon = Carbon::now();
        }

        return $carbon->month >= 7
            ? $carbon->year . '/' . ($carbon->year + 1)
            : ($carbon->year - 1) . '/' . $carbon->year;
    }
}
