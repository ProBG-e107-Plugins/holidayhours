<?php
namespace ProBG\HolidayHours;

final class Schema
{
    /** Shared operational data; do not duplicate these tables per language. */
    public const SHARED_TABLES = [
        'holidayhours_notice', 'holidayhours_location', 'holidayhours_notice_location',
        'holidayhours_day', 'holidayhours_interval',
    ];

    /** Candidates for native e107 language-table management. */
    public const LANGUAGE_TABLES = [
        'holidayhours_notice_text', 'holidayhours_location_text', 'holidayhours_day_text',
    ];

    public const DAY_MODES = ['normal', 'custom', 'closed', 'text'];
    public const FALLBACK_MODES = ['strict', 'default', 'english'];
}
