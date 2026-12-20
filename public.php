<?php
define('e_NOCACHE',true);
require_once __DIR__.'/../../class2.php';
require_once __DIR__.'/includes/Settings.php';
require_once __DIR__.'/includes/PublicNoticeRepository.php';

use ProBG\HolidayHours\Settings;
use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\PublicNoticeRepository;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private, max-age=0, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');
header_remove('ETag');

if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); header('Allow: GET'); echo '{"notice":null}'; exit; }

function hh_public_labels_path($language)
{
    if (!is_string($language)||!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/D',$language)) { return null; }
    $path=__DIR__.'/languages/'.$language.'/'.$language.'_front.php';
    return is_readable($path)?$path:null;
}
$result=['notice'=>null];
try {
    // class2.php sets e_ADMIN_AREA. USER_AREA normally arrives only with the HTML header.
    if (defined('e_ADMIN_AREA') && !e_ADMIN_AREA && (!defined('USER_AREA') || USER_AREA) &&
        e107::isInstalled('holidayhours')) {
        $raw=e107::getPlugPref('holidayhours');
        $settings=Settings::read(is_array($raw)?$raw:[]);
        if ($settings['enabled']===1) {
            $db=e107::getDb();
            $tables=LanguageTables::fromE107($db);
            $requested=isset($_GET['hh_language'])?$_GET['hh_language']:e_LANGUAGE;
            $repo=new PublicNoticeRepository($db,$tables,MPREFIX);
            $now=time();
            $notice=$repo->current($requested,$settings['missing_translation'],$now,static function($language){
                return hh_public_labels_path($language)!==null;
            });
            if ($notice!==null) {
                require_once hh_public_labels_path($notice['language']);
                $result=[
                    'notice'=>$notice,
                    'requestedLanguage'=>$requested,
                    'serverNow'=>$now,
                    'settings'=>$settings,
                    'labels'=>['title'=>LAN_PLUGIN_HOLIDAYHOURS_TITLE,'close'=>LAN_PLUGIN_HOLIDAYHOURS_CLOSE,
                        'ok'=>LAN_PLUGIN_HOLIDAYHOURS_OK,'closed'=>LAN_PLUGIN_HOLIDAYHOURS_CLOSED,
                        'normal'=>LAN_PLUGIN_HOLIDAYHOURS_NORMAL],
                ];
            }
        }
    }
} catch (Exception $e) { http_response_code(503); $result=['notice'=>null]; }
  catch (Error $e) { http_response_code(503); $result=['notice'=>null]; }
$json=json_encode($result,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
echo $json===false?'{"notice":null}':$json;
exit;
