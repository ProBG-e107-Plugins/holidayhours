<?php
if (!defined('e107_INIT')) { exit; }

define('LAN_PLUGIN_HOLIDAYHOURS_FOUNDATION', 'Foundation installed. Announcement management is not yet available.');
define('LAN_PLUGIN_HOLIDAYHOURS_DISABLED', 'Automatic display is disabled in this development version.');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICES', 'Announcements');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATIONS', 'Locations');
define('LAN_PLUGIN_HOLIDAYHOURS_SCHEDULE', 'Opening hours');
define('LAN_PLUGIN_HOLIDAYHOURS_DESIGN', 'Design');
define('LAN_PLUGIN_HOLIDAYHOURS_MISSING_TRANSLATION', 'Missing translation');
define('LAN_PLUGIN_HOLIDAYHOURS_STRICT', 'Hide untranslated content');
define('LAN_PLUGIN_HOLIDAYHOURS_DEFAULT_LANGUAGE', 'Use site default language');
define('LAN_PLUGIN_HOLIDAYHOURS_ENGLISH', 'Use English');
define('LAN_PLUGIN_HOLIDAYHOURS_CONTENT_LANGUAGE', 'Content language');
define('LAN_PLUGIN_HOLIDAYHOURS_TABLES_MISSING', 'Native language tables are missing. In e107 Languages > Database, create the three holidayhours_*_text tables only. Do not copy shared tables.');
define('LAN_PLUGIN_HOLIDAYHOURS_TABLES_READY', 'Native language tables are available.');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_TITLE', 'Location name');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ACTIVE', 'Active (all languages)');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ORDER', 'Sort order (all languages)');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ADD', 'Add location');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_SAVE', 'Save location');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_SAVED', 'Location saved.');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_ERROR', 'Unable to save or load locations. Check input, permissions and database tables.');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_INVALID', 'Invalid request or expired security token.');
define('LAN_PLUGIN_HOLIDAYHOURS_NO_LOCATIONS', 'No locations yet.');
define('LAN_PLUGIN_HOLIDAYHOURS_TRANSLATION_REQUIRED', 'Translation required');
define('LAN_PLUGIN_HOLIDAYHOURS_LOCATION_HELP', 'Location IDs, activity and sort order are shared across languages. Edit the name in each content language. Deactivate rather than delete during development.');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ADD', 'Add announcement');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_SAVE', 'Save announcement');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_SAVED', 'Announcement saved.');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_ERROR', 'Unable to save or load announcements. Verify dates, translations and assigned locations.');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_TITLE', 'Announcement title');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_BUTTON', 'Close button text');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_INTRO', 'Text above opening hours');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_OUTRO', 'Text below opening hours');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_START', 'Publish from (UTC)');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_END', 'Publish until (UTC)');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_PRIORITY', 'Priority');
define('LAN_PLUGIN_HOLIDAYHOURS_NOTICE_HELP', 'Dates are UTC in this development version. Schedule, priority, activity and assigned locations are shared across languages. Edit the text in each language. Saving an existing announcement increases its revision.');
