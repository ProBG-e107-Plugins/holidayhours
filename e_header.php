<?php
if (!defined('e107_INIT')) { exit; }
if (defined('USER_AREA') && USER_AREA && (!defined('e_ADMIN_AREA')||!e_ADMIN_AREA) && e107::isInstalled('holidayhours')) {
    // Register the shell even when disabled; the uncached endpoint decides eligibility.
    // This also permits newly activated announcements on previously cached pages.
    $config=['endpoint'=>e_PLUGIN_ABS.'holidayhours/public.php','sprite'=>e_PLUGIN_ABS.'holidayhours/images/icons.svg','language'=>e_LANGUAGE];
    e107::css('holidayhours','css/modal.css');
    e107::js('inline','window.ProBGHolidayHoursConfig='.json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';',null,1);
    e107::js('footer','{e_PLUGIN}holidayhours/js/dismissal.js',null,4);
    e107::js('footer','{e_PLUGIN}holidayhours/js/modal.js',null,5);
}
