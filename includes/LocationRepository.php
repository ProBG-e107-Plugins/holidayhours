<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/LanguageTables.php';

/** Shared location identity and native localized title. No destructive deletes. */
final class LocationRepository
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

    private function name($table)
    {
        return '`'.$this->prefix.$table.'`';
    }

    private function query($sql)
    {
        if ($this->db->gen($sql) === false) {
            throw new \RuntimeException('Holiday Hours database operation failed');
        }
    }

    private function translationTable($language)
    {
        $name = $this->tables->table('holidayhours_location_text', $language);
        if ($name === null) { throw new \InvalidArgumentException('Language table unavailable'); }
        return $this->name($name);
    }

    /** Explicit physical names prevent e107 from redirecting shared tables or falling back. */
    public function all($language)
    {
        $shared = $this->name('holidayhours_location');
        $local = $this->translationTable($language);
        $this->query("SELECT l.location_id, l.location_active, l.location_order, t.location_title, t.location_language
            FROM $shared l LEFT JOIN $local t ON t.location_id=l.location_id
            ORDER BY l.location_order ASC, l.location_id ASC");
        $rows = [];
        while ($row = $this->db->fetch()) {
            if (!LanguageTables::isTranslated($row, 'location_language', $language)) {
                $row['location_title'] = '';
            }
            $rows[] = $row;
        }
        return $rows;
    }

    public static function validTitle($title)
    {
        return is_string($title) && trim($title) !== '' && preg_match('/^.{1,255}$/usD', $title) === 1;
    }

    /** Hex encoding avoids query rewriters interpreting # in text and legacy escape differences. */
    private static function literal($value)
    {
        return "CONVERT(X'".bin2hex($value)."' USING utf8mb4)";
    }

    public function save($id, $language, $title, $active, $order)
    {
        if (!is_int($id) || !is_string($language) || !is_string($title) || !is_int($active) || !is_int($order)) {
            throw new \InvalidArgumentException('Invalid location input types');
        }
        $title = trim($title);
        if ($id < 0 || !self::validTitle($title) || !in_array($active, [0,1], true) ||
            $order < 0 || $order > 2147483647) {
            throw new \InvalidArgumentException('Invalid location');
        }
        $shared = $this->name('holidayhours_location');
        $local = $this->translationTable($language);
        $titleSql = self::literal($title);
        $langSql = self::literal($language);
        $this->query('START TRANSACTION');
        $committed = false;
        try {
            if ($id === 0) {
                $this->query("INSERT INTO $shared (location_active, location_order) VALUES ($active,$order)");
                $this->query('SELECT LAST_INSERT_ID() AS new_id');
                $row = $this->db->fetch();
                $id = (int) (isset($row['new_id']) ? $row['new_id'] : 0);
                if ($id <= 0) { throw new \RuntimeException('Missing inserted ID'); }
            } else {
                $this->query("SELECT location_id FROM $shared WHERE location_id=$id FOR UPDATE");
                if (!$this->db->fetch()) { throw new \InvalidArgumentException('Unknown location'); }
                $this->query("UPDATE $shared SET location_active=$active,location_order=$order WHERE location_id=$id");
            }
            $this->query("INSERT INTO $local (location_id,location_title,location_language)
                VALUES ($id,$titleSql,$langSql) ON DUPLICATE KEY UPDATE
                location_title=VALUES(location_title),location_language=VALUES(location_language)");
            // Reopen affected announcements after a location change, including translated titles.
            $notices = $this->name('holidayhours_notice');
            $relations = $this->name('holidayhours_notice_location');
            $this->query("UPDATE $notices n INNER JOIN $relations r ON r.notice_id=n.notice_id
                SET n.notice_revision=n.notice_revision+1 WHERE r.location_id=$id AND n.notice_show_hours=1");
            $this->query('COMMIT');
            $committed = true;
            return $id;
        } finally {
            if (!$committed) { $this->db->gen('ROLLBACK'); }
        }
    }
}

