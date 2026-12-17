<?php
namespace ProBG\HolidayHours;

require_once __DIR__.'/Schema.php';

/** Resolve native e107 language copies without implicit default-language fallback. */
final class LanguageTables
{
    private $baseLanguage;
    private $languages;
    private $multi;
    private $exists;

    public function __construct($baseLanguage, array $installed, $multi, callable $exists)
    {
        if (!is_string($baseLanguage) || !is_bool($multi)) {
            throw new \InvalidArgumentException('Invalid language configuration');
        }
        $this->baseLanguage = $baseLanguage;
        $this->multi = $multi;
        $this->languages = array_values(array_unique(array_filter($installed, static function ($lang) {
            return is_string($lang) && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/D', $lang);
        })));
        $this->exists = $exists;
    }

    public static function fromE107($db)
    {
        return new self((string) \e107::getPref('sitelanguage'), \e107::getLanguage()->installed(),
            (bool) \e107::getPref('multilanguage'), static function ($table, $language) use ($db) {
                return $db->isTable($table, $language);
            });
    }

    public function languages()
    {
        return $this->multi ? $this->languages :
            (in_array($this->baseLanguage, $this->languages, true) ? [$this->baseLanguage] : []);
    }

    public function baseLanguage() { return $this->baseLanguage; }

    public function table($table, $language)
    {
        if (!is_string($table) || !is_string($language) || !in_array($table, Schema::LANGUAGE_TABLES, true) ||
            !in_array($language, $this->languages(), true)) {
            return null;
        }
        if ($language === $this->baseLanguage) {
            return call_user_func($this->exists, $table, '') ? $table : null;
        }
        return call_user_func($this->exists, $table, $language) ?
            'lan_'.strtolower($language).'_'.$table : null;
    }

    public function ready($language)
    {
        foreach (Schema::LANGUAGE_TABLES as $table) {
            if ($this->table($table, $language) === null) { return false; }
        }
        return true;
    }

    /** Copied e107 rows keep their source marker; they are not translations. */
    public static function isTranslated(array $row, $field, $language)
    {
        return is_string($field) && is_string($language) && isset($row[$field]) && $row[$field] === $language;
    }

    public function candidates($requested, $mode)
    {
        if (!is_string($requested) || !is_string($mode)) { return []; }
        $list = [$requested];
        if ($mode === 'default') { $list[] = $this->baseLanguage; }
        if ($mode === 'english') { $list[] = 'English'; }
        return array_values(array_intersect(array_unique($list), $this->languages()));
    }
}
