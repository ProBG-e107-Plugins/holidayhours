<?php
if (!defined('e107_INIT')) { exit; }
class holidayhours_shortcodes
{
    /** Hidden until a fresh endpoint response confirms an active notice. */
    public function sc_holidayhours_button($parm=null,$mod='')
    {
        if (!e107::isInstalled('holidayhours')||!defined('USER_AREA')||!USER_AREA) { return ''; }
        return '<button type="button" class="btn probg-hh-trigger" data-probg-hh-open hidden></button>';
    }

    public function sc_holidayhours($parm=null,$mod='')
    {
        return $this->sc_holidayhours_button($parm,$mod);
    }
}
