<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/LanguageTables.php';
require_once __DIR__.'/Publication.php';

/** Shared calendar days and intervals, with native language-specific notes. */
final class ScheduleRepository
{
    private $db;
    private $tables;
    private $prefix;

    public function __construct($db, LanguageTables $tables, $prefix)
    {
        if (!is_string($prefix) || !preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new \InvalidArgumentException('Invalid database prefix');
        }
        $this->db = $db;
        $this->tables = $tables;
        $this->prefix = $prefix;
    }

    private function name($table) { return '`'.$this->prefix.$table.'`'; }

    private function query($sql)
    {
        if ($this->db->gen($sql) === false) { throw new \RuntimeException('Database operation failed'); }
    }

    private function local($language)
    {
        $table = $this->tables->table('holidayhours_day_text', $language);
        if ($table === null) { throw new \InvalidArgumentException('Unavailable language'); }
        return $this->name($table);
    }

    private static function literal($value)
    {
        return "CONVERT(X'".bin2hex($value)."' USING utf8mb4)";
    }

    private static function ids($notice, $location, $id = 0)
    {
        if (!is_int($notice) || $notice <= 0 || !is_int($location) || $location <= 0 ||
            !is_int($id) || $id < 0) { throw new \InvalidArgumentException('Invalid schedule identity'); }
    }

