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
