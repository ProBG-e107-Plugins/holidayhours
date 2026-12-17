<?php
require_once __DIR__.'/../includes/LocationRepository.php';
use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\LocationRepository;
function verify($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
$exists = static function ($table, $lang) { return $lang === '' || ($lang === 'Bulgarian' && $table !== 'holidayhours_day_text'); };
$t = new LanguageTables('English', ['English','Bulgarian','Russian','bad-name'], true, $exists);
verify($t->table('holidayhours_location_text','English') === 'holidayhours_location_text', 'Base table');
verify($t->table('holidayhours_location_text','Bulgarian') === 'lan_bulgarian_holidayhours_location_text', 'Native table');
verify($t->table('holidayhours_location_text','Russian') === null, 'No implicit fallback');
verify($t->table('holidayhours_location','English') === null, 'Shared table cannot be localized');
verify(!$t->ready('Bulgarian'), 'Incomplete native tables');
verify($t->ready('English'), 'Base tables available');
verify($t->candidates('Russian','strict') === ['Russian'], 'Strict mode');
verify($t->candidates('Russian','default') === ['Russian','English'], 'Default fallback');
verify(!LanguageTables::isTranslated(['location_language'=>'English'],'location_language','Bulgarian'), 'Copied row');
verify(LanguageTables::isTranslated(['location_language'=>'Bulgarian'],'location_language','Bulgarian'), 'Confirmed translation');
$single = new LanguageTables('Bulgarian',['English','Bulgarian'],false,$exists);
verify($single->languages() === ['Bulgarian'] && $single->table('holidayhours_location_text','English') === null, 'Single-language');
verify(LocationRepository::validTitle("София #1 '"), 'Unicode title');
verify(!LocationRepository::validTitle(str_repeat('а',256)), 'Title limit');
verify(!LocationRepository::validTitle(' '), 'Blank title');
echo "Language table tests passed\n";
