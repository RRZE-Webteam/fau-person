<?php

namespace FAU_Person\Shortcodes;

use FAU_Person\Data;
use FAU_Person\Main;
use FAU_Person\Config;

defined('ABSPATH') || exit;

/**
 * Define Shortcodes
 */
class Kontakt extends Shortcodes
{
    public $pluginFile = '';
    private $settings = '';

    public function __construct($pluginFile, $settings)
    {
        $this->pluginFile = $pluginFile;
        $this->settings = Config::getShortcodeSettings();
        $this->settings = $this->settings['kontakt'];
        add_action('init', [$this, 'initGutenberg']);
    }

    public function onLoaded()
    {
        add_shortcode('kontakt', [$this, 'shortcode_kontakt']);
        add_shortcode('person', [$this, 'shortcode_kontakt']);
        add_shortcode('kontaktliste', [$this, 'shortcode_kontaktListe']);
        add_shortcode('persons', [$this, 'shortcode_kontaktListe']);
    }

    public static function shortcode_kontakt($atts, $content = null)
    {

        $defaults = Config::getShortcodeDefaults('kontakt');
        $arguments = shortcode_atts($defaults, $atts);
        $arguments = self::translate_parameters($arguments);
        $displayfield = Data::get_display_field($arguments['format'], $arguments['show'], $arguments['hide']);

        if ((isset($arguments['category'])) && (!empty($arguments['category']))) {
            return self::shortcode_kontaktListe($atts, $content);
        }

        // Cache: nicht lesen bei nocache oder, je nach Einstellung, für angemeldete Benutzer.
        // Gespeichert wird die neu erzeugte Ausgabe trotzdem.
        if (empty($atts['nocache']) && !Cache::skipForCurrentUser()) {
            $content = Cache::get($arguments, $displayfield);
            if (!empty($content)) {
                Main::enqueueForeignThemes();
                if (strpos($content, 'rrze-elements')) {
                    wp_enqueue_style('rrze-elements');
                    if (strpos($content, 'rrze-elements accordion', )) {
                        wp_enqueue_script('rrze-accordions');
                    }
                    if (strpos($content, 'rrze-elements content-slider', )) {
                        wp_enqueue_script('jquery-flexslider');
                        wp_enqueue_script('rrze-flexslider');
                    }
                    if (strpos($content, 'rrze-elements-tabs', )) {
                        wp_enqueue_script('rrze-tabs');
                    }
                }
                return $content;
            } else {
                $content = '';
            }
        }

        $id = 0;
        if (isset($arguments['id'])) {
            $id = $arguments['id'];
        }
        $slug = '';
        if (isset($arguments['slug'])) {
            $slug = $arguments['slug'];
        }

        if (empty($id)) {
            if (empty($slug)) {
                return '<div class="alert alert-danger">' . esc_html__('Please enter the title or ID of the contact entry.', 'fau-person') . '</div>';
            } else {
                $posts = get_posts(array('name' => $slug, 'post_type' => 'person', 'post_status' => 'publish'));
                if ($posts) {
                    $post = $posts[0];
                    $id = $post->ID;
                } else {
                    return '<div class="alert alert-danger">' . sprintf(__('We could not find any entry with the given search term %s. Try to use the ID of the contact information instead.', 'fau-person'), esc_html($slug)) . '</div>';
                }
            }
        }

        if (!empty($id)) {

            Main::enqueueForeignThemes();

            $class = 'fau-person';
            if ($arguments['class']) {
                $class .= ' ' . esc_attr($arguments['class']);
            }
            if (isset($displayfield['border'])) {
                if ($displayfield['border']) {
                    $class .= ' border';
                } else {
                    $class .= ' noborder';
                }
            }
            if (isset($arguments['background']) && (!empty($arguments['background']))) {
                $bg_array = array('grau', 'fau', 'phil', 'med', 'nat', 'tf', 'rw');
                if (in_array($arguments['background'], $bg_array)) {
                    $class .= ' background-' . esc_attr($arguments['background']);
                }
            }
            $format = '';
            if (isset($arguments['format'])) {
                $format = $arguments['format'];
            }

            switch ($format) {
                case 'table':
                    $content = '<table class="' . $class . '">';
                    break;
                case 'name':
                case 'shortlist':
                    $class .= ' person liste-person';
                    $content = '<span class="' . $class . '">';
                    break;
                case 'liste':
                    $class .= ' person liste-person';
                    $content = '<ul class="' . $class . '">';
                    break;
                case 'card':
                    $class .= ' person-card';
                    $content = '<div class="' . $class . '">';
                    break;
                default:
                    $content = '';
            }

            $list_ids = array_map('trim', explode(',', $id));
            $number = count($list_ids);
            $i = 1;
            foreach ($list_ids as $value) {
                // Nur veröffentlichte Kontakte ausgeben (C6). Nicht öffentliche
                // Kontakte erhalten dieselbe Meldung wie nicht vorhandene.
                if (Data::is_published_contact($value)) {

                    switch ($format) {
                        case 'liste':
                            $thisentry = Data::fau_person_shortlist($value, $displayfield, $arguments);
                            if (!empty($thisentry)) {
                                $content .= $thisentry;
                            }
                            break;
                        case 'name':
                        case 'shortlist':
                            $thisentry = Data::fau_person_shortlist($value, $displayfield, $arguments);
                            if (!empty($thisentry)) {
                                $content .= $thisentry;
                                if ($i < $number) {
                                    $content .= ", ";
                                }
                            }
                            break;

                        case 'table':
                            $content .= Data::fau_person_tablerow($value, $displayfield, $arguments);
                            break;
                        case 'page':
                            $content .= Data::fau_person_page($value, $displayfield, $arguments, true);
                            break;
                        case 'sidebar':
                            $content .= Data::fau_person_sidebar($value, $displayfield, $arguments);
                            break;
                        case 'card':
                            $content .= Data::fau_person_card($value, $displayfield, $arguments);
                            break;

                        default:
                            $content .= Data::fau_person_markup($value, $displayfield, $arguments);
                    }
                    $i++;
                } else {
                    $content .= sprintf(__('We could not find any entry with the given search term %s.', 'fau-person'), esc_html($value));
                }
            }

            switch ($format) {
                case 'table':
                    $content .= '</table>';
                    break;
                case 'name':
                case 'shortlist':
                    $content .= '</span>';
                    break;
                case 'liste':
                    $content .= '</ul>';
                    break;
                case 'card':
                    $content .= '</div>';
                    break;
                default:
            }

            // Cache mit den enthaltenen Kontakten als Abhängigkeit speichern
            Cache::update($content, $arguments, $displayfield, '', [
                'ids' => self::collectContactIds($list_ids),
            ]);

            return $content;
        }
    }

