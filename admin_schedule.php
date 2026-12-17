<?php
require_once __DIR__.'/../../class2.php';
if (!getperms('0')) { e107::redirect('admin'); exit; }
e107::lan('holidayhours','global',true);
e107::lan('holidayhours','admin',true);
require_once __DIR__.'/includes/NoticeRepository.php';
require_once __DIR__.'/includes/ScheduleRepository.php';
require_once e_ADMIN.'auth.php';

use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\LocationRepository;
use ProBG\HolidayHours\NoticeRepository;
use ProBG\HolidayHours\ScheduleRepository;

function hh_sched_escape($v) { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function hh_sched_int($v,$min=1) { return filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>2147483647]]); }

$h='hh_sched_escape';
$db=e107::getDb();
$tables=LanguageTables::fromE107($db);
$languages=$tables->languages();
$post=$_SERVER['REQUEST_METHOD']==='POST';
$input=$post?$_POST:$_GET;
$requested=isset($input['language'])?$input['language']:$tables->baseLanguage();
$lang=is_string($requested)&&in_array($requested,$languages,true)?$requested:$tables->baseLanguage();
$token=defined('e_TOKEN')?(string)e_TOKEN:'';
$notice=hh_sched_int(isset($input['notice'])?$input['notice']:null);
$location=hh_sched_int(isset($input['location'])?$input['location']:null);
$repo=new ScheduleRepository($db,$tables,MPREFIX);
$msg='';
if ($post) {
    $provided=isset($_POST['e-token'])?$_POST['e-token']:null;
    if (!$token || !is_string($provided) || !hash_equals($token,$provided) || $requested!==$lang || !$tables->ready($lang)) {
        $msg=LAN_PLUGIN_HOLIDAYHOURS_LOCATION_INVALID;
    } else {
        try {
            $id=hh_sched_int(isset($_POST['id'])?$_POST['id']:null,0);
            $action=isset($_POST['action'])?$_POST['action']:null;
            if ($action==='save') {
                $date=isset($_POST['date'])?$_POST['date']:null;
                $mode=isset($_POST['mode'])?$_POST['mode']:null;
                $note=isset($_POST['note'])?$_POST['note']:null;
                $intervals=ScheduleRepository::parseIntervals(isset($_POST['intervals'])?$_POST['intervals']:null);
                $repo->save($notice,$location,$id,$lang,$date,$mode,$note,$intervals);
                $msg=LAN_PLUGIN_HOLIDAYHOURS_DAY_SAVED;
            } elseif ($action==='delete' && isset($_POST['confirm_delete']) && $_POST['confirm_delete']==='1') {
                $repo->delete($notice,$location,$id);
                $msg=LAN_PLUGIN_HOLIDAYHOURS_DAY_DELETED;
            } else {
                $msg=LAN_PLUGIN_HOLIDAYHOURS_DAY_CONFIRM;
            }
        } catch (Exception $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_DAY_ERROR; }
          catch (Error $e) { $msg=LAN_PLUGIN_HOLIDAYHOURS_DAY_ERROR; }
    }
}

