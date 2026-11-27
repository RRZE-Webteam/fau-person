# History: Realignment of FAU Person

As of 27 November 2026, compared to version 3.10.10.

FAU Person is now intended only for contacts that are not listed in the FAU person and organisation directory (FAUdir), for example external people or institutions. People of FAU are displayed by the FAUdir plugin.


## Removed features

- **Synchronisation with UnivIS:** Contact data is no longer fetched from or matched against UnivIS. This includes the UnivIS ID field, the option "Use UnivIS data" and the "Data source" column in the contact list.
- **Search for UnivIS IDs:** The sub page in the contacts menu has been removed.
- **Locations:** The management of locations, including the shortcode `[standort]`, the block and the location pages, has been removed.
- **TinyMCE buttons:** The menu entries for inserting contacts in the classic editor have been removed.
- **Feeds and oEmbed for contacts:** Contacts are no longer available as RSS feeds and can no longer be embedded via oEmbed.
- **English translation files:** Only German translations are provided.


## Changed features

- **One-time data migration on update:** Existing contacts linked to UnivIS are completed once with missing information and are treated as locally maintained contacts afterwards. Addresses taken from locations are copied into the contacts.
- **Self-deactivation:** If a website has no published contacts, the plugin deactivates itself after the update.
- **Widget is optional:** The classic widget "Contact card" is disabled by default and can be enabled in the settings.
- **Published contacts only:** Drafts, private and deleted contacts are no longer displayed anywhere.
- **Cache:** The cache is refreshed specifically for the edited contact, takes the language into account and can be bypassed for logged-in users (new setting).
- **Language:** The plugin's source texts are now English. The German interface is provided by translation files. A formal German translation has been added.
- **Security:** Input and output are validated and escaped more thoroughly in several places.


## New settings

Under **Settings › FAU Person**, tab "Advanced settings":

- **No cache for logged-in users** (default: on)
- **Enable widget (only usable with older themes using the Classic Editor)** (default: off)


## Unchanged

- The shortcodes `[kontakt]` and `[kontaktliste]` and the block continue to work as before.
- Older themes that call the plugin directly are still supported.
