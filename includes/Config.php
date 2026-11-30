<?php

namespace FAU_Person;

defined('ABSPATH') || exit;

/**
 * Zentrale Konfiguration des Plugins (SPEC §8, §16).
 *
 * Enthält die fest eingebauten Vorgabewerte und die strukturierte Konfiguration
 * (Einstellungsseite, Shortcode- und Blockparameter, Capabilities, Feldlisten).
 *
 * Einzelwerte werden über get()/set() gelesen und zur Laufzeit überschrieben.
 * Reihenfolge: zur Laufzeit gesetzter Wert vor Vorgabewert. Ob ein Wert gesetzt
 * ist, wird mit array_key_exists() geprüft, damit auch 0, '', false und [] als
 * gültige Werte gelten.
 *
 * Übersetzbare Texte entstehen erst beim Aufruf der jeweiligen Methode, damit
 * die Textdomain zu diesem Zeitpunkt geladen ist.
 */
class Config {

    /**
     * Zur Laufzeit gesetzte Werte, die die Vorgaben überschreiben.
     *
     * @var array
     */
    private static $overrides = [];

    /**
     * Liefert einen Konfigurationswert.
     *
     * @param string $key     Schlüssel, z. B. 'Shortcode_Cache_TTL'.
     * @param mixed  $default Rückgabe, wenn der Schlüssel weder gesetzt noch vorgegeben ist.
     * @return mixed
     */
    public static function get(string $key, $default = null) {
        if (array_key_exists($key, self::$overrides)) {
            return self::$overrides[$key];
        }
        $defaults = self::getDefaults();
        if (array_key_exists($key, $defaults)) {
            return $defaults[$key];
        }
        return $default;
    }

    /**
     * Setzt einen Konfigurationswert für die laufende Anfrage.
     *
     * Der Wert wird nicht gespeichert und gilt nur bis zum Ende des Requests.
     *
     * @param string $key   Schlüssel.
     * @param mixed  $value Wert.
     * @return void
     */
    public static function set(string $key, $value) {
        self::$overrides[$key] = $value;
    }

    /**
     * Prüft, ob ein Schlüssel gesetzt oder vorgegeben ist.
     *
     * @param string $key Schlüssel.
     * @return bool
     */
    public static function has(string $key) {
        return array_key_exists($key, self::$overrides) || array_key_exists($key, self::getDefaults());
    }

    /**
     * Entfernt einen zur Laufzeit gesetzten Wert, danach gilt wieder die Vorgabe.
     *
     * @param string $key Schlüssel.
     * @return void
     */
    public static function reset(string $key) {
        unset(self::$overrides[$key]);
    }

    /**
     * Liefert alle Einzelwerte: Vorgaben, überlagert von zur Laufzeit gesetzten Werten.
     *
     * @return array
     */
    public static function getConstants() {
        return array_replace(self::getDefaults(), self::$overrides);
    }

    /**
     * Gibt der Name der Option zurück.
     * @return array [description]
     */
    public static function getOptionName() {
        return '_fau_person';
    }

    /**
     * Fest eingebaute Vorgabewerte. Zugriff von außen über get() bzw. getConstants().
     *
     * @return array
     */
    private static function getDefaults() {
        $options = array(
            'RRZE_PHP_VERSION' => '8.2',
            'RRZE_WP_VERSION' => '6.7',
            'Shortcode_Transient' => 'fau_person_shortcode',
            'Shortcode_Cache_TTL' => 6 * HOUR_IN_SECONDS,
            // Vorgabe für die Einstellung „Keinen Cache für angemeldete Benutzer“.
            'Shortcode_Cache_Skip_Logged_In' => true,
            // Vorgabe für die Einstellung „Widget aktivieren“. Bewusst aus, auch wenn
            // das nicht abwärtskompatibel ist: Das Widget ist nur für alte Themes.
            'Widget_Enabled' => false,
            'images' => [
                /* Thumb for person-type; small for sidebar - Name: person-thumb */
                'default_person_thumb_width' => 120,
                'default_person_thumb_height' => 160,
                'default_person_thumb_crop' => true,

                /* Thumb for person-type; small for content - Name: person-thumb-page */
                'default_person_thumb_page_width' => 240,
                'default_person_thumb_page_height' => 320,
                'default_person_thumb_page_crop' => true,
            ],
            'has_archive_page' => true,
            'fauthemes' => [
                'FAU-Einrichtungen',
                'FAU-Philfak',
                'FAU-Natfak',
                'FAU-RWFak',
                'FAU-Medfak',
                'FAU-Techfak',
                'FAU-Jobs',
            ],
            'admin_posts_per_page' => 25,

        );
        // für ergänzende Optionen aus anderen Plugins
        $options = apply_filters('fau_person_constants', $options);
        return $options; // Standard-Array für zukünftige Optionen
    }

