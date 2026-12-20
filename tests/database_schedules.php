<?php
// Disposable CI database only. Exercise actual MariaDB SQL; this is not an e107 integration test.
require_once __DIR__.'/../includes/ScheduleRepository.php';
require_once __DIR__.'/../includes/NoticeRepository.php';
require_once __DIR__.'/../includes/PublicNoticeRepository.php';
use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\ScheduleRepository;
use ProBG\HolidayHours\NoticeRepository;
use ProBG\HolidayHours\LocationRepository;
use ProBG\HolidayHours\PublicNoticeRepository;
use ProBG\HolidayHours\AdminScreen;

function dbCheck($ok,$message) { if (!$ok) { throw new RuntimeException($message); } }
class HHPdoTestDb {
    public $pdo;
    private $statement;
    public function __construct($pdo) { $this->pdo=$pdo; }
    public function isTable($table,$language) { return true; }
    public function gen($sql) { $this->statement=$this->pdo->query($sql); return $this->statement!==false; }
    public function fetch() { return $this->statement->fetch(PDO::FETCH_ASSOC); }
}
$dsn=getenv('HH_TEST_DSN');
if (!$dsn) { throw new RuntimeException('Disposable test database configuration is required'); }
$pdo=new PDO($dsn,getenv('HH_TEST_USER'),getenv('HH_TEST_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sql=file_get_contents(__DIR__.'/../holidayhours_sql.php');
$sql=preg_replace('/^<\?php exit; \?>\s*/','',$sql);
$sql=str_replace('CREATE TABLE `holidayhours_','CREATE TABLE `test_holidayhours_',$sql);
foreach (explode(';',$sql) as $statement) { if (trim($statement)!=='') { $pdo->exec($statement); } }
foreach (['notice','location','day'] as $type) {
    $pdo->exec("CREATE TABLE test_lan_bulgarian_holidayhours_".$type."_text LIKE test_holidayhours_".$type."_text");
}
$pdo->exec("CREATE TABLE test_lan_german_holidayhours_day_text LIKE test_holidayhours_day_text");
$db=new HHPdoTestDb($pdo);
$tables=new LanguageTables('English',['English','Bulgarian'],true,function($table,$language){return true;});
$loc=new LocationRepository($db,$tables,'test_');
$notices=new NoticeRepository($db,$tables,'test_');
$schedules=new ScheduleRepository($db,$tables,'test_');
$location=$loc->save(0,'English','Main store',1,0);
$notice=$notices->save(0,'English',['active'=>1,'start'=>100,'end'=>200,'priority'=>0,'title'=>'Holidays','intro'=>'','outro'=>'','button'=>''],[$location]);
$day=$schedules->save($notice,$location,0,'English','2026-12-24','custom','Morning & afternoon',[[540,720],[780,1080]]);
$schedules->save($notice,$location,$day,'Bulgarian','2026-12-24','custom','Празнично #1',[[540,720],[780,1080]]);
$en=$schedules->all($notice,$location,'English'); $bg=$schedules->all($notice,$location,'Bulgarian');
dbCheck($en[0]['day_note']==='Morning & afternoon' && $bg[0]['day_note']==='Празнично #1','Translations remain independent');
dbCheck($bg[0]['intervals']===[[540,720],[780,1080]],'Shared interval storage');
try {
    $schedules->save($notice,$location,0,'English','2026-12-24','closed','',[]);
    throw new LogicException('Duplicate date accepted');
} catch (InvalidArgumentException $e) {}
dbCheck(count($schedules->all($notice,$location,'English'))===1,'Duplicate leaves existing date intact');
$revision=(int)$pdo->query("SELECT notice_revision FROM test_holidayhours_notice WHERE notice_id=$notice")->fetchColumn();
$loc->save($location,'Bulgarian','Главен магазин',1,0);
dbCheck((int)$pdo->query("SELECT notice_revision FROM test_holidayhours_notice WHERE notice_id=$notice")->fetchColumn()===$revision+1,'Location revision');
$public=new PublicNoticeRepository($db,$tables,'test_');
$labels=function($lang){return true;};
$shown=$public->current('English','strict',150,$labels);
dbCheck($shown['language']==='English' && $shown['locations'][0]['days'][0]['intervals']===[['09:00','12:00'],['13:00','18:00']],'Live public ranges');
dbCheck($public->current('English','strict',99,$labels)===null && $public->current('English','strict',200,$labels)===null,'Publication bounds');
dbCheck($public->current('Bulgarian','strict',150,$labels)===null,'Do not mix untranslated notice');
$fallback=$public->current('Bulgarian','default',150,$labels);
dbCheck($fallback['language']==='English' && $fallback['locations'][0]['title']==='Main store','Whole-message fallback');
$notices->save($notice,'Bulgarian',['active'=>1,'start'=>100,'end'=>200,'priority'=>0,'title'=>'Празници','intro'=>'','outro'=>'','button'=>''],[$location]);
$shown=$public->current('Bulgarian','strict',150,$labels);
dbCheck($shown['language']==='Bulgarian' && $shown['locations'][0]['days'][0]['note']==='Празнично #1','Complete translated notice');

// Run the actual standalone script in a separate process because it calls exit.
$site = sys_get_temp_dir().'/hh-'.bin2hex(openssl_random_pseudo_bytes(12));
$plugin = $site.'/e107_plugins/holidayhours';
dbCheck(mkdir($plugin, 0700, true), 'Create temporary plugin directory');
try {
    copy(__DIR__.'/endpoint_bootstrap.php', $site.'/class2.php');
    copy(__DIR__.'/../public.php', $plugin.'/public.php');
    symlink(realpath(__DIR__.'/../includes'), $plugin.'/includes');
    symlink(realpath(__DIR__.'/../languages'), $plugin.'/languages');
    $now = time();
    $pdo->exec("UPDATE test_holidayhours_notice SET notice_start=$now-60, notice_end=$now+600 WHERE notice_id=$notice");
    $expected = $public->current('Bulgarian', 'strict', $now, $labels);
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($plugin.'/public.php');
    $response = json_decode(shell_exec($command.' public'), true);
    dbCheck(isset($response['notice']) && $response['notice'] === $expected &&
        $response['requestedLanguage'] === 'Bulgarian', 'Standalone Bulgarian endpoint without an HTML header');
    dbCheck(json_decode(shell_exec($command.' admin'), true) === ['notice'=>null], 'Exclude admin requests');
    foreach (['guest','limited','main'] as $mode) {
        $plain=json_decode(shell_exec($command.' '.$mode),true);
        dbCheck(!isset($plain['checks']) && $plain['notice']===$expected, 'No diagnostics for '.$mode);
    }
    $probe=json_decode(shell_exec($command.' check'),true);
    dbCheck($probe['checks'][0]['reason']==='ready' && !isset($probe['notice']), 'Authorized status only');
    $probe=json_decode(shell_exec($command.' disabled'),true);
    dbCheck($probe['checks'][0]['reason']==='disabled', 'Disabled in preferences');
    $probe=json_decode(shell_exec($command.' single'),true);
    dbCheck($probe['checks'][0]['reason']==='notice_text', 'Source-language marker mismatch');
    $pdo->exec("UPDATE test_holidayhours_location SET location_active=0 WHERE location_id=$location");
    $probe=json_decode(shell_exec($command.' check'),true);
    dbCheck($probe['checks'][0]['reason']==='location', 'Distinguish inactive location');
    dbCheck(json_decode(shell_exec($command.' guest'),true)===['notice'=>null], 'No leaked reason on empty response');
    $pdo->exec("UPDATE test_holidayhours_notice SET notice_show_hours=0 WHERE notice_id=$notice");
    $response=json_decode(shell_exec($command.' guest'),true);
    dbCheck($response['notice']['showHours']===false && $response['notice']['locations']===[] &&
        $response['notice']['title']===$expected['title'],'Public text only with an inactive location');
    $pdo->exec("UPDATE test_holidayhours_notice SET notice_show_hours=1 WHERE notice_id=$notice");
    $pdo->exec("UPDATE test_holidayhours_location SET location_active=1 WHERE location_id=$location");
} finally {
    $pdo->exec("UPDATE test_holidayhours_notice SET notice_start=100, notice_end=200 WHERE notice_id=$notice");
    unlink($plugin.'/languages');
    unlink($plugin.'/includes');
    unlink($plugin.'/public.php');
    unlink($site.'/class2.php');
    rmdir($plugin);
    rmdir($site.'/e107_plugins');
    rmdir($site);
}
$extra=$schedules->save($notice,$location,0,'English','2026-12-26','text','By appointment',[]);
dbCheck($public->current('Bulgarian','strict',150,$labels)===null,'Missing day translation hides whole notice');
$schedules->delete($notice,$location,$extra);
$loc->save($location,'Bulgarian','Главен магазин',0,0);
dbCheck($public->current('Bulgarian','strict',150,$labels)===null,'Inactive location is excluded');
$loc->save($location,'Bulgarian','Главен магазин',1,0);
$pdo->exec("INSERT INTO test_lan_german_holidayhours_day_text (day_id,day_language,day_note) VALUES ($day,'German','Test')");
$schedules->save($notice,$location,$day,'English','2026-12-25','closed','Closed',[]);
dbCheck(!$schedules->all($notice,$location,'English')[0]['intervals'],'Close clears intervals');
$schedules->delete($notice,$location,$day);
foreach (['test_holidayhours_day','test_holidayhours_interval','test_holidayhours_day_text','test_lan_bulgarian_holidayhours_day_text','test_lan_german_holidayhours_day_text'] as $table) {
    dbCheck((int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn()===0,'Cascading deletion: '.$table);
}
dbCheck($public->current('English','strict',150,$labels)===null,'No schedule means no public notice');
$checks=[];
$public->current('Bulgarian','strict',150,$labels,$checks);
dbCheck($checks[0]['reason']==='days', 'Active location with no days');
$public->current('Bulgarian','strict',200,$labels,$checks);
dbCheck($checks===[['reason'=>'period']], 'Period ended');
$closed=[];
foreach (range(24,31) as $date) {
    $closed[]=$schedules->save($notice,$location,0,'Bulgarian','2026-12-'.$date,'closed','',[]);
}
$holiday=$public->current('Bulgarian','strict',150,$labels,$checks);
dbCheck(count($holiday['locations'][0]['days'])===8 && $checks[0]['reason']==='ready', 'Eight closed days with blank notes');
foreach ($closed as $closedId) { $schedules->delete($notice,$location,$closedId); }
echo "MariaDB schedule and public notice integration checks passed\n";

// Exercise the same POST handlers over real MariaDB repositories.
require __DIR__.'/admin.php';
e107::$database=$db;
$auth=['language'=>'Bulgarian','e-token'=>e_TOKEN];
$create=new AdminScreen('locations','create',[]);
adminCheck($create->submit($auth+['id'=>'0','title'=>'Нова локация','sort'=>'1','active'=>'1']),'Create location through editor');
$newLocation=(string)$pdo->query('SELECT MAX(location_id) FROM test_holidayhours_location')->fetchColumn();
$create=new AdminScreen('main','create',[]);
$saved=$create->submit($auth+['id'=>'0','title'=>'Нова година','intro'=>'','outro'=>'','button'=>'OK',
    'active'=>'1','show_hours'=>'1','priority'=>'1','start'=>'2026-12-30T12:00','end'=>'2027-01-02T18:00',
    'clock'=>'site','timezone'=>'Europe/Sofia','locations'=>[$newLocation]]);
adminCheck($saved && strpos($saved['url'],'mode=schedule')!==false,'Save opens calendar');
parse_str(parse_url($saved['url'],PHP_URL_QUERY),$args);
$context=['notice'=>$args['notice'],'location'=>$newLocation];
$calendar=new AdminScreen('schedule','create',$context);
adminCheck($calendar->submit($auth+$context+['id'=>'0','date'=>'2026-12-31','day_mode'=>'custom','intervals'=>'10:00-14:00','note'=>'']),'Save calendar day');
$dayId=(string)$pdo->query('SELECT MAX(day_id) FROM test_holidayhours_day')->fetchColumn();
$context['id']=$dayId;
$editor=new AdminScreen('schedule','edit',$context);
// Toggle the existing notice without losing its selected location or holiday.
$edit=new AdminScreen('main','edit',['id'=>$args['notice']]);
$base=$auth+['id'=>$args['notice'],'title'=>'Нова година','intro'=>'Само текст','outro'=>'Край','button'=>'OK',
    'active'=>'1','priority'=>'1','start'=>'2026-12-30T12:00','end'=>'2027-01-02T18:00',
    'clock'=>'site','timezone'=>'Europe/Sofia'];
$at=strtotime('2026-12-31 10:00:00 UTC');
// The admin fixture uses Bulgarian as its base language and English as a translation.
$pdo->exec('CREATE TABLE test_lan_english_holidayhours_notice_text LIKE test_holidayhours_notice_text');
$sitePublic=new PublicNoticeRepository($db,LanguageTables::fromE107($db),'test_');
$original=$sitePublic->current('Bulgarian','strict',$at,$labels);
adminCheck($original['showHours'] && $original['locations'][0]['days'][0]['intervals']===[['10:00','14:00']],'Existing calendar is live');
adminCheck(!$edit->submit($base+['show_hours'=>'2']), 'Invalid flag');
adminCheck(!$edit->submit($base+['show_hours'=>'1']), 'Calendar requires a location');
adminCheck($edit->submit($base+['show_hours'=>'0']), 'Hide hours without posting locations');
$plain=$sitePublic->current('Bulgarian','strict',$at,$labels,$checks);
adminCheck($plain['showHours']===false && $plain['locations']===[] && $plain['intro']==='Само текст' &&
    $plain['revision']>$original['revision'] && $checks[0]['reason']==='ready','Hide calendar from public output');
adminCheck($sitePublic->current('English','strict',$at,$labels)===null,'Text-only translation is required');
adminCheck($sitePublic->current('English','default',$at,$labels)===$plain,'Whole text fallback');
adminCheck($sitePublic->current('Bulgarian','strict',$plain['end'],$labels)===null,'Text expires');
adminCheck(!$editor->submit($auth+$context+['date'=>'2026-12-31','day_mode'=>'normal','note'=>'']),'Reject stale calendar edit');
adminCheck($edit->submit($base+['show_hours'=>'1','locations'=>[$newLocation]]),'Re-enable saved hours');
$again=$sitePublic->current('Bulgarian','strict',$at,$labels);
adminCheck($again['showHours'] && $again['locations']===$original['locations'],'Original calendar restored');
adminCheck($editor->submit($auth+$context+['date'=>'2026-12-31','day_mode'=>'closed','note'=>'']),'Switch to closed');
$remove=new AdminScreen('schedule','remove',$context);
adminCheck($remove->submit($auth+$context+['confirm_delete'=>'1']),'Confirm deletion');
adminCheck((int)$pdo->query('SELECT COUNT(*) FROM test_holidayhours_day')->fetchColumn()===0,'No leftover days');
$only = new AdminScreen('main','create',[]);
$created = $only->submit(['id'=>'0','show_hours'=>'0']+$base);
adminCheck($created && strpos($created['url'],'mode=main')!==false,'Text creation returns to notices');
$plain=$sitePublic->current('Bulgarian','strict',$at,$labels);
adminCheck($plain['locations']===[] && $plain['showHours']===false && $plain['outro']==='Край','New notice needs no location or date');
adminCheck(strpos((new AdminScreen('main','list',[]))->render(),'Само текст')!==false,'Text indicator in list');

// Simulate upgrading an existing schema in the disposable MariaDB database.
require_once __DIR__.'/../holidayhours_setup.php';
$setup = new holidayhours_setup();
$pdo->exec('ALTER TABLE test_holidayhours_notice DROP COLUMN notice_show_hours');
$setup->refresh_post();
adminCheck((int)$pdo->query('SELECT MIN(notice_show_hours) FROM test_holidayhours_notice')->fetchColumn()===1,'Legacy notices retain schedules');
$pdo->exec('UPDATE test_holidayhours_notice SET notice_show_hours=0 WHERE notice_id='.$plain['id']);
$setup->refresh_post();
adminCheck($sitePublic->current('Bulgarian','strict',$at,$labels)===$plain,'A second refresh preserves the toggle');
echo "Admin MariaDB checks passed\n";
