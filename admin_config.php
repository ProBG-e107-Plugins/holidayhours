<?php
require_once __DIR__.'/../../class2.php';
if (!getperms('0')) {
    e107::redirect('admin');
    exit;
}
e107::lan('holidayhours', 'global', true);
e107::lan('holidayhours', 'admin', true);
require_once __DIR__.'/includes/LocationRepository.php';
require_once e_ADMIN.'auth.php';

use ProBG\HolidayHours\LanguageTables;
use ProBG\HolidayHours\LocationRepository;

function holidayhours_admin_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$db = e107::getDb();
$tables = LanguageTables::fromE107($db);
$languages = $tables->languages();
$requested = $_SERVER['REQUEST_METHOD'] === 'POST' ? (isset($_POST['language']) ? $_POST['language'] : '') : (isset($_GET['language']) ? $_GET['language'] : $tables->baseLanguage());
$language = is_string($requested) && in_array($requested, $languages, true) ? $requested : $tables->baseLanguage();
$token = defined('e_TOKEN') ? (string) e_TOKEN : '';
$messages = [];
$repo = new LocationRepository($db, $tables, MPREFIX);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provided = (isset($_POST['e-token']) ? $_POST['e-token'] : null);
    if ($token === '' || !is_string($provided) || !hash_equals($token, $provided) ||
        !is_string($requested) || $requested !== $language || !in_array($language, $languages, true)) {
        $messages[] = LAN_PLUGIN_HOLIDAYHOURS_LOCATION_INVALID;
    } elseif (!$tables->ready($language)) {
        $messages[] = LAN_PLUGIN_HOLIDAYHOURS_TABLES_MISSING;
    } else {
        $id = filter_var((isset($_POST['id']) ? $_POST['id'] : null), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        $order = filter_var((isset($_POST['sort']) ? $_POST['sort'] : null), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>2147483647]]);
        $title = (isset($_POST['title']) ? $_POST['title'] : null);
        $active = (isset($_POST['active']) ? $_POST['active'] : null);
        try {
            if ($id === false || $order === false || !is_string($title) || !in_array($active, ['0','1'], true)) {
                throw new InvalidArgumentException('Invalid input');
            }
            $repo->save($id, $language, $title, (int) $active, $order);
            $messages[] = LAN_PLUGIN_HOLIDAYHOURS_LOCATION_SAVED;
        } catch (Exception $e) {
            $messages[] = LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ERROR;
        } catch (Error $e) {
            $messages[] = LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ERROR;
        }
    }
}

$h = 'holidayhours_admin_escape';
$html = '<p><a href="admin_notices.php?language='.rawurlencode($language).'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_NOTICES).'</a> | <a href="admin_schedule.php?language='.rawurlencode($language).'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE).'</a> | <a href="admin_settings.php">'.$h(LAN_PLUGIN_HOLIDAYHOURS_SETTINGS).'</a></p>';
foreach ($messages as $message) { $html .= '<p role="status">'.$h($message).'</p>'; }
$html .= '<form method="get" action="admin_config.php"><label for="hh-language">'.$h(LAN_PLUGIN_HOLIDAYHOURS_CONTENT_LANGUAGE).'</label> <select class="form-control" id="hh-language" name="language">';
foreach ($languages as $lang) {
    $html .= '<option value="'.$h($lang).'"'.($lang === $language ? ' selected' : '').'>'.$h($lang).'</option>';
}
$html .= '</select> <button class="btn btn-default" type="submit">'.$h(LAN_GO).'</button></form>';
if (!$tables->ready($language)) {
    $html .= '<p class="alert alert-warning">'.$h(LAN_PLUGIN_HOLIDAYHOURS_TABLES_MISSING).'</p>';
} else {
    $html .= '<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_TABLES_READY).'</p><h3>'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS).'</h3><p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_HELP).'</p>';
    try {
        $rows = $repo->all($language);
        if (!$rows) { $html .= '<p>'.$h(LAN_PLUGIN_HOLIDAYHOURS_NO_LOCATIONS).'</p>'; }
        $rows[] = ['location_id'=>0,'location_title'=>'','location_order'=>0,'location_active'=>1];
        foreach ($rows as $row) {
            $id = (int) $row['location_id'];
            $html .= '<form class="well" method="post" action="admin_config.php"><fieldset><legend>'.
                $h($id ? '#'.$id : LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ADD).'</legend>'.
                '<input type="hidden" name="e-token" value="'.$h($token).'"><input type="hidden" name="id" value="'.$id.'">'.
                '<input type="hidden" name="language" value="'.$h($language).'">'.
                '<label for="hh-title-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_TITLE).'</label>'.
                '<input class="form-control" id="hh-title-'.$id.'" name="title" maxlength="255" required value="'.$h($row['location_title']).'" placeholder="'.$h(LAN_PLUGIN_HOLIDAYHOURS_TRANSLATION_REQUIRED).'">'.
                '<label for="hh-active-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ACTIVE).'</label>'.
                '<select class="form-control" id="hh-active-'.$id.'" name="active"><option value="1"'.((int)$row['location_active'] === 1 ? ' selected' : '').'>'.$h(LAN_YES).'</option><option value="0"'.((int)$row['location_active'] === 0 ? ' selected' : '').'>'.$h(LAN_NO).'</option></select>'.
                '<label for="hh-order-'.$id.'">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ORDER).'</label><input class="form-control" type="number" min="0" max="2147483647" id="hh-order-'.$id.'" name="sort" required value="'.(int)$row['location_order'].'">'.
                '<button class="btn btn-primary" type="submit">'.$h($id ? LAN_PLUGIN_HOLIDAYHOURS_LOCATION_SAVE : LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ADD).'</button></fieldset></form>';
        }
    } catch (Exception $e) {
        $html .= '<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ERROR).'</p>';
    } catch (Error $e) {
        $html .= '<p class="alert alert-danger">'.$h(LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ERROR).'</p>';
    }
}
e107::getRender()->tablerender(LAN_PLUGIN_HOLIDAYHOURS_NAME, $html);
require_once e_ADMIN.'footer.php';

