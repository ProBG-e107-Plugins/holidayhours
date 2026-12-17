# Stage 1 – Foundation
Development version 0.1.0; target release 1.0.0. Frontend deliberately disabled. No runtime e107 compatibility is claimed yet.

## Localization
Use e107::lan with language directories and LAN_PLUGIN_HOLIDAYHOURS_ constants. English and Bulgarian keys must match. Additional installed languages must not require PHP changes.
The three *_text tables are intended for native e107 language copies (lan_<language>_<table>); operational tables remain shared. Source review of e107 v2.2.1 and v2.3.14 confirms Languages > Database discovers non-language tables, isTable(table, language) tests native copies, and normal DB queries can implicitly fall back. LanguageTables resolves explicit physical tables and fails closed; localized rows carry their source-language marker so copying data does not silently count as a translation. Runtime verification remains pending. Do not copy shared tables to language tables. Use e107 installed languages for the admin content-language selector; frontend uses e_LANGUAGE. Do not treat copied untranslated rows as translations. Strict fallback is default; optional site-default and English fallback must operate on whole messages to avoid mixed languages. No automatic language table creation or deletion is implemented in this stage.
Cache and dismissal identifiers must include resolved language and notice revision.

## Scheduling
Unix timestamps for publication bounds; start inclusive, end exclusive. Date rows are full local calendar dates. Intervals use integer minutes 0–1440, with 1440 only as end. Split overnight intervals across calendar dates or use a subsequent explicit overnight extension. Store notes independently in language tables. Admin CRUD must validate dates, modes, interval overlap, references and cascading cleanup.

## Location administration
Main administrator only in this stage. Shared location IDs, active state and sort order are written together with the selected language title in an InnoDB transaction. Physical table names are explicitly resolved, and text values encoded as SQL hex literals to avoid legacy escape and # placeholder behavior. CSRF token checked before changes. No destructive deletion yet. Create only the three *_text copies through the native e107 Languages > Database administration; do not copy shared operational tables. If the site default language changes after data entry, migrate language ownership explicitly; no automatic conversion is attempted.

## Next stages
1. Verify native database language behavior with real e107 installations.
2. Admin CRUD for locations, notices, dates, intervals and localized texts; permissions and CSRF.
3. Accessible responsive modal, design, SVG sprite, preferences, shortcodes and safe cache behavior.
4. Integration tests including cache, multiple languages, PHP and database versions; release only on approval.

## PHP compatibility policy
Minimum plugin syntax/runtime target PHP 5.6.40; CI tests PHP 5.6, 7.0–7.4 and 8.0–8.5. No scalar or return type declarations, null coalescing, visible class constants, or PHP 7-only callable invocation syntax. Validate input types explicitly, especially integer SQL parameters, and use finally for transaction cleanup. Keep native e107 APIs and CSRF hash_equals. Legacy PHP is unsupported upstream; use a maintained PHP version for new sites. Passing standalone tests does not establish that each PHP version is compatible with every e107 release or that the plugin works in a live installation.