    public static function shortcode_kontaktListe($atts, $content = null)
    {

        $defaults = Config::getShortcodeDefaults('kontaktliste');
        $arguments = shortcode_atts($defaults, $atts);
        $arguments = self::translate_parameters($arguments);
        $displayfield = Data::get_display_field($arguments['format'], $arguments['show'], $arguments['hide']);
        $limit = (!empty($atts['unlimited']) ? -1 : 100);

        // Cache: nicht lesen bei nocache oder, je nach Einstellung, für angemeldete Benutzer.
        // Gespeichert wird die neu erzeugte Ausgabe trotzdem.
        if (empty($atts['nocache']) && !Cache::skipForCurrentUser()) {
            $content = Cache::get($arguments, $displayfield, $limit);
            if (!empty($content)) {
                Main::enqueueForeignThemes();
                return $content;
            } else {
                $content = '';
            }
        }

        if (isset($arguments['category'])) {
            $category = get_term_by('slug', $arguments['category'], 'persons_category');
            if (is_object($category)) {
                $posts = get_posts(array('post_type' => 'person', 'fields' => 'ids', 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => array(
                    array(
                        'taxonomy' => 'persons_category',
                        'field' => 'id', // can be slug or id - a CPT-onomy term's ID is the same as its post ID
                        'terms' => $category->term_id, // Notice: Trying to get property of non-object bei unbekannter Kategorie
                    ),
                ), 'suppress_filters' => false));
            }
        }

        if (isset($posts)) {
            $class = 'fau-person';
            if ($arguments['class']) {
                $class .= ' ' . esc_attr($arguments['class']);
            }

            if (isset($displayfield['border'])) {
                if ($displayfield['border']) {
                    $class .= ' border';
                } else {
                    $class .= ' noborder';
                }
            }

            if (isset($arguments['background']) && (!empty($arguments['background']))) {
                $bg_array = array('grau', 'fau', 'phil', 'med', 'nat', 'tf', 'rw');
                if (in_array($arguments['background'], $bg_array)) {
                    $class .= ' background-' . esc_attr($arguments['background']);
                }
            }
            $format = '';

            if (isset($arguments['format'])) {
                $format = $arguments['format'];
            }

            switch ($format) {
                case 'table':
                    $content = '<table class="' . $class . '">';
                    break;
                case 'name':
                case 'shortlist':
                    $class .= ' person liste-person';
                    $content = '<span class="' . $class . '">';
                    break;
                case 'liste':
                    $class .= ' person liste-person';
                    $content = '<ul class="' . $class . '">';
                    break;
                case 'card':
                    $class .= ' person-card';
                    $content = '<div class="' . $class . '">';
                    break;
                default:
                    $content = '';
            }

            $number = count($posts);
            $i = 1;

            $posts = Data::sort_person_posts($posts, $arguments['sort'], $arguments['order']);

            foreach ($posts as $value) {
                switch ($format) {
                    case 'liste':
                        $thisentry = Data::fau_person_shortlist($value, $displayfield, $arguments);
                        if (!empty($thisentry)) {
                            $content .= $thisentry;
                        }
                        break;
                    case 'name':
                    case 'shortlist':
                        $thisentry = Data::fau_person_shortlist($value, $displayfield, $arguments);
                        if (!empty($thisentry)) {
                            $content .= $thisentry;
                            if ($i < $number) {
                                $content .= ", ";
                            }
                        }
                        break;

                    case 'table':
                        $content .= Data::fau_person_tablerow($value, $displayfield, $arguments);
                        break;
                    case 'page':
                        $content .= Data::fau_person_page($value, $displayfield, $arguments, true);
                        break;
                    case 'sidebar':
                        $content .= Data::fau_person_sidebar($value, $displayfield, $arguments);
                        break;
                    case 'card':
                        $content .= Data::fau_person_card($value, $displayfield, $arguments);
                        break;
                    default:
                        $content .= Data::fau_person_markup($value, $displayfield, $arguments);
                }
                $i++;
            }

            switch ($format) {
                case 'table':
                    $content .= '</table>';
                    break;
                case 'name':
                case 'shortlist':
                    $content .= '</span>';
                    break;
                case 'liste':
                    $content .= '</ul>';
                    break;
                case 'card':
                    $content .= '</div>';
                    break;
                default:
            }

            // Cache mit Kategorie und enthaltenen Kontakten als Abhängigkeit speichern
            Cache::update($content, $arguments, $displayfield, $limit, [
                'ids' => self::collectContactIds($posts),
                'cats' => [$arguments['category']],
            ]);
        } else {
            if (is_object($category)) {
                $content = '<p>' . sprintf(__('We could not find any entry in the category %s.', 'fau-person'), esc_html($category->slug)) . '</p>';
            } else {
                $content = '<p>' . sprintf(__('Category %s could not be found.', 'fau-person'), esc_html($atts['category'])) . '</p>';
            }
        }

        return $content;
    }

