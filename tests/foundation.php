<?php
require_once __DIR__.'/../includes/Schema.php';
require_once __DIR__.'/../includes/Publication.php';
use ProBG\HolidayHours\Schema;
use ProBG\HolidayHours\Publication;

function check($ok, $message) {
    if (!$ok) { fwrite(STDERR, $message.PHP_EOL); exit(1); }
}
$sql = file_get_contents(__DIR__.'/../holidayhours_sql.php');
preg_match_all('/CREATE TABLE `([a-z_]+)`/', $sql, $tables);
$expected = array_merge(Schema::SHARED_TABLES, Schema::LANGUAGE_TABLES);
sort($expected); sort($tables[1]);
check($expected === $tables[1], 'Schema table mismatch');
check(Publication::isVisible(true, 100, 200, 100), 'Start must be inclusive');
check(!Publication::isVisible(true, 100, 200, 200), 'End must be exclusive');
check(!Publication::isVisible(false, 100, 200, 150), 'Inactive notice');
check(!Publication::isVisible(true, 200, 100, 150), 'Invalid schedule');
check(Publication::validInterval(840, 1440), '24:00 end');
check(!Publication::validInterval(1440, 1440), 'Invalid start');
check(!Publication::validInterval(800, 700), 'Reversed interval');
foreach (['global','admin','front'] as $group) {
    $sets = [];
    foreach (['English','Bulgarian'] as $lang) {
        $path = __DIR__.'/../languages/'.$lang.'/'.$lang.'_'.$group.'.php';
        check(is_file($path), 'Missing language file: '.$path);
        preg_match_all("/define\\('([A-Z0-9_]+)',/", file_get_contents($path), $matches);
        check(count($matches[1]) > 0, 'Empty language file');
        check(count(array_unique($matches[1])) === count($matches[1]), 'Duplicate LAN');
        sort($matches[1]); $sets[] = $matches[1];
    }
    check($sets[0] === $sets[1], 'Language key mismatch: '.$group);
}
echo "Foundation checks passed\n";

require __DIR__.'/admin.php';