    /**
     * Gibt die Einstellungen des Menus zurück.
     * @return array [description]
     */
    public static function getMenuSettings() {
        return [
            'page_title' => __('FAU Person', 'fau-person'),
            'menu_title' => __('FAU Person', 'fau-person'),
            'capability' => 'manage_options',
            'menu_slug' => 'fau-person',
            'title' => __('FAU Person', 'fau-person') . ' ' . __('Settings', 'fau-person'),
        ];
    }
    public static function getSocialMediaList() {
        $SocialMedia = array(
           
            "facebook" => [
                'title' => 'Facebook',
                'class' => 'facebook',
            ],
            "linkedin" => [
                'title' => 'LinkedIn',
                'class' => 'linkedin',
            ],
            "instagram" => [
                'title' => 'Instagram',
                'class' => 'instagram',
            ],
            "xing" => [
                'title' => 'Xing',
                'class' => 'xing',
            ],
            "youtube" => [
                'title' => 'YouTube',
                'class' => 'youtube',
            ],
            "github" => [
                'title' => 'GitHub',
                'class' => 'github',
            ],
            "publons" => [
                'title' => 'Publons',
                'class' => 'publons',
            ],
            "scopus" => [
                'title' => 'Scopus',
                'class' => 'scopus',
            ],
            "googlescholar" => [
                'title' => 'Google Scholar',
                'class' => 'google-scholar',
            ],
            "orcid" => [
                'title' => 'ORCID',
                'class' => 'orcid',
            ],
            "researchgate" => [
                'title' => 'Research Gate',
                'class' => 'researchgate',
            ],
            "tiktok" => [
                'title' => 'TikTok',
                'class' => 'tiktok',
            ],
        );

        // für ergänzende Optionen aus anderen Plugins
        $SocialMedia = apply_filters('fau_person_socialmedialist', $SocialMedia);
        return $SocialMedia; // Standard-Array für zukünftige Optionen
    }
    /**
     * Gibt die Einstellungen der Inhaltshilfe zurück.
     * @return array [description]
     */
    public static function getHelpTab() {
        return [
            [
                'id' => 'edit-persons_category',
                'title' => __('Overview', 'fau-person'),
                'content' => ['<p><strong>' . __('Assignment of persons and contacts to various categories', 'fau-person') . '</strong></p>'],

            ],
            [
                'id' => 'person',
                'title' => __('Add new contact', 'fau-person'),
                'content' => ['<p>' . __('Please enter all required data for a contact on this page. To embed the contact information in posts or pages, use a shortcode or a widget.', 'fau-person') . '</p>'],

            ],
            [
                'id' => 'fau-person-sidebar',
                'title' => __('Output options', 'fau-person'),
                'content' => [
                    '<p>' . __('In the display settings you can set the default view of a [kontakt] shortcode. By using attributes these settings can be overwritten.', 'fau-person') . '</p>',

                ],
            ],
        ];
    }
    public static function getHelpTabSidebar() {
        return sprintf('<p><strong>%1$s:</strong></p><ul>'
            . '<li><a href="https://www.wp.rrze.fau.de/plugins/inhaltsseiten-mit-funktionen-erweitern/fau-person/">%2$s</a></li>'
            . '<li><a href="https://blogs.fau.de/webworking">RRZE Webworking</a></li>'
            . '</ul>', __('Additional information', 'fau-person'), __('Plugin documentation', 'fau-person'));
    }
    /**
     * Gibt die Einstellungen der Optionsbereiche zurück.
     * @return array [description]
     */
    public static function getSections() {
        return [

            [
                'id' => 'sidebar',
                'title' => __('Sidebar Contacts', 'fau-person'),
            ],

            [
                'id' => 'constants',
                'title' => __('Advanced settings', 'fau-person'),
            ],

        ];
    }

