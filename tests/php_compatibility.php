<?php
require_once __DIR__.'/../includes/LocationRepository.php';
require_once __DIR__.'/../includes/Publication.php';
use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\LocationRepository;
use ProBG\HolidayHours\Publication;

function ensure($ok, $message) {
    if (!$ok) { fwrite(STDERR, $message.PHP_EOL); exit(1); }
}
class HolidayHoursTestDb {
    public $queries = [];
    public $fail = false;
    public function gen($sql) {
        $this->queries[] = $sql;
        return !($this->fail && strpos($sql, 'ON DUPLICATE KEY UPDATE') !== false);
    }
    public function fetch() { return ['new_id' => 42]; }
}
$tables = new LanguageTables('English', ['English','Bulgarian'], true, function ($table, $language) { return true; });
$db = new HolidayHoursTestDb();
$repo = new LocationRepository($db, $tables, 'e107_');
ensure($repo->save(0, 'Bulgarian', 'София #1', 1, 0) === 42, 'Insert ID');
ensure(in_array('COMMIT', $db->queries, true), 'Commit success');
ensure(!in_array('ROLLBACK', $db->queries, true), 'No rollback on success');
ensure(strpos(implode("\n", $db->queries), 'e107_lan_bulgarian_holidayhours_location_text') !== false, 'Native language table');
$db->queries = [];
try {
    $repo->save('0 OR 1=1', 'Bulgarian', 'Test', 1, 0);
    ensure(false, 'Invalid ID accepted');
} catch (InvalidArgumentException $e) {}
ensure(count($db->queries) === 0, 'Invalid input must never query DB');
$db->fail = true;
try {
    $repo->save(0, 'Bulgarian', 'Test', 1, 0);
    ensure(false, 'Database failure ignored');
} catch (RuntimeException $e) {}
ensure(in_array('ROLLBACK', $db->queries, true), 'Transaction rolls back');
ensure(!in_array('COMMIT', $db->queries, true), 'No commit on failure');
ensure(!Publication::validInterval('800', 900), 'Reject non-integer intervals');
ensure(!Publication::isVisible('yes', 100, 200, 150), 'Reject non-boolean active flag');
ensure(!LocationRepository::validTitle([]), 'Reject array title');
echo "Compatibility tests passed on PHP ".PHP_VERSION.PHP_EOL;
