<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/LanguageTables.php';
require_once __DIR__.'/LocationRepository.php';

final class NoticeRepository
{
    private $db;
    private $tables;
    private $prefix;
    public function __construct($db, LanguageTables $tables, $prefix)
    {
        if (!is_string($prefix) || !preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new \InvalidArgumentException('Invalid prefix');
        }
        $this->db = $db; $this->tables = $tables; $this->prefix = $prefix;
    }
    private function name($table) { return '`'.$this->prefix.$table.'`'; }
    private function query($sql)
    {
        if ($this->db->gen($sql) === false) { throw new \RuntimeException('Database operation failed'); }
    }
    private function local($language)
    {
        $table = $this->tables->table('holidayhours_notice_text', $language);
        if ($table === null) { throw new \InvalidArgumentException('Unavailable language'); }
        return $this->name($table);
    }
    private static function literal($value)
    {
        return "CONVERT(X'".bin2hex($value)."' USING utf8mb4)";
    }
    /** Use the site's timezone, not the administrator's personal timezone. */
    public static function siteTimezone($value)
    {
        if (is_string($value) && $value !== '') {
            try { return new \DateTimeZone($value); }
            catch (\Exception $e) {}
        }
        return new \DateTimeZone('UTC');
    }

    public static function parseUtc($value)
    {
        return self::parseLocal($value, new \DateTimeZone('UTC'));
    }

