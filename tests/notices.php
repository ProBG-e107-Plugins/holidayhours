<?php
require_once __DIR__.'/../includes/NoticeRepository.php';
use ProBG\HolidayHours\NoticeRepository;
use ProBG\HolidayHours\LanguageTables;
function expectNotice($ok,$msg) { if (!$ok) { throw new RuntimeException($msg); } }
expectNotice(NoticeRepository::parseUtc('2026-12-24T12:00')===1798113600,'UTC parsing');
expectNotice(NoticeRepository::parseUtc('2026-02-30T12:00')===null,'Invalid date');
expectNotice(NoticeRepository::parseUtc('2026-12-24T24:00')===null,'Invalid time');
expectNotice(NoticeRepository::parseUtc([])===null,'Invalid type');
$sofia=NoticeRepository::siteTimezone('Europe/Sofia');
expectNotice(NoticeRepository::parseLocal('2026-12-24T12:00',$sofia)===1798106400,'Sofia winter UTC+2');
expectNotice(NoticeRepository::parseLocal('2026-07-24T12:00',$sofia)===strtotime('2026-07-24T09:00:00Z'),'Sofia summer UTC+3');
expectNotice(NoticeRepository::formatLocal(1798106400,$sofia)==='2026-12-24T12:00','Existing timestamp round trip');
expectNotice(NoticeRepository::parseLocal('2026-03-29T03:30',$sofia)===null,'DST gap rejected');
expectNotice(NoticeRepository::parseLocal('2026-10-25T03:30',$sofia)===null,'DST fold rejected');
expectNotice(NoticeRepository::parseUtc('2026-10-25T00:30')===strtotime('2026-10-25T00:30:00Z'),'UTC resolves fold explicitly');
expectNotice(NoticeRepository::formatLocal(0,$sofia)==='','Unset timestamp');
expectNotice(NoticeRepository::siteTimezone('Invalid/Timezone')->getName()==='UTC','Invalid site timezone falls back');
expectNotice(NoticeRepository::siteTimezone(null)->getName()==='UTC','Missing site timezone falls back');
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
