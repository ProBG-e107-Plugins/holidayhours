<?php
// CLI-only stand-in for class2.php in the disposable MariaDB test site.
// A standalone request has e_ADMIN_AREA, but no USER_AREA from header_default.php.
if (PHP_SAPI !== 'cli' || !getenv('HH_TEST_DSN')) { exit(1); }
define('e107_INIT', true);
define('e_ADMIN_AREA', $argv[1] === 'admin');
define('e_LANGUAGE', 'English');
define('MPREFIX', 'test_');
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['hh_language'] = 'Bulgarian';
define('ADMIN', in_array($argv[1], ['check','limited','disabled','single','main'], true));
function getperms($permission) { return $permission==='0' && $GLOBALS['argv'][1]!=='limited'; }
if (in_array($argv[1], ['check','limited','guest','disabled','single'], true)) { $_GET['hh_check']='1'; }

class e107
{
    private $pdo;
    private $statement;
    public static function isInstalled($name) { return $name === 'holidayhours'; }
    public static function getPlugPref($name) { return ['enabled' => $GLOBALS['argv'][1]==='disabled' ? 0 : 1]; }
    public static function getLanguage() { return new self(); }
    public function installed() { return ['English', 'Bulgarian']; }
    public static function getPref($key) {
        $prefs = ['sitelanguage' => 'English', 'multilanguage' => 1];
        if ($GLOBALS['argv'][1]==='single') { $prefs=['sitelanguage'=>'Bulgarian','multilanguage'=>0]; }
        return $prefs[$key];
    }
    public static function getDb() {
        $db = new self();
        $db->pdo = new PDO(getenv('HH_TEST_DSN'), getenv('HH_TEST_USER'), getenv('HH_TEST_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        return $db;
    }
    public function isTable($table, $language) { return true; }
    public function gen($sql) { $this->statement = $this->pdo->query($sql); return $this->statement !== false; }
    public function fetch() { return $this->statement->fetch(PDO::FETCH_ASSOC); }
}
