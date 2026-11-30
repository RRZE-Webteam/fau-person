<?php

namespace FAU_Person;

use FAU_Person\UnivIS\Import as UnivIS_Import;

defined('ABSPATH') || exit;

/**
 * Einmalige Umstellung auf rein lokal gepflegte Kontakte.
 *
 * Läuft pro Site über WP-Cron, damit kein Seitenaufruf blockiert wird:
 * 1. Geerbte Adressdaten der Standorte in die Kontakte übernehmen,
 *    danach alle Standort-Einträge löschen.
 * 2. Gibt es keine veröffentlichten Kontakte, deaktiviert sich das Plugin.
 * 3. Sonst werden Kontakte mit UnivIS-ID stapelweise einmalig aus UnivIS
 *    ergänzt. Nur leere lokale Felder werden gefüllt. Anschließend wird die
 *    UnivIS-ID entfernt – auch wenn nichts zu holen war oder die Person in
 *    UnivIS nicht mehr existiert. Nur bei Übertragungsfehlern bleibt sie für
 *    einen weiteren Versuch erhalten.
 *
 * Versionen der Umstellung:
 * 1 = Standorte, Selbstdeaktivierung, Import (ID nur bei Übernahme entfernt)
 * 2 = Import erneut für alle Kontakte mit verbliebener UnivIS-ID
 * 3 = Rewrite-Regeln neu aufbauen, weil Kontakte keine Feeds mehr haben
 */
class Upgrade {
    const VERSION_OPTION = 'fau_person_upgrade_version';
    const VERSION = 3;

    const ERROR_OPTION = 'fau_person_univis_import_errors';
    const MAX_ERRORS = 5;
    const BATCH_SIZE = 10;

    const HOOK_UPGRADE = 'fau_person_upgrade';
    const HOOK_UNIVIS_IMPORT = 'fau_person_univis_import';

    /**
     * Meta-Schlüssel, mit dem ein bereits geprüfter Kontakt markiert wird.
     */
    const IMPORT_META = 'fau_person_univis_import';

    /**
     * Post-Status, die bei der Umstellung berücksichtigt werden.
     */
    private static $allStatuses = ['publish', 'draft', 'pending', 'private', 'future', 'trash'];

    protected $pluginFile;

    public function __construct($pluginFile) {
        $this->pluginFile = $pluginFile;
    }

    public function onLoaded() {
        add_action('init', [$this, 'maybeScheduleUpgrade'], 20);
        add_action(self::HOOK_UPGRADE, [$this, 'runUpgrade']);
        add_action(self::HOOK_UNIVIS_IMPORT, [$this, 'runUnivISImport']);
    }

    /**
     * Plant die Umstellung ein, falls sie auf dieser Site noch nicht lief.
     */
    public function maybeScheduleUpgrade() {
        if ((int) get_option(self::VERSION_OPTION, 0) >= self::VERSION) {
            return;
        }
        if (!wp_next_scheduled(self::HOOK_UPGRADE)) {
            wp_schedule_single_event(time(), self::HOOK_UPGRADE);
        }
    }

    /**
     * Führt die Umstellung aus.
     */
    public function runUpgrade() {
        $installed = (int) get_option(self::VERSION_OPTION, 0);
        if ($installed >= self::VERSION) {
            return;
        }

        // Erst als erledigt markieren, dann ggf. deaktivieren: Aktiviert ein
        // Admin das Plugin später bewusst neu, läuft die Prüfung nicht erneut.
        // Autoload, da die Option bei jedem Aufruf in maybeScheduleUpgrade() gelesen wird.
        update_option(self::VERSION_OPTION, self::VERSION, true);

        // Standorte und Selbstdeaktivierung nur bei der ersten Umstellung.
        if ($installed < 1) {
            // Der frühere Hintergrund-Abruf aus UnivIS wird nicht mehr gebraucht.
            wp_clear_scheduled_hook('fau_person_data_async_task');

            $this->migrateStandorte();

            $counts = wp_count_posts('person');
            $published = isset($counts->publish) ? (int) $counts->publish : 0;
            if ($published === 0) {
                $this->deactivateSelf();
                return;
            }
        }

        // Rewrite-Regeln ohne Feed-Regeln für Kontakte neu aufbauen lassen.
        // WordPress erzeugt sie beim nächsten Aufruf neu.
        if ($installed < 3) {
            delete_option('rewrite_rules');
        }

        delete_option(self::ERROR_OPTION);
        if (!wp_next_scheduled(self::HOOK_UNIVIS_IMPORT)) {
            wp_schedule_single_event(time(), self::HOOK_UNIVIS_IMPORT);
        }
    }

