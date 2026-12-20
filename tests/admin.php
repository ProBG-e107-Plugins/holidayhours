<?php
// CLI fixture for the actual screen renderer, not a full e107 boot.
if (PHP_SAPI!=='cli') { exit; }
define('e107_INIT',true);
define('MPREFIX','test_');
define('e_TOKEN','fixture-token');
define('LAN_YES','Yes');
define('LAN_NO','No');
require_once __DIR__.'/../languages/Bulgarian/Bulgarian_admin.php';
require_once __DIR__.'/../includes/AdminScreen.php';
use ProBG\HolidayHours\AdminScreen;

class e107
{
    public static $database;
    public static function getDb() { return self::$database; }
    public static function getLanguage() { return new self(); }
    public static function getForm() { return new self(); }
    public function token() { return '<input type="hidden" name="e-token" value="fixture-token">'; }
    public function installed() { return ['Bulgarian','English']; }
    public static function getPref($key) {
        $p=['timezone'=>'Europe/Sofia','multilanguage'=>1,'sitelanguage'=>'Bulgarian'];
        return $p[$key];
    }
    public static function getPlugPref($name) { return []; }
}

class AdminFixtureDb
{
    public $rows = [];
    public $empty = false;
    public $writes = 0;
    public function isTable($table,$language) { return true; }
    public function fetch() { return array_shift($this->rows); }
    public function gen($sql) {
        $this->rows = [];
        if (strpos($sql,'SELECT ')!==0) { $this->writes++; return false; }
        if ($this->empty) { return true; }
        if (strpos($sql,'SELECT l.location_id')===0) {
            foreach ([3=>'София',4=>'Пловдив'] as $id=>$name) {
                $this->rows[]=['location_id'=>$id,'location_title'=>$name,'location_language'=>'Bulgarian','location_active'=>1,'location_order'=>0];
            }
        } elseif (strpos($sql,'SELECT n.*')===0) {
            $this->rows[]=['notice_id'=>5,'notice_title'=>'Коледа <b>2026</b>','notice_language'=>'Bulgarian',
                'notice_intro'=>'Intro','notice_outro'=>'Outro','notice_button'=>'OK','notice_priority'=>1,
                'notice_start'=>1798106400,'notice_end'=>1798113600,'notice_active'=>1];
        } elseif (strpos($sql,'SELECT notice_id,location_id')===0) {
            $this->rows=[['notice_id'=>5,'location_id'=>3],['notice_id'=>5,'location_id'=>4]];
        } elseif (strpos($sql,'SELECT d.*')===0) {
            $this->rows[]=['day_id'=>7,'day_date'=>'2026-12-24','day_language'=>'Bulgarian','day_mode'=>'custom','day_note'=>'note'];
        } elseif (strpos($sql,'SELECT i.day_id')===0) {
            $this->rows[]=['day_id'=>7,'interval_start'=>540,'interval_end'=>1080];
        }
        return true;
    }
}

function adminCheck($ok,$msg) { if (!$ok) { throw new RuntimeException($msg); } }
e107::$database = new AdminFixtureDb();
$scope = ['notice'=>'5','location'=>'3'];
$views = [];
foreach ([
    ['main','list',[]],['main','create',[]],['main','edit',['id'=>'5']],
    ['locations','list',[]],['locations','edit',['id'=>'3']],['locations','create',[]],
    ['schedule','list',$scope],['schedule','create',$scope],['schedule','edit',$scope+['id'=>'7']],
    ['schedule','remove',$scope+['id'=>'7']],['settings','prefs',[]],
] as $route) {
    list($mode,$action,$query)=$route;
    $key=$mode.'/'.$action;
    $screen=new AdminScreen($mode,$action,$query);
    $html=$screen->render();
    $views[$key]=$html;
    adminCheck(strpos($html,'<b>2026</b>')===false,'Unescaped title');
    adminCheck(strpos($html,'role="alert"')===false,'Unexpected error on '.$key);
    adminCheck(substr_count($html,'method="post"')===($action==='list'?0:1),'Single form on '.$key);
    if ($action==='list') { adminCheck(strpos($html,'adminlist')!==false,'Missing table on '.$key); }
    else { adminCheck(strpos($html,'name="e-token"')!==false,'Missing token on '.$key); }
    adminCheck(!$screen->submit(['e-token'=>'wrong']),'Invalid token on '.$key);
}
adminCheck(strpos($views['schedule/list'],'09:00-18:00')!==false,'Hours in list');
adminCheck(strpos($views['schedule/list'],'location=4')!==false,'Other location tab');
adminCheck(strpos($views['main/edit'],'2026-12-24T12:00')!==false,'Local time in edit');
adminCheck(substr_count($views['main/edit'],' checked')===2,'Assigned locations');
adminCheck(strpos($views['locations/edit'],'Пловдив')===false,'Only one record in editor');
adminCheck(strpos($views['schedule/remove'],'name="confirm_delete"')!==false,'Deletion needs confirmation');
$remove=new AdminScreen('schedule','remove',$scope+['id'=>'7']);
$post=['e-token'=>e_TOKEN,'language'=>'Bulgarian','id'=>'7']+$scope;
adminCheck(!$remove->submit($post),'No deletion without confirmation');
adminCheck(!$remove->submit(['location'=>'4','confirm_delete'=>'1']+$post),'No cross-location deletion');
$bad=new AdminScreen('main','create',[]);
adminCheck(!$bad->submit(['e-token'=>e_TOKEN,'language'=>'Bulgarian','id'=>'0','clock'=>'site','timezone'=>'Europe/Sofia',
    'start'=>'2026-12-24T12:00','end'=>'2026-12-24T11:00','title'=>'A & B']),'Bad period');
adminCheck(strpos($bad->render(),'A &amp; B')!==false,'Retain failed submission');
adminCheck(e107::$database->writes===0,'Invalid requests must not write');
e107::$database->empty=true;
$emptyList=(new AdminScreen('main','list',[]))->render();
adminCheck(strpos($emptyList,'mode=locations&amp;action=create')!==false,'First location');
adminCheck(strpos($emptyList,'mode=main&amp;action=create')!==false,'Allow a notice before creating locations');
$emptyCreate=(new AdminScreen('main','create',[]))->render();
adminCheck(strpos($emptyCreate,'name="show_hours" id="hh-show_hours"><option value="0" selected')!==false,'Default to text if no locations exist');
if (isset($argv[1]) && $argv[1]==='--json') { echo json_encode($views); }
else { echo "Admin screen tests passed\n"; }
