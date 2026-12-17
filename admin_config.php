<?php
require_once __DIR__.'/../../class2.php';
if (!getperms('P')) {
    e107::redirect('admin');
    exit;
}
e107::lan('holidayhours', 'global', true);
e107::lan('holidayhours', 'admin', true);
require_once e_ADMIN.'auth.php';
$parser = e107::getParser();
e107::getRender()->tablerender(LAN_PLUGIN_HOLIDAYHOURS_NAME,
    '<p>'.$parser->toHTML(LAN_PLUGIN_HOLIDAYHOURS_FOUNDATION, false, 'TITLE').'</p><p>'.
    $parser->toHTML(LAN_PLUGIN_HOLIDAYHOURS_DISABLED, false, 'TITLE').'</p>');
require_once e_ADMIN.'footer.php';