    /**
     * Übernimmt geerbte Standort-Adressen in die Kontakte und löscht die Standorte.
     */
    private function migrateStandorte() {
        $addressKeys = ['streetAddress', 'postalCode', 'addressLocality', 'addressCountry'];

        $personIds = get_posts([
            'post_type' => 'person',
            'post_status' => self::$allStatuses,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_query' => [
                [
                    'key' => 'fau_person_standort_id',
                    'compare' => 'EXISTS',
                ],
            ],
        ]);

        $migrated = 0;
        foreach ($personIds as $personId) {
            $standortId = (int) get_post_meta($personId, 'fau_person_standort_id', true);
            $useStandort = (bool) get_post_meta($personId, 'fau_person_standort_sync', true);

            // Nur wenn die Standort-Adresse bisher tatsächlich angezeigt wurde.
            if ($standortId > 0 && $useStandort && get_post_type($standortId) === 'standort') {
                foreach ($addressKeys as $key) {
                    $value = get_post_meta($standortId, 'fau_person_' . $key, true);
                    if (!empty($value)) {
                        update_post_meta($personId, 'fau_person_' . $key, $value);
                    }
                }
                $migrated++;
            }

            delete_post_meta($personId, 'fau_person_standort_id');
            delete_post_meta($personId, 'fau_person_standort_sync');
        }

        $standortIds = get_posts([
            'post_type' => 'standort',
            'post_status' => self::$allStatuses,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
        ]);

        foreach ($standortIds as $standortId) {
            wp_delete_post($standortId, true);
        }

        do_action(
            'rrze.log.info',
            'Plugin: fau-person: Locations removed ({deleted}), addresses copied to contacts ({migrated}).',
            [
                'deleted' => count($standortIds),
                'migrated' => $migrated,
            ]
        );
    }

    /**
     * Ergänzt einen Stapel von Kontakten mit UnivIS-ID aus UnivIS.
     */
    public function runUnivISImport() {
        $personIds = get_posts([
            'post_type' => 'person',
            'post_status' => self::$allStatuses,
            'posts_per_page' => self::BATCH_SIZE,
            'fields' => 'ids',
            'no_found_rows' => true,
            'orderby' => 'ID',
            'order' => 'ASC',
            // Jeder verarbeitete Kontakt verliert seine UnivIS-ID und fällt
            // damit aus dieser Abfrage heraus.
            'meta_query' => [
                [
                    'key' => 'fau_person_univis_id',
                    'value' => '',
                    'compare' => '!=',
                ],
            ],
        ]);

        if (empty($personIds)) {
            delete_option(self::ERROR_OPTION);
            do_action('rrze.log.info', 'Plugin: fau-person: UnivIS import finished.');
            return;
        }

        foreach ($personIds as $personId) {
            $univisId = get_post_meta($personId, 'fau_person_univis_id', true);
            $status = UnivIS_Import::importPerson($personId, $univisId);

            if ($status === UnivIS_Import::STATUS_ERROR) {
                $this->rescheduleAfterError();
                return;
            }

            // Übernommen, nichts zu holen oder in UnivIS nicht mehr vorhanden:
            // Der Kontakt gilt ab jetzt als rein lokal.
            delete_post_meta($personId, 'fau_person_univis_id');
            delete_post_meta($personId, 'fau_person_univis_sync');

            // Ergebnis zur Nachvollziehbarkeit festhalten.
            update_post_meta($personId, self::IMPORT_META, $status);
        }

        Shortcodes\Cache::flush();
        wp_schedule_single_event(time() + 30, self::HOOK_UNIVIS_IMPORT);
    }

    /**
     * Plant nach einem Übertragungsfehler einen neuen Versuch ein.
     */
    private function rescheduleAfterError() {
        $errors = (int) get_option(self::ERROR_OPTION, 0) + 1;
        update_option(self::ERROR_OPTION, $errors, false);

        if ($errors >= self::MAX_ERRORS) {
            do_action('rrze.log.error', 'Plugin: fau-person: UnivIS import aborted after {errors} failed attempts.', ['errors' => $errors]);
            return;
        }

        wp_schedule_single_event(time() + HOUR_IN_SECONDS, self::HOOK_UNIVIS_IMPORT);
    }

    /**
     * Deaktiviert das Plugin auf dieser Site, sofern es nicht netzwerkweit aktiv ist.
     */
    private function deactivateSelf() {
        if (!function_exists('is_plugin_active_for_network')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $basename = plugin_basename($this->pluginFile);
        if (is_multisite() && is_plugin_active_for_network($basename)) {
            return;
        }

        do_action('rrze.log.info', 'Plugin: fau-person: No published contacts found, deactivating plugin.');
        deactivate_plugins($basename);
    }

    /**
     * Entfernt geplante Cron-Ereignisse, z. B. bei der Deaktivierung.
     */
    public static function clearScheduledEvents() {
        wp_clear_scheduled_hook(self::HOOK_UPGRADE);
        wp_clear_scheduled_hook(self::HOOK_UNIVIS_IMPORT);
        wp_clear_scheduled_hook('fau_person_data_async_task');
    }
}
