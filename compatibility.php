<?php

/**
 * Abwärtskompatibilität für ältere Themes.
 *
 * Die Klassen liegen bewusst im globalen Namensraum, weil Themes sie unter
 * diesen Namen aufrufen. Deshalb wird die Datei per require_once aus
 * fau-person.php geladen und nicht über den PSR-4-Autoloader.
 *
 * Stand 27.11.2026 noch genutzt von:
 * - FAU-Einrichtungen sowie FAU-Philfak, FAU-Natfak, FAU-Medfak, FAU-RWFak,
 *   FAU-Techfak: FAU_Person_Shortcodes::fau_person() in index.php und
 *   functions/template-functions.php; class_exists('FAU_Person') in
 *   functions/constants.php (Suchfilter „Kontakte“).
 * - rrze-2019: FAU_Person_Shortcodes::fau_person_page() in single-person.php.
 * - RRZE-2017, FAU-Blog: beide Klassen (Themes seit Jahren unverändert).
 *
 * Die Aufrufe in index.php, single-person.php und archive-person.php dieser
 * Themes prüfen nicht mit class_exists(). Ohne diese Klassen brechen die
 * Seiten mit einem PHP-Fehler ab. Erst entfernen, wenn diese Themes nicht
 * mehr im Einsatz sind.
 */

defined('ABSPATH') || exit;

/**
 * Frühere Shortcode-Klasse des Plugins.
 *
 * @deprecated Nur für ältere Themes. Neuer Code nutzt die Shortcodes [kontakt]
 *             und [kontaktliste] bzw. den Block.
 */
class FAU_Person_Shortcodes {

    /**
     * Liefert die vollständige Ausgabe eines Kontakts (Einzelseite).
     *
     * @deprecated Weiterleitung an FAU_Person\Data::fau_person_page().
     *
     * @param int $id ID des Kontakts.
     * @return string
     */
    public static function fau_person_page($id) {
        return \FAU_Person\Data::fau_person_page($id);
    }

    /**
     * Liefert die Ausgabe des Shortcodes [kontakt] mit den übergebenen Attributen.
     *
     * @deprecated Weiterleitung an FAU_Person\Shortcodes\Kontakt::shortcode_kontakt().
     *
     * @param array $args Shortcode-Attribute.
     * @return string
     */
    public static function fau_person($args) {
        return \FAU_Person\Shortcodes\Kontakt::shortcode_kontakt($args);
    }
}

/**
 * Leere Markerklasse. Themes prüfen mit class_exists('FAU_Person'), ob das
 * Plugin aktiv ist.
 *
 * @deprecated Nur für ältere Themes.
 */
class FAU_Person {
    // Absichtlich leer.
}
