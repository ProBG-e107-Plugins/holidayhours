<?php
require_once __DIR__.'/../../class2.php';
if (!getperms('0')) { e107::redirect('admin'); exit; }
e107::lan('holidayhours','global',true);
e107::lan('holidayhours','admin',true);
require_once __DIR__.'/includes/NoticeRepository.php';
require_once e_ADMIN.'auth.php';
use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\LocationRepository;
use ProBG\HolidayHours\NoticeRepository;
function hh_notice_escape($v) { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function hh_notice_int($v,$min=0) { return filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>2147483647]]); }
$h='hh_notice_escape';
$db=e107::getDb(); $tables=LanguageTables::fromE107($db); $languages=$tables->languages();
$post=$_SERVER['REQUEST_METHOD']==='POST';
$input=$post?$_POST:$_GET;
$siteTimezone=NoticeRepository::siteTimezone(e107::getPref('timezone'));
$clock=isset($input['clock'])&&$input['clock']==='utc'?'utc':'site';
$timezone=$clock==='utc'?new DateTimeZone('UTC'):$siteTimezone;
$clockName=$timezone->getName();
$requested=isset($input['language'])?$input['language']:$tables->baseLanguage();
$lang=is_string($requested)&&in_array($requested,$languages,true)?$requested:$tables->baseLanguage();
$token=defined('e_TOKEN')?(string)e_TOKEN:'';
$repo=new NoticeRepository($db,$tables,MPREFIX);
$msg='';
if ($post) {
    $provided=isset($_POST['e-token'])?$_POST['e-token']:null;
    if (!$token || !is_string($provided) || !hash_equals($token,$provided) || $requested!==$lang || !$tables->ready($lang)) {
        $msg=LAN_PLUGIN_HOLIDAYHOURS_LOCATION_INVALID;
    } else {
        try {
            $id=hh_notice_int(isset($_POST['id'])?$_POST['id']:null);
            $data=[];
            foreach (['title','intro','outro','button'] as $key) { $data[$key]=isset($_POST[$key])?$_POST[$key]:null; }
            $data['active']=hh_notice_int(isset($_POST['active'])?$_POST['active']:null);
            $data['priority']=hh_notice_int(isset($_POST['priority'])?$_POST['priority']:null);
            if (!isset($_POST['clock'],$_POST['timezone']) || $_POST['clock']!==$clock || $_POST['timezone']!==$clockName) {
                throw new InvalidArgumentException('Publication timezone changed; reload form');
            }
            foreach (['start','end'] as $key) {
                $data[$key]=NoticeRepository::parseLocal(isset($_POST[$key])?$_POST[$key]:null,$timezone);
                if ($data[$key]===null) { throw new InvalidArgumentException('Invalid or ambiguous publication time'); }
            }
            $locations=[];
            if (!isset($_POST['locations']) || !is_array($_POST['locations'])) { throw new InvalidArgumentException('Locations required'); }
            foreach ($_POST['locations'] as $v) { $locations[]=hh_notice_int($v,1); }
            $repo->save($id,$lang,$data,$locations);
            $msg=LAN_PLUGIN_HOLIDAYHOURS_NOTICE_SAVED;
        } catch (Exception $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ERROR; }
          catch (Error $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ERROR; }
    }
}
$html='<p><a href="admin_config.php?language='.rawurlencode($lang).'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</a> | <a href="admin_settings.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS).'</a></p>';
if ($msg!=='') { $html.='<p role="status">'.$h($msg).'</p>'; }
$html.='<form method="get" action="admin_notices.php"><input type="hidden" name="clock" value="'.$h($clock).'"><label for="hh-lang">'.$h(LAN_PLUGIN_HOLIDAYHOURS_CONTENT_LANGUAGE).'</label> <select class="form-control" id="hh-lang" name="language">';
foreach ($languages as $l) { $html.='<option value="'.$h($l).'"'.($l===$lang?' selected':'').'>'.$h($l).'</option>'; }
$html.='</select><button class="btn btn-default" type="submit">'.$h(LAN_GO).'</button></form>';
if (!$tables->ready($lang)) { $html.='<p class="alert alert-warning">'.$h(LAN_PLUGIN_HOLIDAYHOURS_TABLES_MISSING).'</p>'; }
else {
    try {
        $locations=(new LocationRepository($db,$tables,MPREFIX))->all($lang);
        $rows=$repo->all($lang);
        $rows[]=['notice_id'=>0,'notice_title'=>'','notice_intro'=>'','notice_outro'=>'','notice_button'=>'','notice_start'=>0,'notice_end'=>0,'notice_priority'=>0,'notice_active'=>0,'locations'=>[]];
        $html.='<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICE_HELP).'</p><p><strong>'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICE_TIMEZONE).':</strong> '.$h($clockName).' · <a href="admin_notices.php?language='.rawurlencode($lang).'&amp;clock='.($clock==='utc'?'site':'utc').'">'.$h($clock==='utc'?LAN_PLUGIN_HOLIDAYHOURS_NOTICE_SITE_TIME:LAN_PLUGIN_HOLIDAYHOURS_NOTICE_UTC_TIME).'</a></p>';
        foreach ($rows as $row) {
            $id=(int)$row['notice_id'];
            if ($id) {
                $html.='<p><a class="btn btn-default" href="admin_schedule.php?language='.rawurlencode($lang).'&amp;notice='.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE).' #'.$id.'</a></p>';
            }
            $html.='<form class="well" method="post" action="admin_notices.php"><fieldset><legend>'.$h($id?'#'.$id:LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ADD).'</legend><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="language" value="'.$h($lang).'"><input type="hidden" name="clock" value="'.$h($clock).'"><input type="hidden" name="timezone" value="'.$h($clockName).'"><input type="hidden" name="e-token" value="'.$h($token).'">';
            foreach (['title'=>[LAN_PLUGIN_HOLIDAYHOURS_NOTICE_TITLE,255],'button'=>[LAN_PLUGIN_HOLIDAYHOURS_NOTICE_BUTTON,100]] as $key=>$def) {
                $field='hh-'.$key.'-'.$id;
                $html.='<label for="'.$field.'">'.$h($def[0]).'</label><input class="form-control" id="'.$field.'" name="'.$key.'" maxlength="'.$def[1].'"'.($key==='title'?' required':'').' value="'.$h($row['notice_'.$key]).'">';
            }
            foreach (['intro'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_INTRO,'outro'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_OUTRO] as $key=>$label) {
                $field='hh-'.$key.'-'.$id;
                $html.='<label for="'.$field.'">'.$h($label).'</label><textarea class="form-control" id="'.$field.'" name="'.$key.'" maxlength="16000" rows="3">'.$h($row['notice_'.$key]).'</textarea>';
            }
            foreach (['start'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_START,'end'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_END] as $key=>$label) {
                $field='hh-'.$key.'-'.$id; $ts=(int)$row['notice_'.$key];
                $html.='<label for="'.$field.'">'.$h($label).'</label><input class="form-control" id="'.$field.'" name="'.$key.'" type="datetime-local" required value="'.$h(NoticeRepository::formatLocal($ts,$timezone)).'">';
            }
            $html.='<label for="hh-priority-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICE_PRIORITY).'</label><input class="form-control" id="hh-priority-'.$id.'" type="number" min="0" max="2147483647" name="priority" required value="'.(int)$row['notice_priority'].'">';
            $html.='<label for="hh-active-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ACTIVE).'</label><select class="form-control" id="hh-active-'.$id.'" name="active"><option value="0"'.(!(int)$row['notice_active']?' selected':'').'>'.$h(LAN_NO).'</option><option value="1"'.((int)$row['notice_active']?' selected':'').'>'.$h(LAN_YES).'</option></select>';
            $html.='<fieldset><legend>'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</legend>';
            foreach ($locations as $location) {
                $lid=(int)$location['location_id'];
                $title=trim($location['location_title'])!==''?$location['location_title']:('#'.$lid.' – '.LAN_PLUGIN_HOLIDAYHOURS_TRANSLATION_REQUIRED);
                $html.='<label><input type="checkbox" name="locations[]" value="'.$lid.'"'.(in_array($lid,$row['locations'],true)?' checked':'').'> '.$h($title).'</label> ';
            }
            $html.='</fieldset><button type="submit" class="btn btn-primary">'.$h($id?LAN_PLUGIN_HOLIDAYHOURS_NOTICE_SAVE:LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ADD).'</button></fieldset></form>';
        }
    } catch (Exception $e) { $html.='<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ERROR).'</p>'; }
      catch (Error $e) { $html.='<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ERROR).'</p>'; }
}
e107::getRender()->tablerender(LAN_PLUGIN_HOLIDAYHOURS_NOTICES,$html);
require_once e_ADMIN.'footer.php';

