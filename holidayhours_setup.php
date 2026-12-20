<?php
if (!defined('e107_INIT')) { exit; }

require_once __DIR__.'/includes/Settings.php';

use ProBG\HolidayHours\Settings;

class holidayhours_setup
{
    // e107 runs refresh after an admin Git pull. Leave preferences untouched on refresh.
    public function install_post()
    {
        $this->addMissingDefaults();
    }

    public function upgrade_post()
    {
        $this->addMissingDefaults();
    }

    // Git pulls use refresh, which skips the normal e107 XML table upgrade.
    public function refresh_post()
    {
        $db = e107::getDb();
        $table = '`'.MPREFIX.'holidayhours_notice`';
        $checked = $db->gen("SHOW COLUMNS FROM $table WHERE Field='notice_show_hours'");
        if ($checked !== false && $db->fetch()) { return; }
        if ($checked === false || $db->gen("ALTER TABLE $table ADD COLUMN `notice_show_hours` tinyint unsigned NOT NULL DEFAULT '1' AFTER `notice_active`") === false) {
            e107::lan('holidayhours','admin',true);
            e107::getMessage()->addError(LAN_PLUGIN_HOLIDAYHOURS_UPDATE_ERROR);
        }
    }

    private function addMissingDefaults()
    {
        $config = e107::getPlugConfig('holidayhours');
        $missing = array_diff_key(Settings::DEFAULTS, (array) $config->getPref());
        if (!$missing) { return; }
        foreach ($missing as $key => $value) {
            $config->add($key, $value);
        }
        $config->save(false, false, false);
    }

    // Match the former XML cleanup before e107 clears the installed flag.
    public function uninstall_pre()
    {
        $config = e107::getPlugConfig('holidayhours');
        foreach (array_keys(Settings::DEFAULTS) as $key) {
            $config->remove($key);
        }
        $config->save(false, false, false);
    }
}