    // Copies old direkt paraneters of the shortcode into show/hide-Parameter
    /**
     * Liefert die IDs der ausgegebenen Kontakte samt ihrer verknüpften Kontakte.
     *
     * Die verknüpften Kontakte werden in der Ausgabe mit angezeigt, daher hängt
     * der Cache-Eintrag auch von ihnen ab.
     *
     * @param array $ids Kontakt-IDs.
     * @return int[]
     */
    private static function collectContactIds($ids) {
        $result = [];
        foreach ((array) $ids as $id) {
            $id = absint($id);
            if ($id === 0) {
                continue;
            }
            $result[$id] = $id;
            $connections = get_post_meta($id, 'fau_person_connection_id', true);
            if (is_array($connections)) {
                foreach ($connections as $connectionId) {
                    $connectionId = absint($connectionId);
                    if ($connectionId > 0) {
                        $result[$connectionId] = $connectionId;
                    }
                }
            }
        }
        return array_values($result);
    }

    private static function translate_parameters($arguments)
    {
        if (!isset($arguments)) {
            return;
        }
        $show = '';
        if (isset($arguments['show'])) {
            $show = $arguments['show'];
        }
        $hide = '';
        if (isset($arguments['hide'])) {
            $hide = $arguments['hide'];
        }

        // First we copy arguments, that stay as they was
        $validpars = 'id, slug, category, hstart, class, sort, format, order, background';

        $oldargs = explode(',', $validpars);
        foreach ($oldargs as $value) {
            $key = esc_attr(trim($value));
            if ((!empty($key)) && (isset($arguments[$key]))) {
                $res[$key] = $arguments[$key];
            }
        }

        $oldparams = 'showlink, showfax, showwebsite, showaddress, showroom, showdescription, showthumb, showoffice, showtitle, showsuffix, showposition,showinstitution,showabteilung,showmail,showtelefon,showmobile,showborder';
        $oldargs = explode(',', $oldparams);
        foreach ($oldargs as $value) {
            $key = esc_attr(strtolower(trim($value)));
            $key = preg_replace('/^show/', '', $key);
            if ((!empty($key)) && (isset($arguments[$key]))) {
                if (($arguments[$key] == 1)
                    || ($arguments[$key] == "ja")
                    || ($arguments[$key] == "true")
                    || ($arguments[$key] == "+")
                    || ($arguments[$key] == "x")
                ) {

                    if (!empty($show)) {
                        $show .= ', ' . $key;
                    } else {
                        $show = $key;
                    }
                } elseif (($arguments[$key] == 0)
                    || empty($arguments[$key])
                    || ($arguments[$key] == "-")
                    || ($arguments[$key] == "nein")
                    || ($arguments[$key] == "false")
                    || ($arguments[$key] == "no")
                ) {

                    if (!empty($hide)) {
                        $hide .= ', ' . $key;
                    } else {
                        $hide = $key;
                    }
                }
            }
        }
        if (!empty($show)) {
            $res['show'] = $show;
        } else {
            $res['show'] = '';
        }
        if (!empty($hide)) {
            $res['hide'] = $hide;
        } else {
            $res['hide'] = '';
        }

        $format = '';
        if (isset($arguments['format'])) {
            $format = $arguments['format'];
        } else {
            if (isset($arguments['shortlist']) && ($arguments['shortlist'])) {
                $format = 'shortlist';
            } elseif (isset($arguments['page']) && ($arguments['page'])) {
                $format = 'page';
            } elseif (isset($arguments['list']) && ($arguments['list'])) {
                $format = 'liste';
            } elseif (isset($arguments['sidebar']) && ($arguments['sidebar'])) {
                $format = 'sidebar';
            } elseif (isset($arguments['compactindex']) && ($arguments['compactindex'])) {
                $format = 'kompakt';
            }
        }
        if (!empty($format)) {
            $res['format'] = $format;
        }

        return $res;
    }