$html='<p><a href="admin_config.php?language='.rawurlencode($lang).'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</a> | <a href="admin_notices.php?language='.rawurlencode($lang).'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICES).'</a> | <a href="admin_settings.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS).'</a></p>';
if ($msg!=='') { $html.='<p role="status">'.$h($msg).'</p>'; }
$html.='<form method="get" action="admin_schedule.php"><label for="hh-lang">'.$h(LAN_PLUGIN_HOLIDAYHOURS_CONTENT_LANGUAGE).'</label> <select class="form-control" id="hh-lang" name="language">';
foreach ($languages as $l) { $html.='<option value="'.$h($l).'"'.($l===$lang?' selected':'').'>'.$h($l).'</option>'; }
$html.='</select>';
if (!$tables->ready($lang)) {
    $html.='<button class="btn btn-default" type="submit">'.$h(LAN_GO).'</button></form><p class="alert alert-warning">'.$h(LAN_PLUGIN_HOLIDAYHOURS_TABLES_MISSING).'</p>';
} else {
    try {
        $notices=[];
        foreach ((new NoticeRepository($db,$tables,MPREFIX))->all($lang) as $row) { $notices[(int)$row['notice_id']]=$row; }
        $locations=[];
        foreach ((new LocationRepository($db,$tables,MPREFIX))->all($lang) as $row) { $locations[(int)$row['location_id']]=$row; }
        if (!isset($notices[$notice])) { $keys=array_keys($notices); $notice=$keys?(int)$keys[0]:0; }
        $assigned=[];
        if ($notice) {
            foreach ($locations as $id=>$row) {
                if (in_array($id,$notices[$notice]['locations'],true)) { $assigned[$id]=$row; }
            }
        }
        if (!isset($assigned[$location])) { $keys=array_keys($assigned); $location=$keys?(int)$keys[0]:0; }
        $html.='<label for="hh-notice">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICES).'</label><select class="form-control" id="hh-notice" name="notice">';
        foreach ($notices as $id=>$row) {
            $title=$row['notice_title']!==''?$row['notice_title']:'#'.$id.' – '.LAN_PLUGIN_HOLIDAYHOURS_TRANSLATION_REQUIRED;
            $html.='<option value="'.$id.'"'.($notice===$id?' selected':'').'>'.$h($title).'</option>';
        }
        $html.='</select><label for="hh-location">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</label><select class="form-control" id="hh-location" name="location">';
        foreach ($assigned as $id=>$row) {
            $title=$row['location_title']!==''?$row['location_title']:'#'.$id.' – '.LAN_PLUGIN_HOLIDAYHOURS_TRANSLATION_REQUIRED;
            $html.='<option value="'.$id.'"'.($location===$id?' selected':'').'>'.$h($title).'</option>';
        }
        $html.='</select><button class="btn btn-default" type="submit">'.$h(LAN_GO).'</button></form>';
        if (!$notice || !$location) {
            $html.='<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_SELECT).'</p>';
        } else {
            $modes=['normal'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_NORMAL,'custom'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_CUSTOM,'closed'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_CLOSED,'text'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_TEXT];
            $rows=$repo->all($notice,$location,$lang);
            $rows[]=['day_id'=>0,'day_date'=>'','day_mode'=>'closed','day_note'=>'','intervals'=>[]];
            $html.='<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_HELP).'</p>';
            foreach ($rows as $row) {
                $id=(int)$row['day_id'];
                $ranges=[];
                foreach ($row['intervals'] as $range) {
                    $ranges[]=ScheduleRepository::formatMinute($range[0]).'-'.ScheduleRepository::formatMinute($range[1]);
                }
                $html.='<form class="well" method="post" action="admin_schedule.php"><fieldset><legend>'.$h($id?$row['day_date']:LAN_PLUGIN_HOLIDAYHOURS_DAY_ADD).'</legend>';
                foreach (['id'=>$id,'notice'=>$notice,'location'=>$location,'language'=>$lang,'e-token'=>$token] as $key=>$value) {
                    $html.='<input type="hidden" name="'.$key.'" value="'.$h($value).'">';
                }
                $html.='<label for="hh-date-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_DATE).'</label><input class="form-control" id="hh-date-'.$id.'" type="date" name="date" required min="1000-01-01" max="9999-12-31" value="'.$h($row['day_date']).'">';
                $html.='<label for="hh-mode-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_MODE).'</label><select class="form-control" id="hh-mode-'.$id.'" name="mode">';
                foreach ($modes as $mode=>$label) {
                    $html.='<option value="'.$mode.'"'.($mode===$row['day_mode']?' selected':'').'>'.$h($label).'</option>';
                }
                $html.='</select><label for="hh-hours-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_INTERVALS).'</label><textarea class="form-control" id="hh-hours-'.$id.'" name="intervals" rows="3" maxlength="4096" placeholder="09:00-12:00&#10;13:00-18:00">'.$h(implode("\n",$ranges)).'</textarea>';
                $html.='<label for="hh-note-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_NOTE).'</label><textarea class="form-control" id="hh-note-'.$id.'" name="note" rows="3" maxlength="16000">'.$h($row['day_note']).'</textarea>';
                $html.='<button class="btn btn-primary" type="submit" name="action" value="save">'.$h($id?LAN_PLUGIN_HOLIDAYHOURS_DAY_SAVE:LAN_PLUGIN_HOLIDAYHOURS_DAY_ADD).'</button>';
                if ($id) {
                    $html.=' <label><input type="checkbox" name="confirm_delete" value="1"> '.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_DELETE_ALL).'</label> <button class="btn btn-danger" type="submit" name="action" value="delete" formnovalidate>'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_DELETE).'</button>';
                }
                $html.='</fieldset></form>';
            }
        }
    } catch (Exception $e) { $html.='<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_ERROR).'</p>'; }
      catch (Error $e) { $html.='<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_DAY_ERROR).'</p>'; }
}
e107::getRender()->tablerender(LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE,$html);
require_once e_ADMIN.'footer.php';
