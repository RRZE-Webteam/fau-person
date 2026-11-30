<?php

namespace FAU_Person\Shortcodes;

use FAU_Person\Config;

defined('ABSPATH') || exit;

/**
 * Cache für die HTML-Ausgabe der Shortcodes [kontakt] und [kontaktliste]
 * sowie des Kontakt-Blocks.
 *
 * Jede Ausgabe liegt in einem eigenen Transient. Ein Index (Option, nicht
 * autoloaded) merkt sich je Transient, von welchen Kontakt-IDs und
 * Kategorien er abhängt. Ändert sich ein Kontakt, werden gezielt nur die
 * Transients gelöscht, die ihn enthalten.
 */
class Cache {
    const TAXONOMY = 'persons_category';

    /**
     * Name der früheren Option mit einer reinen Liste aller Transient-Namen.
     */
    const LEGACY_INDEX_SUFFIX = '_transients';

    /**
     * Name der Index-Option (Präfix + Suffix).
     */
    const INDEX_SUFFIX = '_index';

    /**
     * Schlüssel der Einstellung „Keinen Cache für angemeldete Benutzer“
     * in der Plugin-Option (Bereich „constants“).
     */
    const OPTION_SKIP_LOGGED_IN = 'constants_cache_skip_logged_in';

    /**
     * Registriert die Hooks, die den Cache gezielt zurücksetzen.
     */
    public static function registerHooks() {
        add_action('save_post_person', [__CLASS__, 'onSavePerson'], 10, 1);
        add_action('trashed_post', [__CLASS__, 'onChangePost'], 10, 1);
        add_action('untrashed_post', [__CLASS__, 'onChangePost'], 10, 1);
        add_action('before_delete_post', [__CLASS__, 'onChangePost'], 10, 1);
        add_action('set_object_terms', [__CLASS__, 'onSetObjectTerms'], 10, 6);

        // Plugin-Einstellungen (Anzeigeoptionen) wirken auf alle Ausgaben.
        $optionName = Config::getOptionName();
        add_action('add_option_' . $optionName, [__CLASS__, 'flush'], 10, 0);
        add_action('update_option_' . $optionName, [__CLASS__, 'flush'], 10, 0);
        add_action('delete_option_' . $optionName, [__CLASS__, 'flush'], 10, 0);

        // Beitragsbild eines Kontakts gesetzt, geändert oder entfernt.
        add_action('added_post_meta', [__CLASS__, 'onThumbnailMeta'], 10, 3);
        add_action('updated_post_meta', [__CLASS__, 'onThumbnailMeta'], 10, 3);
        add_action('deleted_post_meta', [__CLASS__, 'onThumbnailMeta'], 10, 3);

        // Bild in der Mediathek bearbeitet (Alternativtext, Beschriftung) oder gelöscht.
        add_action('edit_attachment', [__CLASS__, 'onAttachmentChange'], 10, 1);
        add_action('delete_attachment', [__CLASS__, 'onAttachmentChange'], 10, 1);

        // Früher eingeplante Cron-Ereignisse zum vollständigen Leeren noch abarbeiten.
        add_action('fau_person_shortcodes_flush_cache', [__CLASS__, 'flush']);
    }

    /**
     * Liefert eine gecachte Ausgabe oder false.
     *
     * @return string|false
     */
    public static function get($value1, $value2, $value3 = '') {
        $transient = self::getTransientName($value1, $value2, $value3);
        return $transient ? get_transient($transient) : false;
    }

