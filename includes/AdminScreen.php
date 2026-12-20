<?php
namespace ProBG\HolidayHours;
if (!defined('e107_INIT')) { exit; }

require_once __DIR__.'/NoticeRepository.php';
require_once __DIR__.'/ScheduleRepository.php';
require_once __DIR__.'/Settings.php';
require_once __DIR__.'/AdminView.php';

final class AdminScreen
{
    use AdminView;

    private $mode, $action, $id, $notice, $location, $language, $clock, $zone;
    private $tables, $languages, $locations, $notices, $days, $query;
    private $submitted = [];
    private $error = '';

    public function __construct($mode, $action, array $query)
    {
        $this->mode = $mode;
        $this->action = $action;
        $this->query = $query;
        $db = \e107::getDb();
        $this->tables = LanguageTables::fromE107($db);
        $this->languages = $this->tables->languages();
        $this->language = isset($query['language']) && in_array($query['language'],$this->languages,true)
            ? $query['language'] : $this->tables->baseLanguage();
        $this->clock = isset($query['clock']) && $query['clock']==='utc' ? 'utc' : 'site';
        $this->zone = NoticeRepository::siteTimezone($this->clock==='utc'?'UTC':\e107::getPref('timezone'));
        $this->id = self::number($query,'id',1);
        $this->notice = self::number($query,'notice',1);
        $this->location = self::number($query,'location',1);
        $this->locations = new LocationRepository($db,$this->tables,MPREFIX);
        $this->notices = new NoticeRepository($db,$this->tables,MPREFIX);
        $this->days = new ScheduleRepository($db,$this->tables,MPREFIX);
    }

