<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/LanguageTables.php';

/** Shared location identity and native localized title. No destructive deletes. */
final class LocationRepository
{
    private $db;
    private $tables;
    private $prefix;

    public function __construct($db, LanguageTables $tables, string $prefix)
    {
        if (!preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new \InvalidArgumentException('Invalid database prefix');
        }
        $this->db = $db;
        $this->tables = $tables;
        $this->prefix = $prefix;
    }

    private function name(string $table): string
    {
        return '`'.$this->prefix.$table.'`';
    }

    private function query(string $sql)
    {
        if ($this->db->gen($sql) === false) {
            throw new \RuntimeException('Holiday Hours database operation failed');
        }
    }

    private function translationTable(string $language): string
    {
        $name = $this->tables->table('holidayhours_location_text', $language);
        if ($name === null) { throw new \InvalidArgumentException('Language table unavailable'); }
        return $this->name($name);
    }

    /** Explicit physical names prevent e107 from redirecting shared tables or falling back. */
    public function all(string $language): array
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

    public static function validTitle(string $title): bool
    {
        return trim($title) !== '' && preg_match('/^.{1,255}$/usD', $title) === 1;
    }

    /** Hex encoding avoids query rewriters interpreting # in text and legacy escape differences. */
    private static function literal(string $value): string
    {
        return "CONVERT(X'".bin2hex($value)."' USING utf8mb4)";
    }

    public function save(int $id, string $language, string $title, int $active, int $order): int
    {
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
        try {
            if ($id === 0) {
                $this->query("INSERT INTO $shared (location_active, location_order) VALUES ($active,$order)");
                $this->query('SELECT LAST_INSERT_ID() AS new_id');
                $row = $this->db->fetch();
                $id = (int) ($row['new_id'] ?? 0);
                if ($id <= 0) { throw new \RuntimeException('Missing inserted ID'); }
            } else {
                $this->query("SELECT location_id FROM $shared WHERE location_id=$id FOR UPDATE");
                if (!$this->db->fetch()) { throw new \InvalidArgumentException('Unknown location'); }
                $this->query("UPDATE $shared SET location_active=$active,location_order=$order WHERE location_id=$id");
            }
            $this->query("INSERT INTO $local (location_id,location_title,location_language)
                VALUES ($id,$titleSql,$langSql) ON DUPLICATE KEY UPDATE
                location_title=VALUES(location_title),location_language=VALUES(location_language)");
            $this->query('COMMIT');
            return $id;
        } catch (\Throwable $e) {
            $this->db->gen('ROLLBACK');
            throw $e;
        }
    }
}