    /**
     * Speichert eine Ausgabe und vermerkt ihre Abhängigkeiten im Index.
     *
     * @param string $content      HTML-Ausgabe.
     * @param mixed  $value1       Teil des Cache-Schlüssels (Shortcode-Argumente).
     * @param mixed  $value2       Teil des Cache-Schlüssels (Anzeigefelder).
     * @param mixed  $value3       Teil des Cache-Schlüssels (z. B. Limit).
     * @param array  $dependencies ['ids' => int[], 'cats' => string[]].
     * @return void
     */
    public static function update(string $content, $value1, $value2, $value3 = '', array $dependencies = []) {
        $transient = self::getTransientName($value1, $value2, $value3);
        if (!$transient) {
            return;
        }

        $ttl = self::get_ttl();
        if (!set_transient($transient, $content, $ttl)) {
            return;
        }

        $ids = [];
        foreach ($dependencies['ids'] ?? [] as $id) {
            $id = absint($id);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $cats = [];
        foreach ($dependencies['cats'] ?? [] as $slug) {
            $slug = sanitize_title((string) $slug);
            if ($slug !== '') {
                $cats[$slug] = $slug;
            }
        }

        $index = self::getIndex();
        $index[$transient] = [
            'ids' => array_values($ids),
            'cats' => array_values($cats),
            'expires' => time() + $ttl,
        ];
        self::saveIndex($index);
    }

    /**
     * Löscht alle Transients, die den angegebenen Kontakt enthalten.
     *
     * @param int $postId ID des Kontakts.
     * @return void
     */
    public static function flushContact($postId) {
        $postId = absint($postId);
        if ($postId === 0) {
            return;
        }
        self::flushWhere('ids', [$postId]);
    }

    /**
     * Löscht alle Transients von Kontaktlisten der angegebenen Kategorien.
     *
     * @param string[] $slugs Kategorie-Slugs.
     * @return void
     */
    public static function flushCategories(array $slugs) {
        $slugs = array_filter(array_map('strval', $slugs));
        if (empty($slugs)) {
            return;
        }
        self::flushWhere('cats', $slugs);
    }

    /**
     * Löscht alle Transients der Kontaktausgaben.
     *
     * @return void
     */
    public static function flush() {
        self::flushLegacyIndex();
        foreach (array_keys(self::getIndex()) as $transient) {
            delete_transient($transient);
        }
        delete_option(self::get_index_option_name());
    }

    /**
     * Prüft, ob der Cache für den aktuellen Aufruf beim Lesen übersprungen wird.
     *
     * Das ist der Fall, wenn ein Benutzer angemeldet ist und die Einstellung
     * „Keinen Cache für angemeldete Benutzer“ aktiv ist.
     *
     * @return bool
     */
    public static function skipForCurrentUser() {
        if (!is_user_logged_in()) {
            return false;
        }
        $options = get_option(Config::getOptionName());
        if (is_array($options) && array_key_exists(self::OPTION_SKIP_LOGGED_IN, $options)) {
            return (bool) $options[self::OPTION_SKIP_LOGGED_IN];
        }
        return (bool) Config::get('Shortcode_Cache_Skip_Logged_In', true);
    }

    /**
     * Hook: Kontakt gespeichert.
     *
     * @param int $postId ID des Kontakts.
     * @return void
     */
    public static function onSavePerson($postId) {
        if (wp_is_post_revision($postId) || wp_is_post_autosave($postId)) {
            return;
        }
        self::flushContact($postId);
        self::flushCategories(self::getCategorySlugs($postId));
    }

    /**
     * Hook: Kontakt in den Papierkorb verschoben, wiederhergestellt oder gelöscht.
     *
     * @param int $postId ID des Beitrags.
     * @return void
     */
    public static function onChangePost($postId) {
        if (get_post_type($postId) !== 'person') {
            return;
        }
        self::flushContact($postId);
        self::flushCategories(self::getCategorySlugs($postId));
    }

    /**
     * Hook: Kategorien eines Kontakts geändert. Setzt die Listen der alten und
     * der neuen Kategorien zurück.
     *
     * @param int    $objectId  ID des Beitrags.
     * @param array  $terms     Neue Terme (nicht ausgewertet).
     * @param array  $ttIds     Neue Term-Taxonomie-IDs.
     * @param string $taxonomy  Taxonomie.
     * @param bool   $append    Ob angehängt wurde (nicht ausgewertet).
     * @param array  $oldTtIds  Bisherige Term-Taxonomie-IDs.
     * @return void
     */
    public static function onSetObjectTerms($objectId, $terms, $ttIds, $taxonomy, $append, $oldTtIds) {
        if ($taxonomy !== self::TAXONOMY || get_post_type($objectId) !== 'person') {
            return;
        }
        $slugs = [];
        foreach (array_merge((array) $ttIds, (array) $oldTtIds) as $ttId) {
            $term = get_term_by('term_taxonomy_id', (int) $ttId, self::TAXONOMY);
            if ($term && !is_wp_error($term)) {
                $slugs[] = $term->slug;
            }
        }
        self::flushContact($objectId);
        self::flushCategories($slugs);
    }

    /**
     * Hook: Beitragsbild (Meta _thumbnail_id) eines Kontakts geändert.
     *
     * @param int|array $metaIds  ID(s) der Meta-Einträge (nicht ausgewertet).
     * @param int       $objectId ID des Beitrags.
     * @param string    $metaKey  Meta-Schlüssel.
     * @return void
     */
    public static function onThumbnailMeta($metaIds, $objectId, $metaKey) {
        if ($metaKey !== '_thumbnail_id' || get_post_type($objectId) !== 'person') {
            return;
        }
        self::flushContact($objectId);
    }

    /**
     * Hook: Bild in der Mediathek geändert oder gelöscht. Setzt die Ausgaben
     * aller Kontakte zurück, die dieses Bild als Beitragsbild nutzen.
     *
     * @param int $attachmentId ID des Anhangs.
     * @return void
     */
    public static function onAttachmentChange($attachmentId) {
        $personIds = get_posts([
            'post_type' => 'person',
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_key' => '_thumbnail_id',
            'meta_value' => (int) $attachmentId,
        ]);
        foreach ($personIds as $personId) {
            self::flushContact($personId);
        }
    }

    /**
     * Löscht alle Transients, deren Abhängigkeit $field einen der Werte enthält.
     *
     * @param string $field  'ids' oder 'cats'.
     * @param array  $values Gesuchte Werte.
     * @return void
     */
    private static function flushWhere($field, array $values) {
        self::flushLegacyIndex();
        $index = self::getIndex();
        if (empty($index)) {
            return;
        }
        $changed = false;
        foreach ($index as $transient => $entry) {
            $deps = isset($entry[$field]) && is_array($entry[$field]) ? $entry[$field] : [];
            if (array_intersect($values, $deps)) {
                delete_transient($transient);
                unset($index[$transient]);
                $changed = true;
            }
        }
        if ($changed) {
            self::saveIndex($index);
        }
    }

    /**
     * Liefert die Slugs der Kategorien eines Kontakts.
     *
     * @param int $postId ID des Kontakts.
     * @return string[]
     */
    private static function getCategorySlugs($postId) {
        $terms = get_the_terms($postId, self::TAXONOMY);
        if (empty($terms) || is_wp_error($terms)) {
            return [];
        }
        return wp_list_pluck($terms, 'slug');
    }

    /**
     * Liest den Index.
     *
     * @return array
     */
    private static function getIndex() {
        $index = get_option(self::get_index_option_name(), []);
        return is_array($index) ? $index : [];
    }

    /**
     * Speichert den Index ohne Autoload und entfernt abgelaufene Einträge.
     *
     * @param array $index
     * @return void
     */
    private static function saveIndex(array $index) {
        $now = time();
        foreach ($index as $transient => $entry) {
            if (!is_array($entry) || (isset($entry['expires']) && (int) $entry['expires'] < $now)) {
                unset($index[$transient]);
            }
        }
        if (empty($index)) {
            delete_option(self::get_index_option_name());
            return;
        }
        update_option(self::get_index_option_name(), $index, false);
    }

    /**
     * Räumt die frühere Liste aller Transient-Namen einmalig ab.
     *
     * @return void
     */
    private static function flushLegacyIndex() {
        $legacyName = self::get_prefix_base() . self::LEGACY_INDEX_SUFFIX;
        $legacy = get_option($legacyName, null);
        if ($legacy === null) {
            return;
        }
        if (is_array($legacy)) {
            foreach (array_unique($legacy) as $transient) {
                if (is_string($transient)) {
                    delete_transient($transient);
                }
            }
        }
        delete_option($legacyName);
    }

    /**
     * Liefert die Sprache der aktuellen Ausgabe.
     *
     * @return string
     */
    private static function getLocale() {
        return function_exists('determine_locale') ? (string) determine_locale() : (string) get_locale();
    }

    private static function get_prefix_base(): string {
        $prefix = Config::get('Shortcode_Transient', 'fau_person_shortcode');
        return is_string($prefix) && $prefix !== '' ? $prefix : 'fau_person_shortcode';
    }

    private static function get_prefix(): string {
        return self::get_prefix_base() . '_';
    }

    private static function get_index_option_name(): string {
        return self::get_prefix_base() . self::INDEX_SUFFIX;
    }

    private static function get_ttl(): int {
        $ttl = Config::get('Shortcode_Cache_TTL', 24 * HOUR_IN_SECONDS);

        return is_int($ttl) && $ttl > 0 ? $ttl : 24 * HOUR_IN_SECONDS;
    }

    private static function getTransientName($value1, $value2, $value3) {
        $value1 = json_encode($value1);
        $value2 = json_encode($value2);
        $value3 = json_encode($value3);
        if ($value1 && $value2 && $value3) {
            // Die Sprache gehört zum Schlüssel: Beschriftungen in der Ausgabe sind
            // übersetzt, auf mehrsprachigen Sites gibt es je Sprache eine Fassung.
            return self::get_prefix() . md5($value1 . $value2 . $value3 . '|' . self::getLocale());
        } else {
            return false;
        }
    }
}