    public function fillGutenbergOptions()
    {
        // we don't need slug because we have id
        unset($this->settings['slug']);

        // fill select "id"
        $this->settings['id']['field_type'] = 'select';
        $this->settings['id']['default'] = '';
        $this->settings['id']['type'] = 'string';
        $this->settings['id']['items'] = array('type' => 'text');
        $this->settings['id']['values'] = array();
        $this->settings['id']['values'][] = ['id' => '', 'val' => __('-- All --', 'fau-person')];

        $aPerson = get_posts(array('posts_per_page' => -1, 'post_type' => 'person', 'orderby' => 'title', 'order' => 'ASC'));
        foreach ($aPerson as $person) {
            $this->settings['id']['values'][] = [
                'id' => $person->ID,
                'val' => str_replace("'", "", str_replace('"', "", $person->post_title)),
            ];
        }

        // fill select "category"
        $this->settings['category']['field_type'] = 'select';
        $this->settings['category']['default'] = '';
        $this->settings['category']['type'] = 'string';
        $this->settings['category']['items'] = array('type' => 'text');
        $this->settings['category']['values'] = array();
        $this->settings['category']['values'][] = ['id' => '', 'val' => __('-- All --', 'fau-person')];

        $aTerms = get_terms(array('taxonomy' => 'persons_category', 'hide_empty' => false));
        foreach ($aTerms as $term) {
            $this->settings['category']['values'][] = [
                'id' => $term->slug,
                'val' => html_entity_decode($term->name),
            ];
        }

        return $this->settings;
    }

    public function initGutenberg()
    {
        if (!$this->isGutenberg()) {
            return;
        }

        // get prefills for dropdowns
        $this->settings = $this->fillGutenbergOptions();

        // register js-script to inject php config to call gutenberg lib
        $editor_script = $this->settings['block']['blockname'] . '-block';
        $js = '../../js/' . $editor_script . '.js';

        wp_register_script(
            $editor_script,
            plugins_url($js, __FILE__),
            // WordPress-Pakete, die der gebündelte Block-Code (src/js/lib/gutenberg.js) nutzt.
            array(
                'wp-blocks',
                'wp-element',
                'wp-block-editor',
                'wp-components',
                'wp-server-side-render',
            ),
            null
        );
        wp_localize_script($editor_script, $this->settings['block']['blockname'] . 'Config', $this->settings);

        // register block
        register_block_type(
            $this->settings['block']['blocktype'],
            array(
                'editor_script' => $editor_script,
                'render_callback' => [$this, 'shortcode_kontakt'],
                'attributes' => $this->settings,
            )
        );
    }
}
