<?php
if (!defined('e107_INIT')) { exit; }

use ProBG\HolidayHours\AdminScreen;

class holidayhours_admin extends e_admin_dispatcher
{
    protected $defaultMode = 'main';
    protected $defaultAction = 'list';
    protected $modes = [
        'main' => ['controller'=>'holidayhours_controller','index'=>'list'],
        'locations' => ['controller'=>'holidayhours_controller','index'=>'list'],
        'schedule' => ['controller'=>'holidayhours_controller','index'=>'list'],
        'settings' => ['controller'=>'holidayhours_controller','index'=>'prefs'],
    ];
    protected $adminMenu = [
        'main/list' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICES],
        'main/create' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ADD],
        'locations/list' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS],
        'locations/create' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ADD],
        'schedule/list' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE],
        'settings/prefs' => ['caption'=>LAN_PLUGIN_HOLIDAYHOURS_SETTINGS],
    ];
    protected $adminMenuAliases = [
        'main/edit'=>'main/list','locations/edit'=>'locations/list',
        'schedule/create'=>'schedule/list','schedule/edit'=>'schedule/list','schedule/remove'=>'schedule/list',
    ];
    protected $pageTitles = [
        'main/edit'=>LAN_PLUGIN_HOLIDAYHOURS_NOTICE_EDIT,
        'locations/edit'=>LAN_PLUGIN_HOLIDAYHOURS_LOCATION_EDIT,
        'schedule/create'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_ADD,
        'schedule/edit'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_EDIT,
        'schedule/remove'=>LAN_PLUGIN_HOLIDAYHOURS_DAY_DELETE,
    ];

    public function init()
    {
        $this->menuTitle = LAN_PLUGIN_HOLIDAYHOURS_NAME;
        if (isset($_GET['language']) && is_string($_GET['language']) &&
            preg_match('/^[A-Za-z][A-Za-z0-9_]{0,62}$/D', $_GET['language'])) {
            foreach ($this->adminMenu as $key=>$item) {
                list($mode,$action) = explode('/', $key);
                $this->adminMenu[$key]['uri'] = e_PLUGIN_ABS.'holidayhours/admin_config.php?mode='.$mode.
                    '&amp;action='.$action.'&amp;language='.rawurlencode($_GET['language']);
            }
        }
    }
}

// Custom controller keeps multilingual, multi-table writes inside the repositories.
class holidayhours_controller extends e_admin_controller
{
    private $screen;

    public function init()
    {
        $this->screen = new AdminScreen($this->getMode(), $this->getAction(), $_GET);
        if ($this->getAction() !== 'remove') { $this->addTitle(); }
    }

    private function submit()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
        $result = $this->screen->submit($_POST);
        if ($result) {
            e107::getMessage()->addSuccess($result['message'], 'default', true);
            header('Location: '.$result['url'], true, 303);
            exit;
        }
    }

    public function CreateObserver() { $this->submit(); }
    public function EditObserver() { $this->submit(); }
    public function RemoveObserver() { $this->submit(); }
    public function PrefsObserver() { $this->submit(); }
    public function ListPage() { return $this->screen->render(); }
    public function CreatePage() { return $this->screen->render(); }
    public function EditPage() { return $this->screen->render(); }
    public function RemovePage() { return $this->screen->render(); }
    public function PrefsPage() { return $this->screen->render(); }
}
