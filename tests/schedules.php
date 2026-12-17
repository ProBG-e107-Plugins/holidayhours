<?php
require_once __DIR__.'/../includes/ScheduleRepository.php';
use ProBG\HolidayHours\ScheduleRepository;
use ProBG\HolidayHours\LanguageTables;

function checkSchedule($ok,$msg) { if (!$ok) { throw new RuntimeException($msg); } }
function rejectsSchedule($fn) {
    try { call_user_func($fn); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Invalid schedule accepted');
}
checkSchedule(ScheduleRepository::validDate('2028-02-29'),'Leap day');
foreach (['2026-02-29','2026-04-31','2026-1-01','0000-01-01',[]] as $date) {
    checkSchedule(!ScheduleRepository::validDate($date),'Invalid date');
}
checkSchedule(ScheduleRepository::parseIntervals("13:00-18:00\r\n09:00-12:00\n") === [[540,720],[780,1080]],'Sorted split hours');
checkSchedule(ScheduleRepository::parseIntervals("00:00-12:00\n12:00-24:00") === [[0,720],[720,1440]],'Touching intervals and 24:00');
checkSchedule(ScheduleRepository::formatMinute(1440)==='24:00','Display midnight end');
foreach (['09:00-09:00','22:00-02:00','24:00-24:00','09:60-12:00','09:00-24:01',"09:00-12:00\n11:59-13:00",[]] as $input) {
    rejectsSchedule(function() use ($input) { ScheduleRepository::parseIntervals($input); });
}
rejectsSchedule(function(){ ScheduleRepository::normalizeIntervals([['540',720]]); });

class HHScheduleDb {
    public $queries=[];
    public $rows=[];
    public $duplicate=false;
    public $assigned=true;
    public $owned=true;
    public $failContains='';
    public function gen($sql) {
        $this->queries[]=$sql; $this->rows=[];
        if ($this->failContains!=='' && strpos($sql,$this->failContains)!==false) { return false; }
        if (strpos($sql,'SELECT notice_id FROM')===0) { $this->rows=[['notice_id'=>2]]; }
        if (strpos($sql,'SELECT location_id FROM')===0 && $this->assigned) { $this->rows=[['location_id'=>3]]; }
        if (strpos($sql,'SELECT day_id FROM')===0 && strpos($sql,'FOR UPDATE')!==false && $this->owned) { $this->rows=[['day_id'=>4]]; }
        if (strpos($sql,'SELECT day_id FROM')===0 && strpos($sql,'LIMIT 1')!==false && $this->duplicate) { $this->rows=[['day_id'=>9]]; }
        if (strpos($sql,'SELECT LAST_INSERT_ID()')===0) { $this->rows=[['new_id'=>4]]; }
        if ($sql==='SHOW TABLES') { $this->rows=[['table'=>'e107_holidayhours_day_text'],['table'=>'e107_lan_bulgarian_holidayhours_day_text'],['table'=>'e107_lan_german_holidayhours_day_text'],['table'=>'other_lan_bulgarian_holidayhours_day_text'],['table'=>'e107_lan_english_holidayhours_notice_text']]; }
        if (strpos($sql,'SELECT d.*,')===0) {
            $this->rows=[['day_id'=>4,'day_language'=>'English','day_note'=>'Copied note'],['day_id'=>5,'day_language'=>'Bulgarian','day_note'=>'Превод']];
        }
        if (strpos($sql,'SELECT i.day_id,')===0) { $this->rows=[['day_id'=>4,'interval_start'=>540,'interval_end'=>720]]; }
        return true;
    }
    public function fetch() { return array_shift($this->rows); }
}
$db=new HHScheduleDb();
$t=new LanguageTables('English',['English','Bulgarian'],true,function($table,$lang){return true;});
$r=new ScheduleRepository($db,$t,'e107_');
checkSchedule($r->save(2,3,0,'Bulgarian','2026-12-24','custom','До обяд',[[540,720]])===4,'Create date');
$sql=implode("\n",$db->queries);
checkSchedule(strpos($sql,'e107_lan_bulgarian_holidayhours_day_text')!==false,'Use physical language table');
checkSchedule(strpos($sql,'VALUES (4,540,720)')!==false,'Insert interval');
checkSchedule(strpos($sql,'notice_revision=notice_revision+1')!==false && end($db->queries)==='COMMIT','Revise and commit');
$db->queries=[];
rejectsSchedule(function() use($r){$r->save(2,3,0,'Bulgarian','2026-12-24','closed','',[[540,720]]);});
rejectsSchedule(function() use($r){$r->save(2,3,0,'Bulgarian','2026-12-24','text','',[]);});
rejectsSchedule(function() use($r){$r->save(2,3,0,'Bulgarian','2026-12-24','custom','',[]);});
rejectsSchedule(function() use($r){$r->save('2 OR 1=1',3,0,'Bulgarian','2026-12-24','closed','',[]);});
checkSchedule(!$db->queries,'Reject invalid input before SQL');
$db->duplicate=true;
rejectsSchedule(function() use($r){$r->save(2,3,0,'Bulgarian','2026-12-24','closed','',[]);});
checkSchedule(end($db->queries)==='ROLLBACK','Duplicate rollback');
$db->duplicate=false; $db->assigned=false;
rejectsSchedule(function() use($r){$r->save(2,3,0,'Bulgarian','2026-12-24','closed','',[]);});
checkSchedule(end($db->queries)==='ROLLBACK','Unassigned location rollback');
$db->assigned=true; $db->owned=false;
rejectsSchedule(function() use($r){$r->delete(2,3,4);});
checkSchedule(end($db->queries)==='ROLLBACK','Cross-scope deletion rejected');
$db->owned=true; $db->failContains='INSERT INTO `e107_holidayhours_interval`';
try {
    $r->save(2,3,4,'Bulgarian','2026-12-24','custom','',[[540,720]]);
    throw new LogicException('Expected interval failure');
} catch (RuntimeException $e) {}
checkSchedule(end($db->queries)==='ROLLBACK','Interval write failure rollback');
$db->failContains=''; $db->queries=[];
$rows=$r->all(2,3,'Bulgarian');
checkSchedule($rows[0]['day_note']==='' && $rows[1]['day_note']==='Превод','No implicit translation');
checkSchedule($rows[0]['intervals']===[[540,720]],'Read intervals');
$db->queries=[]; $r->delete(2,3,4);
$sql=implode("\n",$db->queries);
checkSchedule(strpos($sql,'DELETE FROM `e107_lan_bulgarian_holidayhours_day_text`')!==false,'Delete current translation');
checkSchedule(strpos($sql,'DELETE FROM `e107_lan_german_holidayhours_day_text`')!==false,'Delete disabled language translation');
checkSchedule(strpos($sql,'DELETE FROM `other_')===false && strpos($sql,'DELETE FROM `e107_lan_english_holidayhours_notice_text`')===false,'Do not touch unrelated tables');
checkSchedule(strpos($sql,'DELETE FROM `e107_holidayhours_interval`')!==false && end($db->queries)==='COMMIT','Delete related intervals and commit');
echo "Schedule tests passed\n";
