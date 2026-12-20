<?php
namespace ProBG\HolidayHours;
if (!defined('e107_INIT')) { exit; }

trait AdminView
{
    private static function h($text)
    {
        return htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    }

    private static function label($key) { return constant('LAN_PLUGIN_HOLIDAYHOURS_'.$key); }
    private static function t($key) { return self::h(self::label($key)); }
    private static function alertForText($text) { return '<div class="alert alert-warning" role="alert">'.self::h($text).'</div>'; }
    private static function alert($key) { return self::alertForText(self::label($key)); }

    private function link($label,$mode,$action='list',$params=[],$class='btn-default')
    {
        return '<a class="btn btn-sm '.$class.'" href="'.self::h($this->url($mode,$action,$params)).'">'.self::t($label).'</a>';
    }

    private function languageBar()
    {
        if (count($this->languages)<2) { return ''; }
        $params = $this->scope();
        if ($this->id) { $params['id']=$this->id; }
        $links = [];
        foreach ($this->languages as $lang) {
            $links[] = '<a class="btn btn-sm '.($lang===$this->language?'btn-primary active" aria-current="page':'btn-default').
                '" href="'.self::h($this->url($this->mode,$this->action,['language'=>$lang]+$params)).'">'.self::h($lang).'</a>';
        }
        return '<div class="hh-tools"><strong>'.self::t('CONTENT_LANGUAGE').'</strong> '.implode(' ',$links).'</div>';
    }

    private function form()
    {
        $params = $this->scope();
        if ($this->id) { $params['id']=$this->id; }
        $html = '<form method="post" class="adminform" action="'.self::h($this->url($this->mode,$this->action,$params)).'">';
        $html .= \e107::getForm()->token();
        $hidden = $params+['id'=>0,'language'=>$this->language,'clock'=>$this->clock,'timezone'=>$this->zone->getName()];
        foreach ($hidden as $key=>$v) {
            $html .= '<input type="hidden" name="'.$key.'" value="'.self::h($v).'">';
        }
        return $html;
    }

    private function finish($label,$danger=false)
    {
        $cancel = $this->mode==='settings' ? '' : $this->link('CANCEL',$this->mode,'list',$this->scope());
        $labels = $this->mode==='main' && $this->action==='create'
            ? ' data-hh-save="'.self::t('NOTICE_SAVE').'" data-hh-schedule="'.self::t('SAVE_SCHEDULE').'"' : '';
        return '<div class="buttons-bar center"><button type="submit"'.$labels.' class="btn '.($danger?'btn-danger':'btn-primary').'">'.
            self::t($label).'</button> '.$cancel.'</div></form>';
    }

    private static function section($key,$fields)
    {
        return '<fieldset><legend>'.self::t($key).'</legend><table class="table adminform"><tbody>'.$fields.'</tbody></table></fieldset>';
    }

    private static function field($name,$key,$control,$hint='')
    {
        return '<tr data-hh-field="'.$name.'"><td class="hh-label"><label for="hh-'.$name.'">'.self::t($key).
            '</label></td><td>'.$control.($hint!==''?'<div class="help-block">'.self::t($hint).'</div>':'').'</td></tr>';
    }

    private function input($name,$label,$value,$type='text',$attrs='',$hint='')
    {
        $v = self::h($this->value($name,$value));
        $base = ' class="form-control" id="hh-'.$name.'" name="'.$name.'" '.$attrs;
        $control = $type==='textarea' ? '<textarea'.$base.' rows="3">'.$v.'</textarea>' :
            '<input type="'.$type.'"'.$base.' value="'.$v.'">';
        return self::field($name,$label,$control,$hint);
    }

    private function select($name,$label,$value,$options)
    {
        $value = $this->value($name,$value);
        $html = '<select class="form-control" name="'.$name.'" id="hh-'.$name.'">';
        foreach ($options as $key=>$text) {
            $html .= '<option value="'.self::h($key).'"'.((string)$key===(string)$value?' selected':'').'>'.self::h($text).'</option>';
        }
        return self::field($name,$label,$html.'</select>');
    }

