<?php
require_once __DIR__.'/../../class2.php';
require_once e_HANDLER.'core_functions.php';
if (!getperms('0')) { e107::redirect('admin'); exit; }
e107::lan('holidayhours','global',true);
e107::lan('holidayhours','admin',true);
require_once __DIR__.'/includes/AdminScreen.php';
require_once __DIR__.'/includes/AdminDispatcher.php';

e107::css('holidayhours','css/admin.css');
e107::js('footer','{e_PLUGIN}holidayhours/js/admin.js');
new holidayhours_admin();
require_once e_ADMIN.'auth.php';
e107::getAdminUI()->runPage();
require_once e_ADMIN.'footer.php';
