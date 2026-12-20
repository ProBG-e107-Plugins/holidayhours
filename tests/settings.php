<?php
if (PHP_SAPI !== 'cli') { exit; }
require_once __DIR__.'/../includes/Settings.php';
use ProBG\HolidayHours\Settings;
function checkSettings($ok,$msg){if(!$ok){throw new RuntimeException($msg);}}
$d=Settings::read([]);
checkSettings($d['enabled']===0&&$d['frequency']==='session'&&$d['delay_seconds']===1,'Safe defaults');
$p=Settings::validate(array_merge($d,['enabled'=>'1','frequency'=>'custom','frequency_hours'=>'72','modal_background'=>'#FFFFFF']));
checkSettings($p['enabled']===1&&$p['frequency_hours']===72&&$p['modal_background']==='#ffffff','Normalize posted values');
foreach ([
    ['enabled'=>[]],['frequency'=>'unknown'],['frequency_hours'=>'0'],['frequency_hours'=>'8761'],
    ['delay_seconds'=>61],['modal_width'=>200],['modal_background'=>'url(https://example.com)'],
    ['modal_text'=>'#ffffff'],['button_text'=>'#1d4ed8'],['missing_translation'=>'other']
] as $invalid) {
    try { Settings::validate(array_merge($d,$invalid)); throw new LogicException('Invalid setting accepted'); }
    catch (InvalidArgumentException $e) {}
}
checkSettings(Settings::read(['enabled'=>'yes','modal_width'=>[],'modal_text'=>'#ffffff'])===$d,'Invalid stored values use defaults');
echo "Settings tests passed\n";

// Model the e107 setup hooks and the XML preference step used by Plugin Manager.
define('e107_INIT', true);
define('MPREFIX','test_');
require_once __DIR__.'/../holidayhours_setup.php';

class HolidayHoursTestConfig
{
    public $values = [];
    public $writes = 0;
    public function getPref() { return $this->values; }
    public function add($key, $value) {
        checkSettings(!array_key_exists($key, $this->values), 'Only missing keys may be added');
        $this->values[$key] = $value;
    }
    public function remove($key) { unset($this->values[$key]); }
    public function save($fromPost, $force, $messages) {
        checkSettings(!$fromPost && !$force && !$messages, 'Setup must not merge POST or force writes');
        $this->writes++;
        return 1;
    }
}

class e107
{
    public static $config;
    public static function getDb() { return new self(); }
    public function gen($sql) {
        checkSettings(strpos($sql,'SHOW COLUMNS')===0, 'No schema write on a current installation');
        return 1;
    }
    public function fetch() { return ['Field'=>'notice_show_hours']; }
    public static function getPlugConfig($name) {
        checkSettings($name === 'holidayhours', 'Use the plugin preference namespace');
        return self::$config;
    }
}

function runHolidayHoursSetup($action)
{
    $setup = new holidayhours_setup();
    $pre = $action.'_pre';
    $post = $action.'_post';
    if (method_exists($setup, $pre)) { $setup->$pre(); }
    if ($action === 'refresh') {
        $xml = simplexml_load_file(__DIR__.'/../plugin.xml');
        checkSettings($xml !== false, 'Readable manifest');
        // XmlPrefs(refresh) overwrites every existing key listed here.
        foreach ($xml->xpath('/e107Plugin/pluginPrefs/pref') as $pref) {
            $key = (string) $pref['name'];
            checkSettings(!array_key_exists($key, Settings::DEFAULTS), 'Refresh would reset '.$key);
        }
    }
    if (method_exists($setup, $post)) { $setup->$post(); }
}

$config = e107::$config = new HolidayHoursTestConfig();
runHolidayHoursSetup('install');
checkSettings($config->values === Settings::DEFAULTS && $config->writes === 1, 'Initial defaults');
$custom = Settings::validate(array_merge(Settings::DEFAULTS, [
    'enabled'=>1, 'delay_seconds'=>0, 'frequency'=>'custom', 'frequency_hours'=>72,
    'reopen_on_revision'=>0, 'dismissal_per_language'=>0, 'missing_translation'=>'default',
    'modal_width'=>800, 'modal_background'=>'#eeeeee', 'modal_text'=>'#000000',
    'button_background'=>'#036336', 'button_text'=>'#eeeeee',
]));
$custom['delay_seconds'] = '0';
$custom['unrelated'] = 'keep';
$config->values = $custom;
runHolidayHoursSetup('refresh');
runHolidayHoursSetup('refresh');
runHolidayHoursSetup('upgrade');
checkSettings($config->values === $custom && $config->writes === 1, 'Repeated Git pulls and upgrade preserve all settings');
unset($config->values['frequency_hours']);
runHolidayHoursSetup('upgrade');
unset($custom['frequency_hours']);
$custom['frequency_hours'] = Settings::DEFAULTS['frequency_hours'];
checkSettings($config->values === $custom && $config->writes === 2, 'Only seed missing preferences');
runHolidayHoursSetup('uninstall');
checkSettings($config->values === ['unrelated'=>'keep'], 'Remove only plugin-owned keys');
echo "Preference lifecycle checks passed\n";
