<?php
require_once __DIR__.'/../../class2.php';
if (!getperms('0')) { e107::redirect('admin'); exit; }
e107::lan('holidayhours','global',true);
e107::lan('holidayhours','admin',true);
require_once __DIR__.'/includes/Settings.php';
require_once e_ADMIN.'auth.php';
use ProBG\HolidayHours\Settings;

function hh_settings_escape($value) { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$h='hh_settings_escape';
$token=defined('e_TOKEN')?(string)e_TOKEN:'';
$config=e107::getPlugConfig('holidayhours');
$raw=$config->getPref();
$prefs=Settings::read(is_array($raw)?$raw:[]);
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $provided=isset($_POST['e-token'])?$_POST['e-token']:null;
    if (!$token||!is_string($provided)||!hash_equals($token,$provided)) { $msg=LAN_PLUGIN_HOLIDAYHOURS_LOCATION_INVALID; }
    else {
        try {
            $values=Settings::validate($_POST);
            foreach ($values as $key=>$value) { $config->set($key,$value); }
            if ($config->save(false,false,false)===false) { throw new RuntimeException('Save failed'); }
            $prefs=$values;
            $msg=LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_SAVED;
        } catch (Exception $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_ERROR; }
          catch (Error $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_ERROR; }
    }
}
$html='<p><a href="admin_config.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</a> | <a href="admin_notices.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICES).'</a> | <a href="admin_schedule.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE).'</a></p>';
if ($msg!=='') { $html.='<p role="status">'.$h($msg).'</p>'; }
$html.='<form class="well" method="post" action="admin_settings.php"><input type="hidden" name="e-token" value="'.$h($token).'">';
$yesno=[0=>LAN_NO,1=>LAN_YES];
$selects=[
    'enabled'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_ENABLE,$yesno],
    'frequency'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_FREQUENCY,[
        'always'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_ALWAYS,'session'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_SESSION,
        'day'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_DAY,'week'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_WEEK,
        'custom'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_CUSTOM,'notice'=>LAN_PLUGIN_HOLIDAYHOURS_FREQUENCY_NOTICE]],
    'reopen_on_revision'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_REVISION,$yesno],
    'dismissal_per_language'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_PER_LANGUAGE,$yesno],
    'missing_translation'=>[LAN_PLUGIN_HOLIDAYHOURS_MISSING_TRANSLATION,[
        'strict'=>LAN_PLUGIN_HOLIDAYHOURS_STRICT,'default'=>LAN_PLUGIN_HOLIDAYHOURS_DEFAULT_LANGUAGE,'english'=>LAN_PLUGIN_HOLIDAYHOURS_ENGLISH]],
];
foreach ($selects as $key=>$field) {
    $html.='<label for="hh-'.$key.'">'.$h($field[0]).'</label><select class="form-control" id="hh-'.$key.'" name="'.$key.'">';
    foreach ($field[1] as $v=>$label) {
        $html.='<option value="'.$h($v).'"'.((string)$prefs[$key]===(string)$v?' selected':'').'>'.$h($label).'</option>';
    }
    $html.='</select>';
}
foreach ([
    'frequency_hours'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_HOURS,1,8760],
    'delay_seconds'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_DELAY,0,60],
    'modal_width'=>[LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_WIDTH,320,960]
] as $key=>$field) {
    $html.='<label for="hh-'.$key.'">'.$h($field[0]).'</label><input id="hh-'.$key.'" name="'.$key.'" class="form-control" type="number" min="'.$field[1].'" max="'.$field[2].'" required value="'.$h($prefs[$key]).'">';
}
$html.='<h3>'.$h(LAN_PLUGIN_HOLIDAYHOURS_DESIGN).'</h3>';
foreach (['modal_background'=>LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_BG,'modal_text'=>LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_TEXT,
    'button_background'=>LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_BUTTON_BG,'button_text'=>LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_BUTTON_TEXT] as $key=>$label) {
    $html.='<label for="hh-'.$key.'">'.$h($label).'</label><input class="form-control" type="color" id="hh-'.$key.'" name="'.$key.'" value="'.$h($prefs[$key]).'">';
}
$html.='<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_COOKIE_HELP).'</p><p><code>{HOLIDAYHOURS_BUTTON}</code> – '.$h(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS_SHORTCODE).'</p><button class="btn btn-primary" type="submit">'.$h(LAN_SAVE).'</button></form>';
e107::getRender()->tablerender(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS,$html);
require_once e_ADMIN.'footer.php';
