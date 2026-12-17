<?php
require_once __DIR__.'/../includes/NoticeRepository.php';
use ProBG\HolidayHours\NoticeRepository;
use ProBG\HolidayHours\LanguageTables;
function expectNotice($ok,$msg) { if (!$ok) { throw new RuntimeException($msg); } }
expectNotice(NoticeRepository::parseUtc('2026-12-24T12:00')===1798113600,'UTC parsing');
expectNotice(NoticeRepository::parseUtc('2026-02-30T12:00')===null,'Invalid date');
expectNotice(NoticeRepository::parseUtc('2026-12-24T24:00')===null,'Invalid time');
expectNotice(NoticeRepository::parseUtc([])===null,'Invalid type');
class HHNoticeDb {
    public $queries=[]; public $rows=[]; public $fail=false;
    public function gen($sql) {
        $this->queries[]=$sql; $this->rows=[];
        if (strpos($sql,'SELECT location_id FROM')===0) { $this->rows=[['location_id'=>1]]; }
        if (strpos($sql,'SELECT LAST_INSERT_ID()')===0) { $this->rows=[['new_id'=>5]]; }
        return !($this->fail && strpos($sql,'ON DUPLICATE KEY UPDATE')!==false);
    }
    public function fetch() { return array_shift($this->rows); }
}
$db=new HHNoticeDb();
$t=new LanguageTables('English',['English','Bulgarian'],true,function($table,$lang){return true;});
$r=new NoticeRepository($db,$t,'e107_');
$data=['active'=>1,'start'=>100,'end'=>200,'priority'=>1,'title'=>'Празници','intro'=>'','outro'=>'','button'=>''];
expectNotice($r->save(0,'Bulgarian',$data,[1])===5,'Create notice');
expectNotice(in_array('COMMIT',$db->queries,true),'Commit');
expectNotice(strpos(implode("\n",$db->queries),'e107_lan_bulgarian_holidayhours_notice_text')!==false,'Native language');
$db->queries=[];
try { $r->save(0,'Bulgarian',$data,['1 OR 1=1']); expectNotice(false,'Invalid ID'); } catch(InvalidArgumentException $e) {}
expectNotice(!$db->queries,'Invalid input no SQL');
$db->fail=true;
try { $r->save(0,'Bulgarian',$data,[1]); expectNotice(false,'Expected failure'); } catch(RuntimeException $e) {}
expectNotice(in_array('ROLLBACK',$db->queries,true),'Rollback');
echo "Notice tests passed\n";
