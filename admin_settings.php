<?php
// Compatibility for bookmarks. Never replay a form from the previous admin.
require_once __DIR__.'/../../class2.php';
if (!getperms('0')) { e107::redirect('admin'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET'); exit; }
$params = ['mode'=>'settings', 'action'=>'prefs'];
foreach (['language','clock','notice','location'] as $key) {
    if (isset($_GET[$key]) && is_string($_GET[$key])) { $params[$key] = $_GET[$key]; }
}
header('Location: admin_config.php?'.http_build_query($params, '', '&'), true, 302);
exit;