    private function listing($headers,$rows,$empty)
    {
        if (!$rows) { return '<p class="alert alert-info">'.self::t($empty).'</p>'; }
        $html = '<div class="table-responsive"><table class="table adminlist table-striped table-hover"><thead><tr>';
        foreach ($headers as $key) { $html .= '<th scope="col">'.self::t($key).'</th>'; }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $cells) {
            $html .= '<tr>';
            foreach ($cells as $i=>$cell) {
                $html .= '<td data-label="'.self::t($headers[$i]).'">'.$cell.'</td>';
            }
            $html .= '</tr>';
        }
        return $html.'</tbody></table></div>';
    }

    private static function title($value,$id)
    {
        return trim((string)$value)!=='' ? $value : '#'.$id.' · '.self::label('TRANSLATION_REQUIRED');
    }

    private function status($active)
    {
        return '<span class="label '.($active?'label-success':'label-default').'">'.self::t($active?'ACTIVE':'INACTIVE').'</span>';
    }

    private function locationScreen($places)
    {
        if ($this->action==='list') {
            $rows = [];
            foreach ($places as $id=>$p) {
                $rows[] = [self::h(self::title($p['location_title'],$id)),(int)$p['location_order'],
                    $this->status($p['location_active']),$this->link('EDIT','locations','edit',['id'=>$id])];
            }
            return '<div class="hh-tools">'.$this->link('LOCATION_ADD','locations','create',[],'btn-primary').'</div>'.
                $this->listing(['LOCATION_TITLE','SORT','STATUS','ACTIONS'],$rows,'NO_LOCATIONS');
        }
        if ($this->id && !isset($places[$this->id])) { return self::alert('NOT_FOUND'); }
        $p = $this->id ? $places[$this->id] : ['location_title'=>'','location_order'=>0,'location_active'=>1];
        return $this->form().self::section('GENERAL',
            $this->input('title','LOCATION_TITLE',$p['location_title'],'text','required maxlength="255"').
            $this->select('active','LOCATION_ACTIVE',$p['location_active'],[LAN_NO,LAN_YES]).
            $this->input('sort','LOCATION_ORDER',$p['location_order'],'number','required min="0" max="2147483647"')).
            $this->finish('LOCATION_SAVE');
    }

    private function timeSwitch()
    {
        $params = ['clock'=>$this->clock==='utc'?'site':'utc'];
        if ($this->id) { $params['id']=$this->id; }
        return '<span>'.self::t('NOTICE_TIMEZONE').' <strong>'.self::h($this->zone->getName()).'</strong></span> '.
            $this->link($this->clock==='utc'?'NOTICE_SITE_TIME':'NOTICE_UTC_TIME','main',$this->action,$params,'btn-link');
    }

    private function noticeScreen($notices,$places)
    {
        if ($this->action==='list') {
            $rows = [];
            $prefs = Settings::read((array)\e107::getPlugPref('holidayhours'));
            $html = !$prefs['enabled'] ? '<div class="alert alert-info">'.self::t('DISPLAY_OFF').' '.
                $this->link('SETTINGS','settings','prefs').'</div>' : '';
            $messages = ['disabled'=>self::label('DISPLAY_OFF')];
            foreach (['failed','ready','period','location','days','language','tables','labels','notice_text',
                'location_text','day_text','intervals','invalid','encoding','area','installation','preferences',
                'languages','query'] as $code) {
                $messages[$code] = self::label('PROBE_'.strtoupper($code));
            }
            $url = 'public.php?hh_check=1&hh_language='.rawurlencode($this->language);
            $html .= '<div class="hh-tools">'.$this->link('NOTICE_ADD','main','create',[],'btn-primary').' '.
                '<a class="btn btn-sm btn-default" data-hh-check="'.self::h(json_encode($messages)).'" href="'.self::h($url).'">'.
                self::t('PROBE_CHECK').'</a> '.$this->timeSwitch().'</div><div data-hh-result role="status" aria-live="polite"></div>';
            if (!$places) { $html .= $this->link('LOCATION_ADD','locations','create'); }
            foreach ($notices as $id=>$n) {
                $show = !isset($n['notice_show_hours']) || (int)$n['notice_show_hours']===1;
                $names = [];
                foreach ($n['locations'] as $lid) {
                    if (isset($places[$lid])) { $names[] = self::h(self::title($places[$lid]['location_title'],$lid)); }
                }
                $dates = [];
                foreach (['start','end'] as $k) {
                    $date = NoticeRepository::formatLocal((int)$n['notice_'.$k],$this->zone);
                    $dates[] = '<time datetime="'.self::h($date).'">'.self::h(str_replace('T',' ',$date)).'</time>';
                }
                $rows[] = [self::h(self::title($n['notice_title'],$id)),implode('<br>',$dates),$show ? implode(', ',$names) : self::t('TEXT_ONLY'),
                    (int)$n['notice_priority'],$this->status($n['notice_active']),
                    $this->link('EDIT','main','edit',['id'=>$id]).
                    ($show ? ' '.$this->link('SCHEDULE','schedule','list',['notice'=>$id],'btn-primary') : '')];
            }
            return $html.$this->listing(['NOTICE_TITLE','PERIOD','LOCATIONS','NOTICE_PRIORITY','STATUS','ACTIONS'],$rows,'NO_NOTICES');
        }
        if ($this->id && !isset($notices[$this->id])) { return self::alert('NOT_FOUND'); }
        $n = $this->id ? $notices[$this->id] : ['notice_title'=>'','notice_intro'=>'','notice_outro'=>'','notice_button'=>'',
            'notice_start'=>0,'notice_end'=>0,'notice_active'=>0,'notice_priority'=>0,'locations'=>[]];
        $show = isset($n['notice_show_hours']) ? (int)$n['notice_show_hours'] : (int)!empty($places);
        $html = $this->form().self::section('CONTENT',
            $this->input('title','NOTICE_TITLE',$n['notice_title'],'text','required maxlength="255"').
            $this->select('show_hours','SHOW_HOURS',$show,[LAN_NO,LAN_YES]).
            $this->input('intro','NOTICE_INTRO',$n['notice_intro'],'textarea','maxlength="16000"').
            $this->input('outro','NOTICE_OUTRO',$n['notice_outro'],'textarea','maxlength="16000"').
            $this->input('button','NOTICE_BUTTON',$n['notice_button'],'text','maxlength="100"'));
        $period = '<tr><td colspan="2">'.$this->timeSwitch().'</td></tr>';
        foreach (['start','end'] as $key) {
            $period .= $this->input($key,'NOTICE_'.strtoupper($key),NoticeRepository::formatLocal((int)$n['notice_'.$key],$this->zone),'datetime-local','required');
        }
        $period .= $this->input('priority','NOTICE_PRIORITY',$n['notice_priority'],'number','min="0" max="2147483647" required').
            $this->select('active','NOTICE_ACTIVE',$n['notice_active'],[LAN_NO,LAN_YES]);
        $html .= self::section('PUBLICATION',$period);
        $selected = $this->submitted && $this->value('show_hours')==='1'
            ? (isset($this->submitted['locations'])?(array)$this->submitted['locations']:[]) : $n['locations'];
        $html .= '<fieldset data-hh-locations><legend>'.self::t('LOCATIONS').'</legend>';
        if (!$places) { $html .= self::alert('FIRST_LOCATION').$this->link('LOCATION_ADD','locations','create'); }
        $html .= '<div class="hh-places">';
        foreach ($places as $lid=>$p) {
            $checked = in_array($lid,$selected,true) || in_array((string)$lid,$selected,true);
            $html .= '<label><input type="checkbox" name="locations[]" value="'.$lid.'"'.($checked?' checked':'').'> '.
                self::h(self::title($p['location_title'],$lid)).($p['location_active']?'':' ('.self::t('INACTIVE').')').'</label>';
        }
        $save = !$this->id && (int)$this->value('show_hours',$show)===1 ? 'SAVE_SCHEDULE' : 'NOTICE_SAVE';
        return $html.'</div></fieldset>'.$this->finish($save);
    }

    private function calendar($notices,$places)
    {
        if (!$places) { return self::alert('FIRST_LOCATION').$this->link('LOCATION_ADD','locations','create',[],'btn-primary'); }
        $notices = array_filter($notices, static function($notice) {
            return !isset($notice['notice_show_hours']) || (int)$notice['notice_show_hours']===1;
        });
        if (!$notices) { return self::alert('DAY_SELECT').$this->link('NOTICE_ADD','main','create',[],'btn-primary'); }
        if ($this->action==='list' && !isset($this->query['notice'])) { $this->notice = key($notices); }
        if (!isset($notices[$this->notice])) { return self::alert('NOT_FOUND').$this->link('NOTICES','main'); }
        $n = $notices[$this->notice];
        $assigned = array_intersect_key($places,array_flip($n['locations']));
        if (!$assigned) { return self::alert('DAY_SELECT').$this->link('NOTICE_EDIT','main','edit',['id'=>$this->notice]); }
        if ($this->action==='list' && !isset($this->query['location'])) { $this->location = key($assigned); }
        if (!isset($assigned[$this->location])) { return self::alert('NOT_FOUND').$this->link('NOTICES','main'); }
        $types = [];
        foreach (['normal','custom','closed','text'] as $type) { $types[$type] = self::label('DAY_'.strtoupper($type)); }
        $days = self::indexRows($this->days->all($this->notice,$this->location,$this->language),'day_id');
        $scope = $this->scope();
        if ($this->action==='list') {
            $html = '<form class="hh-tools" action="admin_config.php" method="get">'.
                '<input type="hidden" name="mode" value="schedule"><input type="hidden" name="action" value="list">'.
                '<input type="hidden" name="language" value="'.self::h($this->language).'"><input type="hidden" name="clock" value="'.$this->clock.'">'.
                '<label for="hh-notice">'.self::t('NOTICE').'</label><select class="form-control" id="hh-notice" name="notice">';
            foreach ($notices as $id=>$item) {
                $html .= '<option value="'.$id.'"'.($this->notice===$id?' selected':'').'>'.
                    self::h(self::title($item['notice_title'],$id)).'</option>';
            }
            $html .= '</select><button type="submit" class="btn btn-default">'.self::t('SHOW').'</button> '.
                $this->link('NOTICE_EDIT','main','edit',['id'=>$this->notice]).'</form><ul class="nav nav-tabs hh-tabs">';
            foreach ($assigned as $lid=>$p) {
                $active = $lid===$this->location;
                $html .= '<li'.($active?' class="active"':'').'><a '.($active?'aria-current="page" ':'').'href="'.
                    self::h($this->url('schedule','list',['location'=>$lid,'notice'=>$this->notice])).'">'.
                    self::h(self::title($p['location_title'],$lid)).'</a></li>';
            }
            $html .= '</ul><div class="hh-tools">'.$this->link('DAY_ADD','schedule','create',$scope,'btn-primary').'</div>';
            $rows = [];
            foreach ($days as $id=>$d) {
                $params = ['id'=>$id]+$scope;
                $note = LanguageTables::isTranslated($d,'day_language',$this->language) ? self::h($d['day_note']) : self::t('TRANSLATION_REQUIRED');
                $rows[] = [self::h($d['day_date']),self::h($types[$d['day_mode']]),implode('<br>',self::ranges($d)),
                    $note,$this->link('EDIT','schedule','edit',$params).' '.$this->link('DELETE','schedule','remove',$params,'btn-danger')];
            }
            return $html.$this->listing(['DATE','DAY_MODE','HOURS','NOTE','ACTIONS'],$rows,'NO_DAYS');
        }
        if ($this->id && !isset($days[$this->id])) { return self::alert('NOT_FOUND').$this->link('SCHEDULE','schedule','list',$scope); }
        $day = $this->id ? $days[$this->id] : ['day_date'=>'','day_mode'=>'closed','day_note'=>'','intervals'=>[]];
        $html = '<p><strong>'.self::h(self::title($n['notice_title'],$this->notice)).'</strong> · '.
            self::h(self::title($assigned[$this->location]['location_title'],$this->location)).'</p>'.$this->form();
        if ($this->action==='remove') {
            return $html.'<div class="alert alert-warning"><strong>'.self::h($day['day_date']).'</strong> '.
                '<label><input type="checkbox" name="confirm_delete" value="1" required> '.self::t('DAY_DELETE_ALL').'</label></div>'.
                $this->finish('DAY_DELETE',true);
        }
        return $html.self::section('SCHEDULE',
            $this->input('date','DATE',$day['day_date'],'date','required min="1000-01-01" max="9999-12-31"').
            $this->select('day_mode','DAY_MODE',$day['day_mode'],$types).
            $this->input('intervals','DAY_INTERVALS',implode("\n",self::ranges($day)),'textarea','maxlength="4096" placeholder="09:00-12:00&#10;13:00-18:00"','RANGE_HELP').
            $this->input('note','DAY_NOTE',$day['day_note'],'textarea','maxlength="16000"','NOTE_HELP')).$this->finish('DAY_SAVE');
    }

    private static function ranges($day)
    {
        $ranges = [];
        foreach ($day['intervals'] as $pair) {
            $ranges[] = ScheduleRepository::formatMinute($pair[0]).'-'.ScheduleRepository::formatMinute($pair[1]);
        }
        return $ranges;
    }

    private function settingsForm()
    {
        $p = Settings::read((array)\e107::getPlugPref('holidayhours'));
        $yesNo = [LAN_NO,LAN_YES];
        $frequency = [];
        foreach (['always','session','day','week','custom','notice'] as $k) {
            $frequency[$k] = self::label('FREQUENCY_'.strtoupper($k));
        }
        $html = $this->form().self::section('GENERAL',
            $this->select('enabled','SETTINGS_ENABLE',$p['enabled'],$yesNo).
            $this->input('delay_seconds','SETTINGS_DELAY',$p['delay_seconds'],'number','min="0" max="60" required').
            $this->select('missing_translation','MISSING_TRANSLATION',$p['missing_translation'],[
                'strict'=>self::label('STRICT'),'default'=>self::label('DEFAULT_LANGUAGE'),'english'=>self::label('ENGLISH')]));
        $html .= self::section('FREQUENCY',
            $this->select('frequency','SETTINGS_FREQUENCY',$p['frequency'],$frequency).
            $this->input('frequency_hours','SETTINGS_HOURS',$p['frequency_hours'],'number','min="1" max="8760" required').
            $this->select('reopen_on_revision','SETTINGS_REVISION',$p['reopen_on_revision'],$yesNo).
            $this->select('dismissal_per_language','SETTINGS_PER_LANGUAGE',$p['dismissal_per_language'],$yesNo));
        $design = $this->input('modal_width','SETTINGS_WIDTH',$p['modal_width'],'number','min="320" max="960" required');
        foreach (['modal_background'=>'BG','modal_text'=>'TEXT','button_background'=>'BUTTON_BG','button_text'=>'BUTTON_TEXT'] as $k=>$label) {
            $design .= $this->input($k,'SETTINGS_'.$label,$p[$k],'color');
        }
        return $html.self::section('DESIGN',$design).'<p class="help-block">'.self::t('SETTINGS_COOKIE_HELP').'</p>'.
            '<p><code>{HOLIDAYHOURS_BUTTON}</code> '.self::t('SETTINGS_SHORTCODE').'</p>'.$this->finish('SAVE');
    }
}
