<?php

namespace FAU_Person\Widgets;

defined('ABSPATH') || exit;

use FAU_Person\Main;
use FAU_Person\Config;
use FAU_Person\Widgets\KontaktWidget;

/**
 * Laden und definieren der Posttypes
 */
class Widgets extends Main {
    protected $pluginFile;
    private $settings = '';
    
    public function __construct($pluginFile, $settings) {
        $this->pluginFile = $pluginFile;
        $this->settings = $settings;
    }

    public function onLoaded() {
        // Das klassische Widget gibt es nur, wenn es in den Einstellungen aktiviert ist.
        if (!$this->isEnabled()) {
            return;
        }

        $kontaktWidget = new Kontakt($this->pluginFile, $this->settings);
        $kontaktWidget->onLoaded();
    }

    /**
     * Prüft die Einstellung „Widget aktivieren“ (Vorgabe: aus).
     *
     * @return bool
     */
    private function isEnabled() {
        $default = (bool) Config::get('Widget_Enabled', false);
        if (!is_object($this->settings) || !method_exists($this->settings, 'getOption')) {
            return $default;
        }
        return (bool) $this->settings->getOption('constants', 'widget_enabled', $default);
    }
}
