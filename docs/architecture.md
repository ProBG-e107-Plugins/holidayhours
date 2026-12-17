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

## Stage 2 announcement management
Main administrator; native localized text with shared publication range, activity, priority and assigned locations. Dates use explicit UTC in this interim UI (site-local input planned); persisted Unix seconds; current validation limits timestamps to signed 32-bit range for legacy hosts. Creation/editing use transactions, no destructive deletion, revision increment on edits, and refusal to detach locations that already have schedule records. Plain text only in this stage. No frontend publishing yet.

## Approved dismissal policy
Default session cookie; optional always, 24 hours, 7 days, custom 1–8760 hours, or until notice ends. Key is notice ID and optionally requested language; revision is stored in the value (or 0 when reopening on revision is disabled). No personal data, no additional PHP session. Write only on actual dismissal, not when viewing or previewing. SameSite=Lax, Path=/, Secure on HTTPS, host-only. Persistent max age is capped by publication end. Session cookies have no Max-Age by definition; the value is checked against the publication end, even if the browser restores the session. Recheck publication eligibility and dismissal just before opening. If cookies are blocked, close for current page only. Manual shortcode opening must bypass automatic suppression. UI and modal wiring remain pending; this stage provides tested pure policy and manifest defaults. Site owner must classify the preference cookie and configure applicable consent requirements. Location and schedule changes must invalidate affected notice revisions before public release.


## Stage 3 calendar management
Select an announcement and one assigned location. Each local calendar date has a shared mode: normal, custom, closed or text. Normal does not infer a weekly schedule; it is a display label. Custom requires one or more strictly non-overlapping ranges (one HH:MM-HH:MM line each, maximum 48); adjacent ranges are allowed. Non-custom modes require empty intervals. Text mode requires a nonblank note in the content language. Notes are native e107 language rows marked with explicit ownership. Date identity remains scoped to the notice and location, and the same date may occur for another location. Editing a day may change its date but not move it to a different location. Deletion requires explicit confirmation, removes intervals and notes in every matching existing native language copy including disabled languages, and does not delete the notice or location. All mutations lock the notice, check its location assignment and day ownership, and increment the notice revision within the same transaction. Location changes increment associated notice revisions as well.
The DB CI job uses a disposable MariaDB 10.11 database and a PDO test adapter on PHP 5.6. This tests schema and actual SQL but not e107's DB wrapper, language-table admin, or public modal. Those live checks remain pending. The plugin remains disabled for automated display.