    public static function validDate($date)
    {
        if (!is_string($date) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $date)) { return false; }
        return checkdate((int)substr($date,5,2), (int)substr($date,8,2), (int)substr($date,0,4));
    }

    private static function minutes($value)
    {
        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$|^24:00$/D',$value)) {
            throw new \InvalidArgumentException('Invalid time');
        }
        return (int)substr($value,0,2)*60+(int)substr($value,3,2);
    }

    public static function formatMinute($minute)
    {
        return sprintf('%02d:%02d', (int)floor($minute/60), $minute%60);
    }

    /** One HH:MM-HH:MM range per line; 24:00 is allowed only as the end. */
    public static function parseIntervals($input)
    {
        if (!is_string($input) || strlen($input)>4096) { throw new \InvalidArgumentException('Invalid intervals'); }
        $intervals=[];
        foreach (preg_split('/\r\n|\n|\r/',$input) as $line) {
            $line=trim($line);
            if ($line==='') { continue; }
            if (!preg_match('/^([0-9]{2}:[0-9]{2})\s*-\s*([0-9]{2}:[0-9]{2})$/D',$line,$m)) {
                throw new \InvalidArgumentException('Invalid interval format');
            }
            $intervals[]=[self::minutes($m[1]),self::minutes($m[2])];
        }
        return self::normalizeIntervals($intervals);
    }

    public static function normalizeIntervals(array $intervals)
    {
        if (count($intervals)>48) { throw new \InvalidArgumentException('Too many intervals'); }
        foreach ($intervals as $range) {
            if (!is_array($range) || array_keys($range)!==[0,1] || !Publication::validInterval($range[0],$range[1])) {
                throw new \InvalidArgumentException('Invalid interval');
            }
        }
        usort($intervals,static function($a,$b){ return $a[0]-$b[0]; });
        $previousEnd=0;
        foreach ($intervals as $range) {
            if ($range[0]<$previousEnd) { throw new \InvalidArgumentException('Overlapping intervals'); }
            $previousEnd=$range[1];
        }
        return $intervals;
    }

    public function all($notice,$location,$language)
    {
        self::ids($notice,$location);
        $day=$this->name('holidayhours_day'); $local=$this->local($language);
        $interval=$this->name('holidayhours_interval');
        $this->query("SELECT d.*,t.day_language,t.day_note FROM $day d LEFT JOIN $local t ON t.day_id=d.day_id WHERE d.notice_id=$notice AND d.location_id=$location ORDER BY d.day_date,d.day_id");
        $rows=[];
        while ($row=$this->db->fetch()) {
            if (!LanguageTables::isTranslated($row,'day_language',$language)) { $row['day_note']=''; }
            $row['intervals']=[];
            $rows[(int)$row['day_id']]=$row;
        }
        $this->query("SELECT i.day_id,i.interval_start,i.interval_end FROM $interval i INNER JOIN $day d ON d.day_id=i.day_id WHERE d.notice_id=$notice AND d.location_id=$location ORDER BY i.interval_start,i.interval_id");
        while ($row=$this->db->fetch()) {
            $id=(int)$row['day_id'];
            if (isset($rows[$id])) { $rows[$id]['intervals'][]=[(int)$row['interval_start'],(int)$row['interval_end']]; }
        }
        return array_values($rows);
    }

    /** Notice edit and schedule edit serialize on the same notice row. */
    private function lockScope($notice,$location,$id)
    {
        $n=$this->name('holidayhours_notice'); $rel=$this->name('holidayhours_notice_location');
        $day=$this->name('holidayhours_day');
        $this->query("SELECT notice_id FROM $n WHERE notice_id=$notice AND notice_show_hours=1 FOR UPDATE");
        if (!$this->db->fetch()) { throw new \InvalidArgumentException('Unknown notice'); }
        $this->query("SELECT location_id FROM $rel WHERE notice_id=$notice AND location_id=$location");
        if (!$this->db->fetch()) { throw new \InvalidArgumentException('Location not assigned'); }
        if ($id) {
            $this->query("SELECT day_id FROM $day WHERE day_id=$id AND notice_id=$notice AND location_id=$location FOR UPDATE");
            if (!$this->db->fetch()) { throw new \InvalidArgumentException('Unknown day in this scope'); }
        }
    }

    private function revise($notice)
    {
        $n=$this->name('holidayhours_notice');
        $this->query("UPDATE $n SET notice_revision=notice_revision+1 WHERE notice_id=$notice");
    }

    public function save($notice,$location,$id,$language,$date,$mode,$note,array $intervals)
    {
        self::ids($notice,$location,$id);
        if (!self::validDate($date) || !in_array($mode,Schema::DAY_MODES,true) ||
            !is_string($note) || strlen($note)>64000 || preg_match('/^.{0,16000}$/usD',$note)!==1 ||
            ($mode==='text' && trim($note)==='')) { throw new \InvalidArgumentException('Invalid day'); }
        $intervals=self::normalizeIntervals($intervals);
        if (($mode==='custom')!==(!empty($intervals))) { throw new \InvalidArgumentException('Intervals must match day mode'); }
        $day=$this->name('holidayhours_day'); $local=$this->local($language); $interval=$this->name('holidayhours_interval');
        $dateSql=self::literal($date); $modeSql=self::literal($mode); $noteSql=self::literal($note); $langSql=self::literal($language);
        $this->query('START TRANSACTION'); $committed=false;
        try {
            $this->lockScope($notice,$location,$id);
            $this->query("SELECT day_id FROM $day WHERE notice_id=$notice AND location_id=$location AND day_date=$dateSql AND day_id<>$id LIMIT 1");
            if ($this->db->fetch()) { throw new \InvalidArgumentException('Duplicate date'); }
            if ($id===0) {
                $this->query("INSERT INTO $day (notice_id,location_id,day_date,day_mode) VALUES ($notice,$location,$dateSql,$modeSql)");
                $this->query('SELECT LAST_INSERT_ID() AS new_id'); $row=$this->db->fetch();
                $id=(int)(isset($row['new_id'])?$row['new_id']:0);
                if ($id<=0) { throw new \RuntimeException('Missing inserted ID'); }
            } else {
                $this->query("UPDATE $day SET day_date=$dateSql,day_mode=$modeSql WHERE day_id=$id");
            }
            $this->query("INSERT INTO $local (day_id,day_language,day_note) VALUES ($id,$langSql,$noteSql) ON DUPLICATE KEY UPDATE day_language=VALUES(day_language),day_note=VALUES(day_note)");
            $this->query("DELETE FROM $interval WHERE day_id=$id");
            if ($intervals) {
                $values=[];
                foreach ($intervals as $range) { $values[]="($id,".$range[0].','.$range[1].')'; }
                $this->query("INSERT INTO $interval (day_id,interval_start,interval_end) VALUES ".implode(',',$values));
            }
            $this->revise($notice);
            $this->query('COMMIT'); $committed=true; return $id;
        } finally { if (!$committed) { $this->db->gen('ROLLBACK'); } }
    }

    /** Delete notes in every existing native copy, including disabled languages. */
    public function delete($notice,$location,$id)
    {
        self::ids($notice,$location,$id);
        if ($id===0) { throw new \InvalidArgumentException('Missing day'); }
        $day=$this->name('holidayhours_day'); $interval=$this->name('holidayhours_interval');
        $this->query('START TRANSACTION'); $committed=false;
        try {
            $this->lockScope($notice,$location,$id);
            $this->query('SHOW TABLES');
            $base=$this->prefix.'holidayhours_day_text';
            $pattern='/^'.preg_quote($this->prefix,'/').'lan_[a-z][a-z0-9_]{0,62}_holidayhours_day_text$/D';
            $copies=[$base];
            while ($row=$this->db->fetch()) {
                $values=array_values($row);
                $table=isset($values[0])?$values[0]:null;
                if (is_string($table) && preg_match($pattern,$table)) { $copies[]=$table; }
            }
            foreach (array_unique($copies) as $table) {
                $this->query("DELETE FROM `$table` WHERE day_id=$id");
            }
            $this->query("DELETE FROM $interval WHERE day_id=$id");
            $this->query("DELETE FROM $day WHERE day_id=$id");
            $this->revise($notice);
            $this->query('COMMIT'); $committed=true;
        } finally { if (!$committed) { $this->db->gen('ROLLBACK'); } }
    }
}