    /**
     * Gibt die Einstellungen der Optionsfelder zurück.
     * @return array [description]
     */
    public static function getFields() {
        $imagesizes = array();
        $isizes = self::getImageSizes();

        foreach ($isizes as $key => $value) {
            if (($value['width'] > 0) && ($value['height'] > 0)) {
                $name = ucfirst($key);
                $imagesizes[$key] = $name . ' (' . $value['width'] . ' x ' . $value['height'] . ')';
            }
        }

    	$archive_options =	[
    		'person' => __('Generate automatically', 'fau-person') . ' ('  . site_url( '/person/') . ')',
    		'0' => __('Do not display the overview page', 'fau-person'),
    	];

    	$pages = get_pages(); 
    	foreach($pages  as $page){
    		$archive_options[$page->post_name] = ($page->post_parent != 0 ? '- ' : '') . $page->post_title;
    	}

        return [
            'sidebar' => [

                [
                    'name' => 'titel',
                    'label' => __('Academic Title', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'familyName',
                    'label' => __('Family name', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'givenName',
                    'label' => __('Given name', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'name',
                    'label' => __('Full name', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'suffix',
                    'label' => __('Suffix', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'position',
                    'label' => __('Job title', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'organisation',
                    'label' => __('Organization', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'abteilung',
                    'label' => __('Working group', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'adresse',
                    'label' => __('Address', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'workLocation',
                    'label' => __('Room', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'telefon',
                    'label' => __('Phone number', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'mobil',
                    'label' => __('Display mobile number', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'fax',
                    'label' => __('Fax number', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => false,
                    'default' => false,
                ],
                [
                    'name' => 'mail',
                    'label' => __('Email address', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'webseite',
                    'label' => __('Website', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'sprechzeiten',
                    'label' => __('Office hours', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'kurzauszug',
                    'label' => __('Short description', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'bild',
                    'label' => __('Thumbnail', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'socialmedia',
                    'label' => __('Social Media links', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'ansprechpartner',
                    'label' => __('Contact person', 'fau-person'),
                    'desc' => __('By using a sidebar display of a contact, connection contacts are only shown if this field is marked true or if the contact is only reachable by connection contacts.', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => false,
                    'default' => false,
                ],
            ],

            'constants' => [
                [
                    'name' => 'widget_enabled',
                    'label' => __('Enable widget (only usable with older themes using the Classic Editor)', 'fau-person'),
                    'desc' => __('Provides the classic widget “Contact card” and runs shortcodes in text widgets.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => self::get('Widget_Enabled', false),
                ],
                [
                    'name' => 'cache_skip_logged_in',
                    'label' => __('No cache for logged-in users', 'fau-person'),
                    'desc' => __('Logged-in users always get freshly generated contact output instead of the cached version. The cache is updated in the process.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => self::get('Shortcode_Cache_Skip_Logged_In', true),
                ],
                [
                    'name' => 'view_telefonlink',
                    'label' => __('Format phone number as link', 'fau-person'),
                    'desc' => __('Displays the phone numbers as link, so that mobile devices are able to call the number on click.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => true,
                ],
                [
                    'name' => 'view_telefon_intformat',
                    'label' => __('International number format', 'fau-person'),
                    'desc' => __('This will display the phone numbers in international format.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => true,
                ],
                [
                    'name' => 'view_some_position',
                    'label' => __('Position social media icons', 'fau-person'),
                    'default' => 'nach-kontakt',
                    'type' => 'Select',
                    'options' => [
                        'nach-kontakt' => __('After contact data', 'fau-person'),
                        'nach-name' => __('After the name', 'fau-person'),
                    ],
                ],

                [
                    'name' => 'view_raum_prefix',
                    'default' => __('Room', 'fau-person'),
                    'placeholder' => __('Room', 'fau-person'),
                    'label' => __('Suffix text prior to room number', 'fau-person'),
                    'field_type' => 'text',
                    'type' => 'text',
                ],
                [
                    'name' => 'view_kontakt_linktext',
                    'default' => __('More', 'fau-person') . ' ›',
                    'placeholder' => __('More', 'fau-person') . ' ›',
                    'label' => __('Text for the link to the contact page.', 'fau-person'),
                    'field_type' => 'text',
                    'type' => 'text',
                ],
                [
                    'name' => 'view_kontakt_linkname',
                    'label' => __('Sets link on contact name', 'fau-person'),
                    'default' => 'use-link',
                    'type' => 'Select',
                    'options' => [
                        'use-link' => __('Target URL from contact entry', 'fau-person'),
                        'permalink' => __('Contact page', 'fau-person'),
                        'url' => __('URL from profile data', 'fau-person'),
                        'force-nolink' => __('Do not link, ignore URL in contact entry', 'fau-person'),
                    ],
                ],
                [
                    'name' => 'view_kontakt_page_imagecaption',
                    'label' => __('Image description for the contact page', 'fau-person'),
                    'desc' => __('Displays an image description on contact pages and on shortcodes with the attribute <code>format="page"</code>.', 'fau-person'),
                    'type' => 'checkbox',
                    'checked' => true,
                    'default' => true,
                ],
                [
                    'name' => 'view_kontakt_page_imagesize',
                    'label' => __('Format contact image on page view', 'fau-person'),
                    'desc' => __('Sets image size format for contact pages or at shortcodes using the attribute <code>format="page"</code>.', 'fau-person'),
                    'default' => 'person-thumb-page-v3',
                    'type' => 'Selectimagesizes',
                    'options' => $imagesizes,
                ],
                [
                    'name' => 'view_thumb_size',
                    'label' => __('Size Thumbnail', 'fau-person'),
                    'desc' => __('Size of thumbnails at displaying contacts with default shortcodes. (not at format "page" or "card").', 'fau-person'),
                    'default' => 'small',
                    'type' => 'Select',
                    'options' => [
                        'small' => __('Small (80 pixel)', 'fau-person'),
                        'medium' => __('Medium (100 pixel)', 'fau-person'),
                        'large' => __('Big (120 pixel)', 'fau-person'),
                        // Notice: Take sure, that the maximum size will match to the thumbnail-size defined in the options array
                    ],
                ],
                [
                    'name' => 'view_card_size',
                    'label' => __('Size contact cards', 'fau-person'),
                    'desc' => __('Size of the contact cards by using the shortcode  <code>[kontakt id="" format="card"]</code>.', 'fau-person'),
                    'default' => 'small',
                    'type' => 'Select',
                    'options' => [
                        'xsmall' => __('X-Small (150 pixel)', 'fau-person'),
                        'small' => __('Small (200 pixel)', 'fau-person'),
                        'medium' => __('Medium (250 pixel)', 'fau-person'),
                        'large' => __('Large (300 pixel)', 'fau-person'),
                    ],
                ],
                [
                    'name' => 'view_card_linkimage',
                    'label' => __('Link contact thumbnail', 'fau-person'),
                    'desc' => __('In the Card view, set the person\'s photo as a link as well.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => false,
                ],
                [
                    'name' => 'backend_view_metabox_kontaktlist',
                    'label' => __('Metabox Contacts', 'fau-person'),
                    'desc' => __('Displays a metabox in the page and posts editor for fast search and copy of contacts.', 'fau-person'),
                    'type' => 'checkbox',
                    'default' => true,
                ],
                [
                    'name' => 'has_archive_page',
                    'label' => __('Contact overview', 'fau-person'),
                    'desc' => __('The automatically generated overview page displays all contacts and is always up to date.', 'fau-person'),
                    'default' => 'person',
                    'type' => 'Select',
                    'options' => $archive_options,
                ],
                // [
                //     'name' => 'ApiKey',
                //     'label' => __('DIP ApiKey', 'rrze-campo'),
                //     'desc' => __('If you are not using a multisite installation of Wordpress, contact rrze-integration@fau.de to receive this key.', 'rrze-settings'),
                //     'placeholder' => '',
                //     'type' => 'text',
                //     'default' => '',
                //     'sanitize_callback' => 'sanitize_text_field',
                // ],

            ],

        ];
    }

    public static function getImageSizes() {

        $image_sizes = array();

        $ownsizes = self::getConstants();
        if (isset($ownsizes['images']['default_person_thumb_width'])) {
            $image_sizes['person-thumb-v3']['width'] = $ownsizes['images']['default_person_thumb_width'];
            $image_sizes['person-thumb-v3']['height'] = $ownsizes['images']['default_person_thumb_height'];

        }
        if (isset($ownsizes['images']['default_person_thumb_page_width'])) {
            $image_sizes['person-thumb-page-v3']['width'] = $ownsizes['images']['default_person_thumb_page_width'];
            $image_sizes['person-thumb-page-v3']['height'] = $ownsizes['images']['default_person_thumb_page_height'];
        }

        return $image_sizes;
    }

    /**
     * Gibt die Default-Werte eines gegebenen Feldes aus den Shortcodesettings zurück
     * @return array [description]
     */
    public static function getShortcodeDefaults($field = '') {
        if (empty($field)) {
            return;
        }
        $settings = self::getShortcodeSettings();
        if (!isset($settings[$field])) {
            return;
        }
        $res = array();
        foreach ($settings[$field] as $fieldname => $value) {
            if (isset($value['default'])) {
                $res[$fieldname] = $value['default'];
            }
        }
        return $res;
    }

    /**
     * Gibt die Einstellungen der Parameter für Shortcode für den klassischen Editor und für Gutenberg zurück.
     * @return array [description]
     */

    public static function getShortcodeSettings() {
        return [
            'kontakt' => [
                'block' => [
                    'blocktype' => 'fau-person/kontakt',
                    'blockname' => 'kontakt',
                    'title' => __('RRZE Contact', 'fau-person'),
                    'category' => 'widgets',
                    'icon' => 'id',
                    'show_block' => 'content', // 'right' or 'content'
                ],
                'id' => [
                    'default' => 0,
                    'label' => __('ID number of contact', 'fau-person'),
                    'message' => __('Number of the contact id in the backend. Notice: This is not identical to the UnivIS-Id!', 'fau-person'),
                    'field_type' => 'text',
                    'type' => 'number',
                ],
                'slug' => [
                    'default' => '',
                    'field_type' => 'text', // Art des Feldes im Gutenberg Editor
                    'label' => __('Slug (URI) of the contact entry.', 'fau-person'),
                    'type' => 'text', // Variablentyp der Eingabe
                ],
                'category' => [
                    'default' => '',
                    'field_type' => 'text', // Art des Feldes im Gutenberg Editor
                    'label' => __('Category', 'fau-person'),
                    'type' => 'text', // Variablentyp der Eingabe
                ],

                'format' => [
                    'default' => '',
                    'field_type' => 'select',
                    'label' => __('Format', 'fau-person'),
                    'type' => 'string',
                    'values' => [
                        [
                            'id' => 'name',
                            'val' => __('Name', 'fau-person'),
                        ],
                        [
                            'id' => 'shortlist',
                            'val' => __('Short list', 'fau-person'),
                        ],
                        [
                            'id' => 'sidebar',
                            'val' => __('Sidebar', 'fau-person'),
                        ],
                        [
                            'id' => 'page',
                            'val' => __('Page', 'fau-person'),
                        ],
                        [
                            'id' => 'liste',
                            'val' => __('List', 'fau-person'),
                        ],
                        [
                            'id' => 'plain',
                            'val' => __('Unformatted', 'fau-person'),
                        ],
                        [
                            'id' => 'kompakt',
                            'val' => __('Compact', 'fau-person'),
                        ],
                        [
                            'id' => 'card',
                            'val' => __('Map', 'fau-person'),
                        ],
                        [
                            'id' => 'table',
                            'val' => __('Table', 'fau-person'),
                        ],
                    ],
                ],
                'show' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Fields to display, ignoring default settings.', 'fau-person'),
                    'type' => 'string',
                ],
                'hide' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Fields to hide, ignoring default display settings.', 'fau-person'),
                    'type' => 'string',
                ],
                'sort' => [
                    'default' => 'title',
                    'field_type' => 'select',
                    'label' => __('For displaying a contact list, this field can be used for sorting.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => 'title',
                            'val' => __('Title', 'fau-person'),
                        ],
                        [
                            'id' => 'nachname',
                            'val' => __('Family name', 'fau-person'),
                        ],
                        [
                            'id' => 'name',
                            'val' => __('First Name and Family Name', 'fau-person'),
                        ],
                    ],
                ],
                'order' => [
                    'default' => 'asc',
                    'field_type' => 'select',
                    'label' => __('For displaying a contact list, this field can be used for sorting.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => 'asc',
                            'val' => __('From A to Z', 'fau-person'),
                        ],
                        [
                            'id' => 'desc',
                            'val' => __('From Z to A', 'fau-person'),
                        ],
                    ],
                ],

                'hstart' => [
                    'default' => 3,
                    'field_type' => 'number',
                    'label' => __('Headings Level (number from 1 to 4) for the first headline.', 'fau-person'),
                    'type' => 'integer',
                ],
                'class' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('CSS Classes, displayed by the shortcode', 'fau-person'),
                    'type' => 'string',
                ],
                'background' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Color code for the background.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => '',
                            'val' => __('Small', 'fau-person'),
                        ],
                        [
                            'id' => 'med',
                            'val' => __('Med: Blue', 'fau-person'),
                        ],
                        [
                            'id' => 'phil',
                            'val' => __('Phil: Orange', 'fau-person'),
                        ],
                        [
                            'id' => 'tf',
                            'val' => __('TF: Silver', 'fau-person'),
                        ],
                        [
                            'id' => 'nat',
                            'val' => __('Nat: Green', 'fau-person'),
                        ],
                        [
                            'id' => 'rw',
                            'val' => __('RW: Dark red', 'fau-person'),
                        ],
                        [
                            'id' => 'fau',
                            'val' => __('FAU: Dark blue', 'fau-person'),
                        ],
                    ],
                ],
            ],
            'kontaktliste' => [
                'block' => [
                    'blocktype' => 'fau-person/kontaktliste',
                    'blockname' => 'kontaktliste',
                    'title' => 'RRZE Kontaktliste',
                    'category' => 'widgets',
                    'icon' => 'id-alt',
                    'show_block' => 'content', // 'right' or 'content'
                ],
                'category' => [
                    'default' => '',
                    'field_type' => 'string',
                    'label' => __('Category', 'fau-person'),
                    'type' => 'string', // Variablentyp der Eingabe
                ],

                'format' => [
                    'default' => '',
                    'field_type' => 'select',
                    'label' => __('Format', 'fau-person'),
                    'type' => 'string',
                    'values' => [
                        [
                            'id' => 'name',
                            'val' => __('Name', 'fau-person'),
                        ],
                        [
                            'id' => 'shortlist',
                            'val' => __('Short list', 'fau-person'),
                        ],
                        [
                            'id' => 'full',
                            'val' => __('Complete', 'fau-person'),
                        ],
                        [
                            'id' => 'sidebar',
                            'val' => __('Sidebar', 'fau-person'),
                        ],
                        [
                            'id' => 'liste',
                            'val' => __('List', 'fau-person'),
                        ],
                        [
                            'id' => 'listentry',
                            'val' => __('List entry', 'fau-person'),
                        ],
                        [
                            'id' => 'plain',
                            'val' => __('Unformatted', 'fau-person'),
                        ],
                        [
                            'id' => 'kompakt',
                            'val' => __('Compact', 'fau-person'),
                        ],
                    ],
                ],
                'show' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Fields to display, ignoring default settings.', 'fau-person'),
                    'type' => 'string',
                ],
                'hide' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Fields to hide, ignoring default display settings.', 'fau-person'),
                    'type' => 'string',
                ],
                'sort' => [
                    'default' => 'title',
                    'field_type' => 'select',
                    'label' => __('For displaying a contact list, this field can be used for sorting.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => 'title',
                            'val' => __('Title', 'fau-person'),
                        ],
                        [
                            'id' => 'nachname',
                            'val' => __('Family name', 'fau-person'),
                        ],
                        [
                            'id' => 'name',
                            'val' => __('First Name and Family Name', 'fau-person'),
                        ],
                    ],
                ],
                'order' => [
                    'default' => 'asc',
                    'field_type' => 'select',
                    'label' => __('For displaying a contact list, this field can be used for sorting.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => 'asc',
                            'val' => __('From A to Z', 'fau-person'),
                        ],
                        [
                            'id' => 'desc',
                            'val' => __('From Z to A', 'fau-person'),
                        ],
                    ],
                ],
                'hstart' => [
                    'default' => 3,
                    'field_type' => 'number',
                    'label' => __('Headings Level (number from 1 to 4) for the first headline.', 'fau-person'),
                    'type' => 'integer',
                ],
                'class' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('CSS Classes, displayed by the shortcode', 'fau-person'),
                    'type' => 'string',
                ],
                'background' => [
                    'default' => '',
                    'field_type' => 'text',
                    'label' => __('Color code for the background.', 'fau-person'),
                    'type' => 'array',
                    'values' => [
                        [
                            'id' => '',
                            'val' => __('Small', 'fau-person'),
                        ],
                        [
                            'id' => 'med',
                            'val' => __('Med: Blue', 'fau-person'),
                        ],
                        [
                            'id' => 'phil',
                            'val' => __('Phil: Orange', 'fau-person'),
                        ],
                        [
                            'id' => 'tf',
                            'val' => __('TF: Silver', 'fau-person'),
                        ],
                        [
                            'id' => 'nat',
                            'val' => __('Nat: Green', 'fau-person'),
                        ],
                        [
                            'id' => 'rw',
                            'val' => __('RW: Dark red', 'fau-person'),
                        ],
                        [
                            'id' => 'fau',
                            'val' => __('FAU: Dark blue', 'fau-person'),
                        ],
                    ],
                ],

            ],

        ];

    }

    public static function getCapabilities() {
        return [
            'edit_post' => 'edit_person',
            'read_post' => 'read_person',
            'delete_post' => 'delete_person',
            'edit_posts' => 'edit_persons',
            'edit_others_posts' => 'edit_others_persons',
            'publish_posts' => 'publish_persons',
            'read_private_posts' => 'read_private_persons',
            'delete_posts' => 'delete_persons',
            'delete_private_posts' => 'delete_private_persons',
            'delete_published_posts' => 'delete_published_persons',
            'delete_others_posts' => 'delete_others_persons',
            'edit_private_posts' => 'edit_private_persons',
            'edit_published_posts' => 'edit_published_persons',
        ];
    }

    public static function getUnivISFields() {
        return [
            'persons'   => [
                'department' => [
                    'keyname'   => 'orgname',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'honorificPrefix' => [
                    'keyname'   => 'title',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'honorificSuffix' => [
                    'keyname'   => 'atitle',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'givenName' => [
                    'keyname'   => 'firstname',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'familyName' => [
                    'keyname'   => 'lastname',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'jobTitle' => [
                    'keyname'   => 'lastname',
                    'default'   => '',
                    'type'        => 'work'
                ],
                'lehrbeauftragter' => [
                    'keyname'   => 'lehr',
                    'default'   => '',
                    'type'        => 'boolstring'
                ],
                'visible' => [
                    'keyname'   => 'visible',
                    'default'   => '',
                    'type'        => 'boolstring'
                ],
                'public' => [
                    'keyname'   => 'pub_visible',
                    'default'   => '',
                    'type'        => 'boolstring'
                ],
                'restrict' => [
                    'keyname'   => 'restrict',
                    'default'   => '',
                    'type'        => 'boolstring'
                ],
                'idm_id' => [
                    'keyname'   => 'idm_id',
                    'default'   => '',
                    'type'        => 'loginstring'
                ],
                'univisid' => [
                    'keyname'   => 'id',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'univiskey' => [
                    'keyname'   => 'key',
                    'default'   => '',
                    'type'        => 'string'
                ],
                'gender' => [
                    'keyname'   => 'gender',
                    'default'   => '',
                    'type'        => 'genderstring'
                ],
                'worksFor' => [
                    'keyname'   => 'orgunit',
                    'type'    => 'arraystring',
                ],
                'worksFor_en' => [
                    'keyname'   => 'orgunit_en',
                    'type'    => 'arraystring',
                ],
                'location' => [
                    'type'    => 'array',
                    'fields' => [
                        'email' => [
                            'keyname'   => 'email',
                            'default'   => '',
                            'type'        => 'email'
                        ],
                        'workLocation' => [
                            'keyname'   => 'office',
                            'default'   => '',
                            'type'        => 'string'
                        ],
                        'faxNumber' => [
                            'keyname'   => 'fax',
                            'default'   => '',
                            'type'        => 'faxnumber'
                        ],
                        'telephone' => [
                            'keyname'   => 'tel',
                            'default'   => '',
                            'type'        => 'telnumber'
                        ],
                        'mobilePhone' => [
                            'keyname'   => 'mobile',
                            'default'   => '',
                            'type'        => 'telnumber'
                        ],
                        'pgp' => [
                            'keyname'   => 'pgp',
                            'default'   => '',
                            'type'        => 'string'
                        ],
                        'streetAddress' => [
                            'keyname'   => 'street',
                            'default'   => '',
                            'type'        => 'string'
                        ],
                        'addressLocality' => [
                            'keyname'   => 'ort',
                            'default'   => '',
                            'type'        => 'string'
                        ],
                        'url' => [
                            'keyname'   => 'url',
                            'default'   => '',
                            'type'        => 'url'
                        ],

                    ]

                ],
                'hoursAvailable_group'  => [
                    'keyname'   => 'officehours',
                    'default'   => '',
                    'type'        => 'string'
                ]
            ]
        ];
    }

    public static function getUnivISKeyFields($name = 'persons') {
        $fields_univis = self::getUnivISFields();
        $res = array();

        if (isset($name)) {
            foreach ($fields_univis[$name] as $key => $value) {
                if ($value['type'] === 'array') {
                    foreach ($fields_univis[$name][$key]['fields'] as $subkey => $subvalue) {
                        if (isset($subvalue['default'])) {
                            $res[$subkey] = $subvalue['default'];
                        }
                    }
                } elseif ($value['type'] == 'arraystring') {
                    $res[$key] = '';
                } else {
                    if (isset($value['default'])) {
                        $res[$key] = $value['default'];
                    }
                }
            }
        }
        return $res;
    }
}
