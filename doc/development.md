# FAU Person – Developer Guide

This document is for developers and LLM-based coding assistants working on this plugin. It explains the purpose, architecture, runtime flow, data model and the rules that apply to changes. User documentation lives at
https://www.wp.rrze.fau.de/plugins/inhaltsseiten-mit-funktionen-erweitern/fau-person/

Authoritative engineering standard: [RRZE WordPress Plugin Engineering Standard](https://github.com/RRZE-Webteam/SPEC/blob/main/RRZE-WordPress-Plugin.md). If this document and the standard disagree, the standard wins.


## 1. Purpose and scope

FAU Person provides business cards ("Visitenkarten") for **contacts that are not part of FAUdir**, the central person and organisation directory of FAU. Typical contacts are external lecturers, guests, project partners or external institutions. They are maintained locally per website.

People and organisational units of FAU are displayed by the **FAUdir** plugin, not by FAU Person. Do not add features that duplicate FAUdir.

Historical note: the plugin used to synchronise contacts from UnivIS (the former FAU directory) and managed "Standorte" (locations). Both were removed. A one-time upgrade routine migrates the remaining data (see section 6).

Important consequences:

- **No external directory lookups at runtime.** All output is built from locally stored post meta.
- **Only published contacts are ever rendered** (`Data::is_published_contact()`).
- **Contact data is not exposed machine-readably:** no REST API, no feeds, no oEmbed (see section 8).


## 2. Repository layout

```
fau-person.php          Bootstrap: plugin header, PSR-4 autoloader, activation/deactivation, init hooks
compatibility.php       Global legacy classes FAU_Person_Shortcodes and FAU_Person for old themes
includes/
  Main.php              Wires all components together (see section 3)
  Config.php            Central configuration: defaults, settings fields, shortcode/block parameters, capabilities
  Settings.php          Settings page (Settings > FAU Person) and option access
  Upgrade.php           One-time, versioned upgrade routine via WP-Cron
  PublicAccess.php      Blocks feeds and oEmbed for contacts
  Data.php              Reads contact data and builds the HTML output for all formats
  Schema.php            HTML building blocks with schema.org microdata (name, address, contact points, images, ...)
  Taxonomy/             CPT "person" and taxonomy "persons_category", admin list columns and filters
  Metaboxes/            Edit screen fields (CMB2)
  Shortcodes/           [kontakt]/[kontaktliste] shortcodes, the "Kontakt" block and the output cache
  Templates/            single/archive templates for the CPT (generic and FAU-theme variants)
  Widgets/              Optional classic widget (disabled by default)
  UnivIS/Import.php     One-time UnivIS import used only by the upgrade routine
  UnivIS/Sanitizer.php  Phone number and time formatting (still used for local data)
src/js/, src/sass/      Asset sources
js/, css/               Built assets (committed, generated – never edit by hand)
languages/              fau-person.pot, de_DE and de_DE_formal (.po/.mo/.l10n.php)
vendor/cmb2/            CMB2 (runtime dependency, planned for removal)
scripts/                Node build scripts (assets, version sync, readme)
doc/                    Developer documentation (index: doc/README.md)
```

Namespace root `FAU_Person\` maps to `includes/` via the autoloader in `fau-person.php` (one class per file, file name = class name).


## 3. Runtime flow

### Bootstrap (`fau-person.php`)

1. Loads `compatibility.php` and CMB2 (`vendor/cmb2/cmb2/init.php`), registers the PSR-4 autoloader.
2. `init` priority 0: `loadTextdomain()` loads `languages/`.
3. `init` priority 0: `loaded()` checks the minimum PHP/WP versions (`Config::get('RRZE_PHP_VERSION')`, `Config::get('RRZE_WP_VERSION')`). On failure it shows an admin notice and stops. Otherwise it creates `Main` and calls `Main::onLoaded()`. It also re-creates the role `person_editor_role` if missing.
4. Activation: version check, role `person_editor_role` ("Contact editor"), capabilities for editor/administrator. Deactivation: clears the plugin's cron events, removes capabilities and the role, flushes rewrite rules.

### `Main::onLoaded()` – order matters

1. Frontend style handling (`detectFrontendShortcodes`, late printing of `css/fau-person.css` when a shortcode was rendered) and admin assets.
2. `Upgrade` – schedules the one-time upgrade if needed.
3. `Cache::registerHooks()` – targeted cache invalidation.
4. `PublicAccess` – blocks feeds and oEmbed.
5. `Settings` – settings page; the instance is passed to the following components.
6. Image sizes `person-thumb-v3`, `person-thumb-page-v3`.
7. `Taxonomy` – registers CPT `person` and taxonomy `persons_category` on `init`.
8. `Templates` – `single_template`/`archive_template` filters. A theme file `single-person.php`/`archive-person.php` always wins. Otherwise the plugin uses its `*-fau-theme.php` variant when `Templates::isFAUTheme()` is true (theme name listed in `Config` key `fauthemes`), else the generic template. FAU-Elemental is intentionally not in that list.
9. `Metaboxes` – CMB2 field definitions for the edit screen.
10. `Shortcodes` – shortcodes and the block. The block is registered on `init` with the editor script `js/kontakt-block.js` (built from `src/js/kontakt-block.js` and `src/js/lib/gutenberg.js`). It depends on the WordPress packages `wp-blocks`, `wp-element`, `wp-block-editor`, `wp-components` and `wp-server-side-render` and receives its configuration via `wp_localize_script()` as `kontaktConfig`.
11. `Widgets` – only if the setting "Enable widget" is on.

### Rendering a shortcode or block

```
[kontakt id="12"] / block "fau-person/kontakt"
  -> Shortcodes\Kontakt::shortcode_kontakt()
       -> Config::getShortcodeDefaults() + shortcode_atts() + translate_parameters()
       -> Data::get_display_field()                 which fields to show
       -> Cache::get()  (skipped for nocache or logged-in users, see section 7)
       -> for each ID: Data::is_published_contact()
            -> Data::fau_person_markup() / _page() / _sidebar() / _card() / _shortlist() / _tablerow()
                 -> Data::get_kontakt_data() -> Data::get_fields()   (local post meta only)
                 -> Schema::create_*()                               (HTML + microdata)
       -> Cache::update() with dependencies (contact IDs incl. linked contacts)
```

`[kontaktliste category="slug"]` works the same way but queries published contacts of a category (limit 100, `unlimited` lifts it) and records the category as a cache dependency. `[kontakt category="…"]` delegates to the list. The block uses the shortcode function as `render_callback`.


## 4. Data model

### Post type and taxonomy

- CPT `person` (labels "Kontakt"/"Contact"), custom capability type `person` (`Config::getCapabilities()`), public, archive configurable in the settings. **No `show_in_rest`**, no feeds (`'feeds' => false`).
- Taxonomy `persons_category`, hierarchical, no `show_in_rest`.

### Post meta (all prefixed `fau_person_`)

| Group | Keys |
|---|---|
| Type | `typ` (`realperson`, `realmale`, `realfemale`, `einrichtung`, `pseudo`) |
| Name | `honorificPrefix`, `givenName`, `familyName`, `honorificSuffix`, `alternateName` |
| Organisation | `jobTitle`, `worksFor`, `department` |
| Contact | `telephone`, `faxNumber`, `mobilePhone`, `email`, `url`, `pgp`, `telephone_select` (`erl`, `nbg`, standard – controls phone formatting) |
| Address | `streetAddress`, `postalCode`, `addressLocality`, `addressCountry`, `workLocation` (room), `contactPoint` |
| Office hours | `hoursAvailable_text` (headline), `hoursAvailable` (free text), `hoursAvailable_group` (array of `repeat`, `repeat_submode` (array of weekday numbers 1–7), `starttime`, `endtime`, `office`, `comment`) |
| Texts | `description`, `small_description`, `link` |
| Social media | `<network>_url` for each entry of `Config::getSocialMediaList()` |
| Linked contacts | `connection_id` (array of contact IDs), `connection_text`, `connection_options`, `connection_only` |
| Legacy | `univis_id`, `univis_sync` (removed by the upgrade when processed), `univis_import` (import result marker) |

Meta keys, option names, transients, cron hooks, shortcode names, block names and the text domain are a compatibility surface (SPEC §53). Do not rename them.

### Options and transients

| Name | Purpose |
|---|---|
| `_fau_person` | Plugin settings. Keys are `<section>_<field>`, e.g. `constants_cache_skip_logged_in`, `constants_widget_enabled` |
| `fau_person_upgrade_version` | Installed upgrade version (autoloaded) |
| `fau_person_univis_import_errors` | Error counter of the one-time UnivIS import |
| `fau_person_shortcode_<md5>` | Transients with rendered shortcode/block HTML |
| `fau_person_shortcode_index` | Cache index (not autoloaded) |


## 5. Configuration (`includes/Config.php`)

`FAU_Person\Config` is a static class and the single source for defaults and structured configuration (SPEC §8, §16).

- `Config::get($key, $default)` / `Config::set($key, $value)` / `has()` / `reset()` / `getConstants()` for scalar defaults such as `Shortcode_Cache_TTL`, `Shortcode_Cache_Skip_Logged_In`, `Widget_Enabled`, `fauthemes`. Values set with `set()` override defaults for the current request only. Presence is checked with `array_key_exists()`, so `0`, `''`, `false` and `[]` are valid values.
- Structured getters: `getOptionName()`, `getMenuSettings()`, `getSections()`, `getFields()` (settings page fields), `getShortcodeSettings()` / `getShortcodeDefaults()` (shortcode and block parameters), `getCapabilities()`, `getSocialMediaList()`, `getImageSizes()`, `getHelpTab()`, `getHelpTabSidebar()`, `getUnivISKeyFields()`.
- Translated strings are created when a getter is called, after the text domain has been loaded.
- `scripts/build-version.js` writes `RRZE_PHP_VERSION` and `RRZE_WP_VERSION` from `package.json` into `Config.php`. Do not edit those two values by hand.

New settings: add a field to `getFields()` and put its default into the defaults array, referenced via `self::get()`. Read the value through the `Settings` instance (`getOption($section, $name, $default)`) or, where no instance is available, from `get_option(Config::getOptionName())` with the same default.


## 6. Upgrade routine (`includes/Upgrade.php`)

Runs once per site, in the background via WP-Cron, so no page request is blocked.

- `init` (priority 20): if `fau_person_upgrade_version` < `Upgrade::VERSION`, schedule `fau_person_upgrade`.
- `fau_person_upgrade` (`runUpgrade()`): marks the version as done first, then:
  - Version < 1: removes the old cron hook `fau_person_data_async_task`, migrates locations (`migrateStandorte()`: copies inherited addresses into contacts, deletes all `standort` posts). Then, **if the site has no published contacts, the plugin deactivates itself** (not when network-activated). This check runs only once, so a site can later re-activate the plugin on purpose.
  - Version < 3: deletes the `rewrite_rules` option so WordPress rebuilds the rules without contact feeds.
  - Schedules `fau_person_univis_import`.
- `fau_person_univis_import` (`runUnivISImport()`): processes 10 contacts with a `univis_id` per run (next run after 30 s). `UnivIS\Import::importPerson()` fetches the person once via HTTPS and fills **only empty** local fields (values sanitised). Afterwards `univis_id` and `univis_sync` are removed, also if nothing was found. Only connection errors and HTTP 5xx keep the ID; retry after one hour, at most 5 failures.

Versions: 1 = locations, self-deactivation, import · 2 = import again for remaining IDs · 3 = rebuild rewrite rules. To add a migration, increase `Upgrade::VERSION` and guard the new step with `if ($installed < N)`. Steps must be idempotent and multisite-safe (they run per site).

Manual run: `wp cron event run fau_person_upgrade --url=<site>`, then `wp cron event run fau_person_univis_import --url=<site>`.


## 7. Output cache (`includes/Shortcodes/Cache.php`)

- Rendered HTML of `[kontakt]`, `[kontaktliste]` and the block is stored as a transient for `Shortcode_Cache_TTL` (6 hours).
- Cache key: MD5 of the shortcode arguments, the display fields, the list limit and the locale (`determine_locale()`), so multilingual sites get one entry per language.
- Each entry is listed in the index option with its dependencies: contact IDs (including linked contacts) and category slugs.
- Targeted invalidation:
  - `save_post_person`, `trashed_post`, `untrashed_post`, `before_delete_post`: entries containing that contact and lists of its categories.
  - `set_object_terms` (`persons_category`): lists of the old and new categories.
  - Featured image changed (`_thumbnail_id` meta) or attachment edited/deleted: entries of the affected contacts.
  - Plugin settings saved: whole cache (`Cache::flush()`).
- Setting "No cache for logged-in users" (default on): logged-in users never read from the cache. Output is rendered fresh and written back.
- Shortcode attribute `nocache` skips reading the cache.

The single contact page (`single-person*.php`) is not cached.


## 8. Visibility and privacy rules

- Only contacts with status `publish` are rendered anywhere: shortcode, block, widget and linked contacts. Use `Data::is_published_contact()` for any new output path.
- No REST API for the CPT, the taxonomy or the meta. Note: the block editor requires `show_in_rest` (roadmap E1). Enabling it must go together with restricting REST access to authenticated users with edit capabilities.
- `PublicAccess` returns 404 for contact feeds (archive, `?post_type=person&feed=…`, category feeds, comment feeds) and the embed page, removes contacts from search feeds, blocks the oEmbed endpoint for contacts and removes oEmbed discovery links.


## 9. Backward compatibility

Old themes and plugins still call legacy APIs. Keep them working:

- `compatibility.php` (global namespace, loaded with `require_once`, not via the autoloader): `FAU_Person_Shortcodes::fau_person($args)`, `FAU_Person_Shortcodes::fau_person_page($id)` and the empty marker class `FAU_Person` (used with `class_exists('FAU_Person')`). Used by FAU-Einrichtungen, the faculty themes, rrze-2019, RRZE-2017 and FAU-Blog.
- Namespaced calls from other code: `FAU_Person\Data::get_contact_list()`, `::get_contactdata()`, `::get_kontakt_data()`, `::fau_person_page()` (faculty themes, fau-events, rrze-rsvp). Do not change these signatures.
- `Data::get_fields($id, $univis_id, $defaults, $ignore_connection, $setfields)` keeps its signature. `$univis_id`, `$defaults` and `$setfields` are ignored.
- While FAU Person is active, FAUdir does not register `[kontakt]`/`[kontaktliste]`. After deactivation FAUdir takes over and resolves old contact IDs via its `old_person_post_id` meta.
- Planned (R1): move the namespace to `FAU\Person` and keep `FAU_Person\*` working via `class_alias()` in the autoloader.


## 10. Coding rules

- Follow the RRZE standard: WordPress APIs, K&R braces, four-space indentation, namespaced classes, no PHP arrow functions, no anonymous functions for hooks (use named methods).
- Never trust input, check capabilities, **escape at output** (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Much of `Data.php`/`Schema.php` still concatenates values that were sanitised on save. When you touch such code, add late escaping.
- Wrap all plugin output in `.fau-person` and scope CSS below it.
- Logging only via the rrze-log actions: `do_action('rrze.log.error'|'rrze.log.warning'|'rrze.log.notice'|'rrze.log.info', $message, $context)`. Message prefix `Plugin: fau-person: …`, placeholders like `{key}` with values in `$context`. No `error_log()`, `var_dump()` or `console.*`.
- **Line endings:** most PHP and JS files use CRLF, some are mixed. Preserve them. Tools that rewrite whole files, such as Python in text mode or some editors, silently change them. Check with `git diff --stat` versus `git diff --stat --ignore-cr-at-eol`.
- PHP function names are case-insensitive (e.g. `getmenuSettings()`). Keep this in mind when searching or replacing calls.
- `Data::get_viewsettings()` instantiates `Settings` on each call. It is expensive; avoid calling it in loops.


## 11. Internationalisation

- Source strings are **English**, text domain `fau-person`. German is provided by `languages/fau-person-de_DE.*` and `fau-person-de_DE_formal.*` (both use the formal "Sie"). No English translation files.
- Translator comments use `/* translators: … */`.
- After changing strings:

```bash
wp i18n make-pot . languages/fau-person.pot --domain=fau-person --exclude=node_modules,vendor,src,css,doc,scripts --skip-audit --headers='{"Report-Msgid-Bugs-To":"https://github.com/RRZE-Webteam/fau-person/issues","Last-Translator":"RRZE-Webteam <webmaster@fau.de>","Language-Team":"RRZE-Webteam"}'
```

  Then update both German `.po` files and regenerate the binaries:

```bash
wp i18n make-mo languages
```

```bash
wp i18n make-php languages
```

- Every English source string must map to exactly one German text. Do not reuse an English string for two different German meanings.


## 12. Build and release

- `package.json` is the source of version, compatibility and repository metadata. The version is propagated by `scripts/build-version.js`.
- `npm run dev`: builds unminified assets with source maps, bumps the dev version (`x.y.z-N`), regenerates `readme.txt`. Run it after every code change. Source maps in `css/` and `js/` are git-ignored.
- `npm run build`, `npm run prod`, `npm run release`: production builds and releases. **Only run by the maintainer, never by an assistant.**
- `main` must be directly deployable: built assets in `js/` and `css/` are committed.
- `README.md`: the maintainer defines the chapter order. Change content within chapters only.


## 13. Testing

No automated test suite exists. Recommended checks for changes:

- `php -l` on changed files; `phpcs --standard=WordPress` and `wp plugin check fau-person` where available.
- On a test site: shortcode/block output for all formats, unpublished contacts not shown, cache invalidation after editing a contact, settings page, upgrade routine on a site with legacy data (UnivIS IDs, locations) and on a site without published contacts.
- Feeds and oEmbed for contacts return 404; `/wp-json/wp/v2/person` does not exist.
- Multisite: activation per site, roles and capabilities per site.


## 14. Known issues and roadmap

- E1: edit contact content in the block editor (requires `show_in_rest` plus restricted REST access).
- E2: replace CMB2 with WordPress components (`@wordpress/components`) and `register_post_meta()`, switch the build to `@wordpress/scripts`. Keep the existing meta keys and formats.
- E3: settings to switch off linked contacts and office hours (input and output).
- R1: namespace `FAU\Person` with backward-compatible aliases.
- Smaller items: table format without header row (A1), admin assets loaded on all admin pages (W1), no `uninstall.php` (W2), remaining closures (W3), CSS scoping (W4), dev dependency audit (W5), commented-out legacy code (W9), remaining Allman-style braces (W10).