    /** Reject skipped and repeated wall-clock minutes instead of choosing a DST offset silently. */
    public static function parseLocal($value, \DateTimeZone $timezone)
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value)) { return null; }
        try {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $timezone);
            if (!$date || $date->format('Y-m-d\TH:i') !== $value) { return null; }
            $ts = $date->getTimestamp();
            if (!is_int($ts) || $ts <= 0 || $ts > 2147483647) { return null; }
            $offset = $date->getOffset();
            $transitions = $timezone->getTransitions(max(0,$ts-172800), min($ts,2147483647-172800)+172800);
            if (is_array($transitions)) {
                foreach ($transitions as $transition) {
                    if ($transition['offset'] === $offset) { continue; }
                    $alternative = $ts + $offset - $transition['offset'];
                    if ($alternative <= 0 || $alternative > 2147483647) { continue; }
                    if (self::formatLocal((int)$alternative,$timezone) === $value) { return null; }
                }
            }
            return $ts;
        } catch (\Exception $e) { return null; }
          catch (\Error $e) { return null; }
    }

    public static function formatLocal($timestamp, \DateTimeZone $timezone)
    {
        if (!is_int($timestamp) || $timestamp <= 0 || $timestamp > 2147483647) { return ''; }
        return (new \DateTimeImmutable('@'.$timestamp))->setTimezone($timezone)->format('Y-m-d\TH:i');
    }

    public function all($language)
    {
        $shared = $this->name('holidayhours_notice');
        $local = $this->local($language);
        $rel = $this->name('holidayhours_notice_location');
        $this->query("SELECT n.*,t.notice_language,t.notice_title,t.notice_intro,t.notice_outro,t.notice_button FROM $shared n LEFT JOIN $local t ON n.notice_id=t.notice_id ORDER BY n.notice_priority DESC,n.notice_id DESC");
        $rows = [];
        while ($row = $this->db->fetch()) {
            if (!LanguageTables::isTranslated($row, 'notice_language', $language)) {
                foreach (['notice_title','notice_intro','notice_outro','notice_button'] as $key) { $row[$key] = ''; }
            }
            $row['locations'] = [];
            $rows[(int)$row['notice_id']] = $row;
        }
        $this->query("SELECT notice_id,location_id FROM $rel ORDER BY location_id");
        while ($row = $this->db->fetch()) {
            $id = (int)$row['notice_id'];
            if (isset($rows[$id])) { $rows[$id]['locations'][] = (int)$row['location_id']; }
        }
        return array_values($rows);
    }
    public function save($id, $language, array $data, array $locations)
    {
        foreach (['active','start','end','priority','title','intro','outro','button'] as $key) {
            if (!array_key_exists($key,$data)) { throw new \InvalidArgumentException('Missing input'); }
        }
        if (!is_int($id) || $id < 0 || !is_int($data['active']) || !in_array($data['active'],[0,1],true)
            || !is_int($data['start']) || !is_int($data['end']) || $data['start'] <= 0 || $data['end'] <= $data['start'] || $data['end'] > 2147483647
            || !is_int($data['priority']) || $data['priority'] < 0 || $data['priority'] > 2147483647
            || !LocationRepository::validTitle($data['title'])) { throw new \InvalidArgumentException('Invalid announcement'); }
        foreach (['intro'=>16000,'outro'=>16000,'button'=>100] as $key=>$limit) {
            if (!is_string($data[$key]) || strlen($data[$key]) > $limit*4 || preg_match('/^.{0,'.$limit.'}$/usD',$data[$key]) !== 1) {
                throw new \InvalidArgumentException('Invalid localized text');
            }
        }
        $show = array_key_exists('show_hours',$data) ? $data['show_hours'] : 1;
        if (!in_array($show,[0,1],true)) { throw new \InvalidArgumentException('Invalid display mode'); }
        // Keep existing assignments and days intact while the schedule is hidden.
        if (!$show) { $locations = []; }
        if (($show && !$locations) || count($locations) > 500) { throw new \InvalidArgumentException('Select locations'); }
        foreach ($locations as $location) {
            if (!is_int($location) || $location <= 0) { throw new \InvalidArgumentException('Invalid location ID'); }
        }
        $locations = array_values(array_unique($locations));
        $shared = $this->name('holidayhours_notice');
        $local = $this->local($language);
        $rel = $this->name('holidayhours_notice_location');
        $loc = $this->name('holidayhours_location');
        $day = $this->name('holidayhours_day');
        $active=$data['active']; $start=$data['start']; $end=$data['end']; $priority=$data['priority'];
        $ids=implode(',',$locations);
        $values=implode(',',array_map([self::class,'literal'],[$language,trim($data['title']),$data['intro'],$data['outro'],$data['button']]));
        $this->query('START TRANSACTION');
        $committed=false;
        try {
            if ($show) {
                $this->query("SELECT location_id FROM $loc WHERE location_id IN ($ids) FOR UPDATE");
                $found=[];
                while ($row=$this->db->fetch()) { $found[]=(int)$row['location_id']; }
                if (count($found)!==count($locations)) { throw new \InvalidArgumentException('Unknown location'); }
            }
            if ($id===0) {
                $this->query("INSERT INTO $shared (notice_active,notice_show_hours,notice_start,notice_end,notice_priority) VALUES ($active,$show,$start,$end,$priority)");
                $this->query('SELECT LAST_INSERT_ID() AS new_id'); $row=$this->db->fetch();
                $id=(int)(isset($row['new_id'])?$row['new_id']:0);
                if ($id<=0) { throw new \RuntimeException('Missing ID'); }
            } else {
                $this->query("SELECT notice_id FROM $shared WHERE notice_id=$id FOR UPDATE");
                if (!$this->db->fetch()) { throw new \InvalidArgumentException('Unknown announcement'); }
                if ($show) {
                    $this->query("SELECT day_id FROM $day WHERE notice_id=$id AND location_id NOT IN ($ids) LIMIT 1");
                    if ($this->db->fetch()) { throw new \InvalidArgumentException('Location has schedule rows'); }
                }
                $this->query("UPDATE $shared SET notice_active=$active,notice_show_hours=$show,notice_start=$start,notice_end=$end,notice_priority=$priority,notice_revision=notice_revision+1 WHERE notice_id=$id");
            }
            $this->query("INSERT INTO $local (notice_id,notice_language,notice_title,notice_intro,notice_outro,notice_button) VALUES ($id,$values) ON DUPLICATE KEY UPDATE notice_language=VALUES(notice_language),notice_title=VALUES(notice_title),notice_intro=VALUES(notice_intro),notice_outro=VALUES(notice_outro),notice_button=VALUES(notice_button)");
            if ($show) {
                $this->query("DELETE FROM $rel WHERE notice_id=$id");
                $pairs=[];
                foreach ($locations as $location) { $pairs[]="($id,$location)"; }
                $this->query("INSERT INTO $rel (notice_id,location_id) VALUES ".implode(',',$pairs));
            }
            $this->query('COMMIT'); $committed=true; return $id;
        } finally { if (!$committed) { $this->db->gen('ROLLBACK'); } }
    }
}
