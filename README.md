[![Aktuelle Version](https://img.shields.io/github/package-json/v/rrze-webteam/fau-person/master?label=Version)](https://github.com/RRZE-Webteam/fau-person)
[![Release Version](https://img.shields.io/github/v/release/rrze-webteam/fau-person?label=Release+Version)](https://github.com/rrze-webteam/fau-person/releases/)
[![GitHub License](https://img.shields.io/github/license/rrze-webteam/fau-person)](https://github.com/RRZE-Webteam/fau-person)
[![GitHub issues](https://img.shields.io/github/issues/RRZE-Webteam/fau-person)](https://github.com/RRZE-Webteam/fau-person/issues)

# FAU-Person

Visitenkarten für Kontakte, die nicht im Personen- und Einrichtungsverzeichnis der FAU (FAUdir) enthalten sind, zum Beispiel externe Lehrbeauftragte, Gäste, Projektpartner oder externe Einrichtungen.


## Wichtig: Personen der FAU über FAUdir

Personen und Einrichtungen der FAU werden über das Plugin **FAUdir** angezeigt, nicht mehr über FAU-Person. FAU-Person ist nur noch für Kontakte gedacht, die es in FAUdir nicht gibt. Diese Kontakte werden lokal im Webauftritt gepflegt.

Wird FAU-Person auf einem Webauftritt nicht mehr gebraucht, kann es deaktiviert werden. FAUdir übernimmt dann die Shortcodes `[kontakt]` und `[kontaktliste]`.

## Contributors

* RRZE-Webteam, https://www.rrze.fau.de

## Copyright

GNU General Public License (GPL) Version 3

## Dokumentation

Anleitung mit Anwendungsbeispielen:
https://www.wp.rrze.fau.de/plugins/inhaltsseiten-mit-funktionen-erweitern/fau-person/

Dokumentation für Entwickler (Englisch): [doc/development.md](doc/development.md)


## Feedback

* Issues und Feedback: https://github.com/RRZE-Webteam/fau-person/issues
* Kontakt: webmaster@rrze.fau.de

## Funktionen

- Beitragstyp **Kontakte** mit Name, Titel, Funktion, Organisation, Adresse, Telefon, E-Mail, Webseite, Social-Media-Links, Sprechzeiten, Bild, Beschreibung und verknüpften Ansprechpartnern
- Kontakttypen: Person (allgemein, männlich, weiblich), Einrichtung, Pseudonym
- Kategorien für Kontakte, zum Beispiel für Kontaktlisten
- Ausgabe über die Shortcodes `[kontakt]` (auch `[person]`) und `[kontaktliste]` (auch `[persons]`) sowie über den Block „Kontakt“
- Optional: klassisches Widget „Kontakt-Visitenkarte“ für ältere Themes mit Classic Editor

Ausgegeben werden nur veröffentlichte Kontakte. Entwürfe, private und gelöschte Kontakte erscheinen nicht.


## Einstellungen

Unter **Einstellungen › FAU Person** (Reiter „Erweiterte Einstellungen“) unter anderem:

- **Keinen Cache für angemeldete Benutzer** (Standard: an): Angemeldete Benutzer bekommen die Kontaktausgaben immer neu erzeugt.
- **Widget aktivieren (Nur für alte Themes mit dem Classic Editor nutzbar)** (Standard: aus): Stellt das klassische Widget bereit.


## Datenschutz

- Kontaktdaten werden nicht über die REST-API bereitgestellt.
- Für Kontakte gibt es keine Feeds (RSS/Atom) und keine Einbettung per oEmbed.


## Umstellung beim Update

Beim ersten Aufruf nach dem Update stellt das Plugin einmalig im Hintergrund (WP-Cron) um:

- **UnivIS:** Kontakte mit UnivIS-ID werden einmalig aus UnivIS ergänzt. Übernommen wird nur in leere Felder, vorhandene Angaben werden nicht überschrieben. Danach wird die UnivIS-ID entfernt. Eine Synchronisation mit UnivIS gibt es nicht mehr.
- **Standorte:** Die Standort-Verwaltung entfällt. Adressen, die ein Kontakt bisher von einem Standort übernommen hat, werden in den Kontakt kopiert. Danach werden die Standort-Einträge gelöscht. Der Shortcode `[standort]` wird nicht mehr ausgewertet.
- **Keine Kontakte:** Gibt es auf dem Webauftritt keine veröffentlichten Kontakte, deaktiviert sich das Plugin selbst.

Ebenfalls entfallen sind die Suche nach UnivIS-IDs und die TinyMCE-Schaltflächen für den klassischen Editor.