    private static function number($data,$key,$min=0)
    {
        if (!isset($data[$key]) || !is_string($data[$key])) { return false; }
        return filter_var($data[$key],FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>2147483647]]);
    }

    private function validRoute()
    {
        $routes = [
            'main'=>['list','create','edit'], 'locations'=>['list','create','edit'],
            'schedule'=>['list','create','edit','remove'], 'settings'=>['prefs'],
        ];
        if (!isset($routes[$this->mode]) || !in_array($this->action,$routes[$this->mode],true)) { return false; }
        if (in_array($this->action,['edit','remove'],true) && !$this->id) { return false; }
        if ($this->action==='create' && isset($this->query['id'])) { return false; }
        if ($this->mode==='schedule' && $this->action!=='list' && (!$this->notice || !$this->location)) { return false; }
        return true;
    }

    private function url($mode,$action='list',array $params=[])
    {
        $query = ['mode'=>$mode,'action'=>$action]+$params+['language'=>$this->language,'clock'=>$this->clock];
        return 'admin_config.php?'.http_build_query($query,'','&');
    }

    private function scope()
    {
        return $this->mode==='schedule' ? ['notice'=>$this->notice,'location'=>$this->location] : [];
    }

    private function failure()
    {
        $errors = ['main'=>'NOTICE_ERROR','locations'=>'LOCATION_ERROR','schedule'=>'DAY_ERROR','settings'=>'SETTINGS_ERROR'];
        return self::label($errors[$this->mode]);
    }

    public function submit(array $post)
    {
        $this->error = self::label('LOCATION_INVALID');
        if (!$this->validRoute() || $this->action==='list' || !defined('e_TOKEN') || !(string)e_TOKEN ||
            !isset($post['e-token']) || !is_string($post['e-token']) || !hash_equals((string)e_TOKEN,$post['e-token'])) {
            return false;
        }
        $id = $this->action==='create' ? 0 : $this->id;
        if ($this->mode!=='settings') {
            if (!isset($post['language']) || $post['language']!==$this->language ||
                !in_array($this->language,$this->languages,true) || self::number($post,'id')!==$id) { return false; }
            foreach ($this->scope() as $key=>$value) {
                if (self::number($post,$key,1)!==$value) { return false; }
            }
        }
        try {
            if ($this->mode!=='settings' && !$this->tables->ready($this->language)) {
                $this->error = self::label('TABLES_MISSING');
                return false;
            }
            $this->submitted = $post;
            $this->error = $this->failure();
            $url = $this->url($this->mode,'list',$this->scope());
            if ($this->mode==='locations') {
                $this->locations->save($id,$this->language,$this->value('title'),self::number($post,'active'),self::number($post,'sort'));
                $message = 'LOCATION_SAVED';
            } elseif ($this->mode==='main') {
                if ($this->value('timezone')!==$this->zone->getName() || $this->value('clock')!==$this->clock) {
                    $this->error = self::label('ZONE_CHANGED');
                    $this->submitted = [];
                    return false;
                }
                $data = ['active'=>self::number($post,'active'),'priority'=>self::number($post,'priority')];
                foreach (['title','intro','outro','button'] as $field) { $data[$field] = $this->value($field); }
                foreach (['start','end'] as $field) {
                    $data[$field] = NoticeRepository::parseLocal($this->value($field),$this->zone);
                }
                if (!$data['start'] || !$data['end'] || $data['end']<=$data['start']) {
                    $this->error = self::label('BAD_PERIOD');
                    return false;
                }
                $data['show_hours'] = self::number($post,'show_hours');
                if (!in_array($data['show_hours'],[0,1],true)) { return false; }
                if ($data['show_hours'] && (empty($post['locations']) || !is_array($post['locations']))) {
                    $this->error = self::label('SELECT_LOCATIONS');
                    return false;
                }
                $ids = [];
                if ($data['show_hours']) {
                    foreach ($post['locations'] as $key=>$v) { $ids[] = self::number($post['locations'],$key,1); }
                }
                $saved = $this->notices->save($id,$this->language,$data,$ids);
                if (!$id && $data['show_hours']) { $url = $this->url('schedule','list',['notice'=>$saved]); }
                $message = 'NOTICE_SAVED';
            } elseif ($this->mode==='schedule') {
                if ($this->action==='remove') {
                    if ($this->value('confirm_delete')!=='1') {
                        $this->error = self::label('DAY_CONFIRM');
                        return false;
                    }
                    $this->days->delete($this->notice,$this->location,$id);
                    $message = 'DAY_DELETED';
                } else {
                    $type = $this->value('day_mode');
                    $ranges = $type==='custom' ? ScheduleRepository::parseIntervals($this->value('intervals')) : [];
                    $this->days->save($this->notice,$this->location,$id,$this->language,
                        $this->value('date'),$type,$this->value('note'),$ranges);
                    $message = 'DAY_SAVED';
                }
            } else {
                $prefs = Settings::validate($post);
                $config = \e107::getPlugConfig('holidayhours');
                foreach ($prefs as $key=>$value) { $config->set($key,$value); }
                if ($config->save(false,false,false)===false) { return false; }
                $message = 'SETTINGS_SAVED';
                $url = $this->url('settings','prefs');
            }
            $this->error = '';
            return ['message'=>self::label($message),'url'=>$url];
        } catch (\Exception $e) { return false; }
          catch (\Error $e) { return false; }
    }

    public function render()
    {
        if (!$this->validRoute()) { return self::alert('LOCATION_INVALID'); }
        $html = $this->error!=='' ? '<div role="alert" class="alert alert-danger">'.self::h($this->error).'</div>' : '';
        try {
            if ($this->mode==='settings') {
                $html .= $this->settingsForm();
            } else {
                $html .= $this->languageBar();
                if (!$this->tables->ready($this->language)) {
                    $html .= self::alert('TABLES_MISSING');
                } else {
                    $places = self::indexRows($this->locations->all($this->language),'location_id');
                    if ($this->mode==='locations') {
                        $html .= $this->locationScreen($places);
                    } else {
                        $notices = self::indexRows($this->notices->all($this->language),'notice_id');
                        $html .= $this->mode==='main' ? $this->noticeScreen($notices,$places) : $this->calendar($notices,$places);
                    }
                }
            }
        } catch (\Exception $e) { $html .= self::alertForText($this->failure()); }
          catch (\Error $e) { $html .= self::alertForText($this->failure()); }
        return '<div class="hh-admin">'.$html.'</div>';
    }

    private static function indexRows($rows,$key)
    {
        $out = [];
        foreach ($rows as $row) { $out[(int)$row[$key]] = $row; }
        return $out;
    }

    private function value($key,$default='')
    {
        return isset($this->submitted[$key]) && is_string($this->submitted[$key]) ? $this->submitted[$key] : $default;
    }
}
