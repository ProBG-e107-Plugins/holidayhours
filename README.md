# ProBG Holiday Hours

Holiday opening hours announcements for e107 CMS.

Stage 5 development: locations, announcements, calendar, public modal and site-local publication times (0.1.0). Not ready for production. See [architecture](docs/architecture.md). Target PHP 5.6.40–8.5 (legacy versions for existing installations only) and e107 2.2.1 / 2.3.x. Public display is off by default. Enable it from Settings after configuring complete localized schedules. Use {HOLIDAYHOURS_BUTTON} to open the current announcement manually.


## Administration
Open Plugin Manager → Holiday Hours → Configure. The native e107 menu opens Announcements. Add a location first, then create an announcement and select its locations. Saving a new announcement opens its calendar. Switch location tabs and add dates. Edit one record at a time. Use Settings to enable public display after checking translations and schedules. The language switch changes the translation being edited. Publication times and location assignments are shared. Save edits before switching language or timezone.

The plugin keeps admin_config.php as its entry point. Previous admin GET bookmarks redirect to the corresponding screen. Reload old forms before editing. Administration still requires a main administrator. No database migration or reinstall is needed for this UI change.

## Updating from e107
Plugin Manager runs a refresh after a Git pull. e107 overwrites preferences listed in `plugin.xml` during that step. Keep editable defaults in `Settings::DEFAULTS` only. Installation and version upgrades add missing keys through `holidayhours_setup.php`. Refresh leaves saved values untouched.

Update in place. If an earlier refresh already reset your preferences, restore them once in Settings after updating. Check public display, delay, dismissal frequency and colors. Existing announcements and calendars need no migration.
