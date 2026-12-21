# ProBG Holiday Hours

Holiday opening hours announcements for e107 CMS.

Development version 0.2.0 supports text announcements and optional opening hours. Not ready for production. See [architecture](docs/architecture.md). Target PHP 5.6.40–8.5 (legacy versions for existing installations only) and e107 2.2.1 / 2.3.x. Public display is off by default. Enable it from Settings after configuring the localized announcement. Use {HOLIDAYHOURS_BUTTON} to open the current announcement manually.


## Administration
Open Plugin Manager → Holiday Hours → Configure. The native e107 menu opens Announcements. Choose Add announcement and set **Show opening hours (all languages)**.

- **No** displays the announcement without a location or calendar. Disabling opening hours keeps existing locations and dates for later use.
- **Yes** requires a location. Create one under Locations if needed. Saving a new announcement opens its calendar. Add dates for at least one active location.

The setting applies to every translation of this announcement. Edit one record at a time. Use Settings to enable public display after checking translations and schedules. The language switch changes the translation being edited. Publication times and location assignments are shared. Save edits before switching language or timezone.

The plugin keeps admin_config.php as its entry point. Previous admin GET bookmarks redirect to the corresponding screen. Reload old forms before editing. Administration still requires a main administrator. No database migration or reinstall is needed for this UI change.

The public announcement can be dismissed only using its own close or confirmation button, including keyboard activation. Escape, clicking outside the panel or accepting cookies must not dismiss it or save a dismissal preference.

## Updating from e107
Plugin Manager runs a refresh after a Git pull. e107 overwrites preferences listed in `plugin.xml` during that step. Keep editable defaults in `Settings::DEFAULTS` only. Installation and version upgrades add missing keys through `holidayhours_setup.php`. Refresh leaves saved values untouched.

Update in place. If an earlier refresh already reset your preferences, restore them once in Settings after updating. Check public display, delay, dismissal frequency and colors. The admin Git refresh adds the opening hours column automatically. For a manual file update, run the plugin upgrade in e107. Existing announcements keep opening hours enabled. Clear cached JavaScript after updating.
