<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/ScheduleRepository.php';
require_once __DIR__.'/LocationRepository.php';

/** Read current public content using explicit physical language tables. */
final class PublicNoticeRepository
{
    private $db;
    private $tables;
    private $prefix;

    public function __construct($db, LanguageTables $tables, $prefix)
    {
        if (!is_string($prefix)||!preg_match('/^[A-Za-z0-9_]*$/D',$prefix)) { throw new \InvalidArgumentException('Invalid prefix'); }
        $this->db=$db; $this->tables=$tables; $this->prefix=$prefix;
    }

    private function name($table) { return '`'.$this->prefix.$table.'`'; }

    private function query($sql)
    {
        if ($this->db->gen($sql)===false) { throw new \RuntimeException('Database operation failed'); }
    }

    /**
     * Highest priority displayable announcement; fall back only as a whole.
     * Each displayed day needs an explicit localized row (an empty note is valid).
     */
    public function current($requested,$fallback,$now,callable $hasLabels, &$checks=null)
    {
        $diagnose = is_array($checks);
        if ($diagnose) { $checks = []; }
        if (!is_int($now)||$now<=0||!in_array($requested,$this->tables->languages(),true)) {
            if ($diagnose) { $checks[] = ['reason'=>'language']; }
            return null;
        }
        $n=$this->name('holidayhours_notice');
        $this->query("SELECT * FROM $n WHERE notice_active=1 AND notice_start<=$now AND notice_end>$now ORDER BY notice_priority DESC,notice_id DESC");
        $ids=[];
        while ($row=$this->db->fetch()) {
            $id=(int)$row['notice_id'];
            if ($id>0) { $ids[$id]=!isset($row['notice_show_hours']) || (int)$row['notice_show_hours']!==0; }
        }
        if (!$ids && $diagnose) { $checks[] = ['reason'=>'period']; }
        foreach ($ids as $id=>$show) {
            foreach ($this->tables->candidates($requested,$fallback) as $language) {
                $notice=null;
                if ($show ? !$this->tables->ready($language) : !$this->tables->table('holidayhours_notice_text',$language)) { $reason='tables'; }
                elseif (!call_user_func($hasLabels,$language)) { $reason='labels'; }
                else {
                    $notice=$this->readNotice($id,$language,$now,$show,$reason);
                    if ($diagnose && $reason==='days') {
                        $rel=$this->name('holidayhours_notice_location');
                        $loc=$this->name('holidayhours_location');
                        $this->query("SELECT l.location_id FROM $rel r JOIN $loc l ON l.location_id=r.location_id
                            WHERE r.notice_id=$id AND l.location_active=1 LIMIT 1");
                        if (!$this->db->fetch()) { $reason='location'; }
                    }
                }
                if ($diagnose) { $checks[]=['id'=>$id,'language'=>$language,'reason'=>$reason]; }
                if ($notice!==null) { return $notice; }
            }
        }
        return null;
    }

    private function readNotice($id,$language,$now,$show,&$reason)
    {
        $reason='days';
        $n=$this->name('holidayhours_notice'); $relation=$this->name('holidayhours_notice_location');
        $l=$this->name('holidayhours_location'); $d=$this->name('holidayhours_day'); $i=$this->name('holidayhours_interval');
        $nt=$this->name($this->tables->table('holidayhours_notice_text',$language));
        $fields=$joins=$order='';
        if ($show) {
            $lt=$this->name($this->tables->table('holidayhours_location_text',$language));
            $dt=$this->name($this->tables->table('holidayhours_day_text',$language));
            $fields=',l.location_id,lt.location_language,lt.location_title,d.day_id,d.day_date,d.day_mode,
                dt.day_language,dt.day_note,i.interval_start,i.interval_end';
            $joins="JOIN $relation r ON r.notice_id=n.notice_id
                JOIN $l l ON l.location_id=r.location_id AND l.location_active=1
                JOIN $d d ON d.notice_id=n.notice_id AND d.location_id=l.location_id
                LEFT JOIN $lt lt ON lt.location_id=l.location_id
                LEFT JOIN $dt dt ON dt.day_id=d.day_id
                LEFT JOIN $i i ON i.day_id=d.day_id";
            $order='ORDER BY l.location_order,l.location_id,d.day_date,d.day_id,i.interval_start,i.interval_id';
        }
        $this->query("SELECT n.*,nt.notice_language,nt.notice_title,nt.notice_intro,nt.notice_outro,nt.notice_button $fields
            FROM $n n LEFT JOIN $nt nt ON nt.notice_id=n.notice_id $joins
            WHERE n.notice_id=$id AND n.notice_active=1 AND n.notice_start<=$now AND n.notice_end>$now $order");
        $result=null; $locations=[];
        while ($row=$this->db->fetch()) {
            $reason='notice_text';
            if (!LanguageTables::isTranslated($row,'notice_language',$language) ||
                !LocationRepository::validTitle($row['notice_title'])) { return null; }
            $reason='invalid';
            if ($result===null) {
                // A concurrent edit must not expose a newly hidden schedule.
                if ($show !== (!isset($row['notice_show_hours']) || (int)$row['notice_show_hours']!==0)) { return null; }
                $start=(int)$row['notice_start']; $end=(int)$row['notice_end']; $revision=(int)$row['notice_revision'];
                if (!Publication::isVisible((int)$row['notice_active']===1,$start,$end,$now)||$revision<=0) { return null; }
                $result=['id'=>$id,'start'=>$start,'end'=>$end,'revision'=>$revision,'language'=>$language,
                    'title'=>$row['notice_title'],'intro'=>(string)$row['notice_intro'],'outro'=>(string)$row['notice_outro'],
                    'button'=>(string)$row['notice_button'],'showHours'=>$show];
                if (!$show) { break; }
            }
            $reason='location_text';
            if (!LanguageTables::isTranslated($row,'location_language',$language) ||
                !LocationRepository::validTitle($row['location_title'])) { return null; }
            $reason='day_text';
            if (!LanguageTables::isTranslated($row,'day_language',$language) ||
                !ScheduleRepository::validDate($row['day_date']) ||
                !in_array($row['day_mode'],Schema::DAY_MODES,true) ||
                !is_string($row['day_note']) || ($row['day_mode']==='text'&&trim($row['day_note'])==='')) {
                return null;
            }
            $reason='invalid';
            $lid=(int)$row['location_id']; $did=(int)$row['day_id'];
            if ($lid<=0||$did<=0) { return null; }
            if (!isset($locations[$lid])) { $locations[$lid]=['title'=>$row['location_title'],'days'=>[]]; }
            if (!isset($locations[$lid]['days'][$did])) {
                $locations[$lid]['days'][$did]=['date'=>$row['day_date'],'mode'=>$row['day_mode'],'note'=>$row['day_note'],'intervals'=>[]];
            }
            $reason='intervals';
            if ($row['interval_start']!==null) {
                $range=[(int)$row['interval_start'],(int)$row['interval_end']];
                if ($row['interval_end']===null||!Publication::validInterval($range[0],$range[1])) { return null; }
                $locations[$lid]['days'][$did]['intervals'][]=$range;
            }
        }
        if ($result===null) { return null; }
        foreach ($locations as &$location) {
            foreach ($location['days'] as &$day) {
                try { $ranges=ScheduleRepository::normalizeIntervals($day['intervals']); }
                catch (\InvalidArgumentException $e) { return null; }
                if (($day['mode']==='custom')!==(!empty($ranges))) { return null; }
                $day['intervals']=array_map(static function($range){
                    return [ScheduleRepository::formatMinute($range[0]),ScheduleRepository::formatMinute($range[1])];
                },$ranges);
            }
            unset($day);
            $location['days']=array_values($location['days']);
        }
        unset($location);
        $reason='ready';
        $result['locations']=array_values($locations);
        return $result;
    }
}
