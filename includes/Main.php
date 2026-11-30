<?php

namespace FAU_Person;

defined('ABSPATH') || exit;

use FAU_Person\Settings;
use FAU_Person\Taxonomy\Taxonomy;
use FAU_Person\Templates\Templates;
use FAU_Person\Shortcodes\Shortcodes;
use FAU_Person\Shortcodes\Cache;
use FAU_Person\Widgets\Widgets;
use FAU_Person\Metaboxes\Metaboxes;

/**
 * Hauptklasse (Main)
 */

class Main {
    protected $pluginFile;
    private $settings = '';
    private static $enqueuePluginStyles = false;

    public function __construct($pluginFile) {
        $this->pluginFile = $pluginFile;
    }

    /**
     * Es wird ausgeführt, sobald die Klasse instanziiert wird.
     */
    public function onLoaded()  {
        add_action('wp', [$this, 'detectFrontendShortcodes']);
        add_action('wp_enqueue_scripts', [$this, 'registerPluginStyles']);
        add_action('wp_footer', [$this, 'printLatePluginStyles'], 1);
        // Settings-Klasse wird instanziiert.
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminScripts']);

        // Einmalige Umstellung: Standorte entfernen, Personen ohne Einträge prüfen,
        // UnivIS-Daten lokal übernehmen.
        $upgrade = new Upgrade($this->pluginFile);
        $upgrade->onLoaded();

        // Cache der Kontaktausgaben gezielt zurücksetzen, wenn sich Kontakte ändern.
        Cache::registerHooks();

        // Keine Feeds und kein oEmbed für Kontakte
        $publicAccess = new PublicAccess();
        $publicAccess->onLoaded();

        $settings = new Settings($this->pluginFile);
        $settings->onLoaded();
        $this->settings = $settings;

        // $this->options = $settings->options;

        $this->define_image_sizes();

        // Posttypes 
        $taxonomies = new Taxonomy($this->pluginFile, $settings);
        $taxonomies->onLoaded();


        // Templates 
        $templates = new Templates($this->pluginFile, $settings);
        $templates->onLoaded();



        // Add Metaboxes
        $metaboxes = new Metaboxes($this->pluginFile, $settings);
        $metaboxes->onLoaded();


        // Add Shortcodes
        $shortcodes = new Shortcodes($this->pluginFile, $settings);
        $shortcodes->onLoaded();


        // Add Widget
        $widget = new Widgets($this->pluginFile, $settings);
        $widget->onLoaded();
    }




    public function registerPluginStyles() {
        wp_register_style('fau-person', plugins_url('css/fau-person.css', $this->pluginFile));
        if (self::$enqueuePluginStyles) {
            wp_enqueue_style('fau-person');
        }
    }

    public function enqueueAdminScripts() {
        wp_register_style('fau-person-adminstyle', plugins_url('css/fau-person-admin.css', $this->pluginFile));
        wp_enqueue_style('fau-person-adminstyle');
        wp_register_script('fau-person-adminscripts', plugins_url('js/fau-person-admin.js', $this->pluginFile));
        wp_enqueue_script('fau-person-adminscripts');
        wp_enqueue_script('jquery');
    }



    public static function enqueueForeignThemes() {
        self::$enqueuePluginStyles = true;
        wp_enqueue_style('fau-person');
    }

    public function detectFrontendShortcodes() {
        if (is_admin()) {
            return;
        }

        global $wp_query;

        if (empty($wp_query) || empty($wp_query->posts) || !is_array($wp_query->posts)) {
            return;
        }

        foreach ($wp_query->posts as $post) {
            if (!isset($post->post_content) || !is_string($post->post_content)) {
                continue;
            }

            if (
                has_shortcode($post->post_content, 'kontakt') ||
                has_shortcode($post->post_content, 'person') ||
                has_shortcode($post->post_content, 'kontaktliste') ||
                has_shortcode($post->post_content, 'persons')
            ) {
                self::$enqueuePluginStyles = true;
                return;
            }
        }
    }

    public function printLatePluginStyles() {
        if (!self::$enqueuePluginStyles) {
            return;
        }

        if (!wp_style_is('fau-person', 'registered')) {
            wp_register_style('fau-person', plugins_url('css/fau-person.css', $this->pluginFile));
        }

        if (!wp_style_is('fau-person', 'done')) {
            wp_enqueue_style('fau-person');
            wp_print_styles(['fau-person']);
        }
    }

    public function define_image_sizes() {

        /* Thumb for person-type; small for sidebar - Name: person-thumb */
        add_image_size('person-thumb-v3', $this->settings->constants['images']['default_person_thumb_width'], $this->settings->constants['images']['default_person_thumb_height'], $this->settings->constants['images']['default_person_thumb_crop']); // 60, 80, true


        /* Thumb for person-type; big for content - Name: person-thumb-page */
        add_image_size('person-thumb-page-v3', $this->settings->constants['images']['default_person_thumb_page_width'], $this->settings->constants['images']['default_person_thumb_page_height'], $this->settings->constants['images']['default_person_thumb_page_crop']); // 200,300,true

    }
}
