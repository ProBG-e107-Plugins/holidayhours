<?php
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
