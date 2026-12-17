<?php
namespace ProBG\HolidayHours;

final class Publication
{
    public static function isVisible($active, $start, $end, $now)
    {
        return is_bool($active) && is_int($start) && is_int($end) && is_int($now) && $active && $start > 0 && $end > $start && $now >= $start && $now < $end;
    }

    /** Minutes from midnight; 1440 represents 24:00 only as an end. */
    public static function validInterval($start, $end)
    {
        return is_int($start) && is_int($end) && $start >= 0 && $start < 1440 && $end > $start && $end <= 1440;
    }
}
