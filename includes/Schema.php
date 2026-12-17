<?php
namespace ProBG\HolidayHours;

final class Schema
{
    /** Shared operational data; do not duplicate these tables per language. */
    const SHARED_TABLES = [
        'holidayhours_notice', 'holidayhours_location', 'holidayhours_notice_location',
        'holidayhours_day', 'holidayhours_interval',
    ];

    /** Candidates for native e107 language-table management. */
    const LANGUAGE_TABLES = [
        'holidayhours_notice_text', 'holidayhours_location_text', 'holidayhours_day_text',
    ];

    const DAY_MODES = ['normal', 'custom', 'closed', 'text'];
    const FALLBACK_MODES = ['strict', 'default', 'english'];
}
