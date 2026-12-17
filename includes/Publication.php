<?php
namespace ProBG\HolidayHours;

final class Publication
{
    public static function isVisible(bool $active, int $start, int $end, int $now): bool
    {
        return $active && $start > 0 && $end > $start && $now >= $start && $now < $end;
    }

    /** Minutes from midnight; 1440 represents 24:00 only as an end. */
    public static function validInterval(int $start, int $end): bool
    {
        return $start >= 0 && $start < 1440 && $end > $start && $end <= 1440;
    }
}
