<?php

namespace FAU_Person;

use FAU_Person\UnivIS\Sanitizer;

defined('ABSPATH') || exit;

class Data {

    private static function get_viewsettings($lookup = 'constants') {
        $settings = new Settings(__DIR__);
        $settings->onLoaded();
        $options = $settings->options;

        $viewopt = array();

        foreach ($options as $section => $field) {
            if ($lookup == 'sidebar') {
                if (substr($section, 0, 7) === 'sidebar') {
                    $keyname = preg_replace('/sidebar_/i', '', $section);
                    $viewopt[$keyname] = $options[$section];
                }
            } else {
                if (substr($section, 0, 9) === 'constants') {
                    $keyname = preg_replace('/constants_/i', '', $section);
                    $viewopt[$keyname] = $options[$section];
                }
            }
        }
        return $viewopt;
    }

    private static function format_contact_list_name($postId, $name) {
        $formattedName = $name;
        $lastName = get_post_meta($postId, 'fau_person_familyName', true);

        if ($lastName) {
            $givenName = get_post_meta($postId, 'fau_person_givenName', true);

            if ($givenName) {
                return $lastName . ', ' . $givenName;
            }

            if (strpos($name, $lastName) !== false) {
                return $lastName . ', ' . ltrim(str_replace($lastName, '', $name));
            }

            return $lastName;
        }

        if (strpos($name, ' ') !== false) {
            $derivedLastName = ltrim((string) strrchr($name, ' '));

            if ($derivedLastName !== '') {
                $firstName = ltrim(str_replace($derivedLastName, '', $name));
                $formattedName = $derivedLastName . ', ' . $firstName;
            }
        }

        return $formattedName;
    }

    // Get full list of all contacts as array
    // $filtertype defaults empty = all contacts
    // $filtertype values: realperson, realmale, realfemale, einrichtung
    public static function get_contact_list($filtertype = '') {
        $contactselect = [];
        $temp = [];
        $args = array(
            'post_type' => 'person',
            'numberposts' => -1,
            'meta_key' => 'fau_person_typ',
        );
        $personlist = get_posts($args);

        if ($personlist) {
            foreach ($personlist as $key => $value) {
                $personlist[$key] = (array) $personlist[$key];
                $name = $personlist[$key]['post_title'];

                $thistype = get_post_meta($personlist[$key]['ID'], 'fau_person_typ', true);
                if (!empty($filtertype)) {
                    if ($thistype != $filtertype) {
                        continue;
                    }
                }
                switch ($thistype) {
                    case 'realperson':
                    case 'realmale':
                    case 'realfemale':
                        $name = self::format_contact_list_name($personlist[$key]['ID'], $name);
                        break;
                    default:
                        break;
                }
                $temp[$personlist[$key]['ID']] = $name;
            }
            natcasesort($temp);

            foreach ($temp as $key => $value) {
                $contactselect[$key] = $value;
            }
        }
        return $contactselect;
    }

    public static function get_contactdata($connection = 0) {
        $contactselect = [];
        $temp = [];
        $args = array(
            'post_type' => 'person',
            'numberposts' => -1,
            'meta_key' => 'fau_person_typ',
        );

        $personlist = get_posts($args);

        if ($personlist) {
            foreach ($personlist as $key => $value) {
                $personlist[$key] = (array) $personlist[$key];
                $name = $personlist[$key]['post_title'];
                switch (get_post_meta($personlist[$key]['ID'], 'fau_person_typ', true)) {
                    case 'realperson':
                    case 'realmale':
                    case 'realfemale':
                        $name = self::format_contact_list_name($personlist[$key]['ID'], $name);
                        break;
                    default:
                        break;
                }
                $temp[$personlist[$key]['ID']] = $name;
            }
            natcasesort($temp);

            foreach ($temp as $key => $value) {
                $contactselect[$key] = $key . ': ' . $value;
            }
            // Für Auswahlfeld bei verknüpften Kontakten
            if ($connection) {
                $contactselect = array('0' => __('Select the type of contact', 'fau-person')) + $contactselect;
            }
        } else {
            // falls noch keine Kontakte vorhanden sind
            $contactselect[0] = __('No contacts have been added yet.', 'fau-person');
        }
        return $contactselect;
    }

    /**
     * Prüft, ob ein Kontakt öffentlich ausgegeben werden darf.
     *
     * Nur veröffentlichte Kontakte (Status „publish“) werden in Shortcodes,
     * Blöcken, Widgets und als verknüpfte Kontakte ausgegeben. Entwürfe, private,
     * geplante und gelöschte Kontakte bleiben verborgen.
     *
     * @param int|string $id ID des Kontakts.
     * @return bool
     */
    public static function is_published_contact($id) {
        $id = absint($id);
        if ($id === 0) {
            return false;
        }
        $post = get_post($id);
        return $post instanceof \WP_Post && $post->post_type === 'person' && $post->post_status === 'publish';
    }

    public static function get_default_fau_person_typ() {
        $personType = isset($_GET['fau_person_typ']) ? sanitize_key(wp_unslash($_GET['fau_person_typ'])) : '';

        if ($personType === 'einrichtung') {
            $default_fau_person_typ = 'einrichtung';
        } else {
            $default_fau_person_typ = 'realperson';
        }
        return $default_fau_person_typ;
    }

    public static function get_more_link($targeturl, $screenreadertext = '', $class = 'person-info-more', $withdiv = true, $linktitle = '')  {
        if ((!isset($targeturl)) || empty($targeturl)) {
            return;
        }

        $viewopts = self::get_viewsettings();
        $res = '';

        if ($withdiv) {
            $res .= '<div ';
            if (!empty($class)) {
                $res .= 'class="' . esc_attr($class) . '"';
            }
            $res .= '>';
        }
        $res .= '<a href="' . esc_url($targeturl) . '"';
        if ($withdiv == false) {
            if (!empty($class)) {
                $res .= ' class="' . esc_attr($class) . '"';
            }
        } else {
            $res .= ' class="standard-btn primary-btn"';
        }
        if (!empty($linktitle)) {
            $res .= ' title="' . esc_attr($linktitle) . '"';
        }
        $res .= '>';
        if ((isset($viewopts['view_kontakt_linktext'])) && (!empty($viewopts['view_kontakt_linktext']))) {
            $res .= esc_html($viewopts['view_kontakt_linktext']);
        } else {
            $res .= __('Load profile', 'fau-person');
        }
        if (!empty($screenreadertext)) {
            $res .= ' <span class="screen-reader-text">' . $screenreadertext . '</span>';
        }
        $res .= '</a>';
        if ($withdiv) {
            $res .= '</div>';
        }
        return $res;
    }

    // Sortierung eines Arrays mit Objekten (z.B. bei einer Kategorie) alphabetisch nach Titel oder Nachname, je nach Typ
    public static function sort_person_posts($personlist, $sorttype = 'name', $order = 'asc')  {
        if (is_array($personlist)) {
            $temp = array();
            foreach ($personlist as $key => $value) {
                if (is_int($value)) {
                    // value ist Post-ID
                    $id = $value;
                } else {
                    $id = $personlist[$key]['ID'];
                }
                $fields = self::get_kontakt_data($id);

                // Bei Personen Prüfung, ob Nachname im Feld eingetragen ist (ggf. aus UnivIS), wenn nicht letztes Wort von Titel als Nachname angenommen
                switch ($fields['typ']) {
                    case 'realperson':
                    case 'realmale':
                    case 'realfemale':

                        if (($sorttype == 'givenName') || ($sorttype == 'vorname') || ($sorttype == 'fullname')) {
                            $sortname = $fields['givenName'] . " - " . $fields['familyName'];
                        } elseif (($sorttype == 'familyName') || ($sorttype == 'nachname') || ($sorttype == 'name')) {
                            $sortname = $fields['familyName'] . " - " . $fields['givenName'];
                        } elseif ($sorttype == 'title') {
                            $sortname = $fields['kontakt_title'];
                        } elseif ($sorttype == 'sortierfeld') {
                            if (!empty($fields['alternateName'])) {
                                $sortname = $fields['alternateName'];
                            } else {
                                $sortname = "Z " . $fields['kontakt_title'];
                            }
                        } else {
                            $sortname = $fields['kontakt_title'];
                        }

                        break;
                    default:
                        if ($sorttype == 'sortierfeld') {
                            if (!empty($fields['alternateName'])) {
                                $sortname = $fields['alternateName'];
                            } else {
                                $sortname = "Z " . $fields['kontakt_title'];
                            }
                        } else {
                            $sortname = $fields['kontakt_title'];
                        }

                        break;
                }
                if (empty($sortname)) {
                    $sortname = $fields['kontakt_title'];
                }

                $temp[$id] = strtolower($sortname);
            }
            if ($order == 'desc') {
                arsort($temp);
            } else {
                asort($temp);
            }

            $result = array();
            foreach ($temp as $key => $string) {
                $result[] = $key;
            }
            return $result;
        }
    }

    public static function create_kontakt_image($id = 0, $size = 'person-thumb-page-v3', $class = '', $defaultimage = false, $showlink = false, $linkttitle = '', $showcaption = true, $linktarget = '') {
        if ($id == 0) {
            return;
        }
        $res = '';
        $imagedata = array();
        $fields = self::get_kontakt_data($id);
        // Escaping erfolgt bei der Ausgabe in Schema::create_Image().
        $alttext = $fields['kontakt_title'];
        $targetlink = '';

        $imagedata['alt'] = $alttext;
        if ($showlink) {
            if ((!empty($linktarget)) && (!empty(esc_url($linktarget)))) {
                $targetlink = $linktarget;
            } else {
                $targetlink = get_permalink($id);
            }
        }

        if (has_post_thumbnail($id)) {
            $image_id = get_post_thumbnail_id($id);
            $imga = wp_get_attachment_image_src($image_id, $size);
            if (is_array($imga)) {
                $imgsrcset = wp_get_attachment_image_srcset($image_id, $size);
                $imgsrcsizes = wp_get_attachment_image_sizes($image_id, $size);
                $imagedata['src'] = $imga[0];
                $imagedata['width'] = $imga[1];
                $imagedata['height'] = $imga[2];
                $imagedata['srcset'] = $imgsrcset;
                $imagedata['sizes'] = $imgsrcsizes;
            }
            if ($showcaption) {
                $attachment = get_post($image_id);
                if (isset($attachment) && isset($attachment->post_excerpt)) {
                    $imagedata['caption'] = trim(strip_tags($attachment->post_excerpt));
                }
            }
        }
        
        if (!isset($imagedata['src']) && $defaultimage) {
            $type = $fields['typ'];

            $pluginfile = __DIR__;

            if ($type == 'realmale') {
                $bild = plugin_dir_url($pluginfile) . 'images/platzhalter-mann.png';
            } elseif ($type == 'realfemale') {
                $bild = plugin_dir_url($pluginfile) . 'images/platzhalter-frau.png';
            } elseif ($type == 'einrichtung') {
                $bild = plugin_dir_url($pluginfile) . 'images/platzhalter-organisation.png';
            } else {
                $bild = plugin_dir_url($pluginfile) . 'images/platzhalter-unisex.png';
            }
            if ($bild) {
                $imagedata['src'] = $bild;
                $imagedata['width'] = 120;
                $imagedata['height'] = 160;
            }
        }

        $res = Schema::create_Image($imagedata, 'figure', 'image', $class, true, $targetlink, $linkttitle);
        return $res;
    }

    public static function get_description($id = 0, $format = 'page', $fields = array()) {
        if (absint($id) === 0) {
            return;
        }
        if (($format == 'sidebar') || ($format == 'kompakt')) {
            if ((isset($fields)) && isset($fields['small_description']) && (!empty($fields['small_description']))) {
                return $fields['small_description'];
            }
        }
        if ((isset($fields)) && isset($fields['description']) && (!empty($fields['description']))) {
            return $fields['description'];
        }

        // Fallback
        if ((isset($fields)) && isset($fields['post_excerpt']) && (!empty($fields['post_excerpt']))) {
            return $fields['post_excerpt'];
        }

        return;
    }
    public static function get_morelink_url($data, $args)
    {
        $url = '';
        if ((isset($data['link'])) && (!empty(esc_url($data['link'])))) {
            $url = $data['link'];
        } elseif ((isset($data['permalink'])) && (!empty(esc_url($data['permalink'])))) {
            $url = $data['permalink'];
        } elseif ((isset($data['url'])) && (!empty(esc_url($data['url'])))) {
            $url = $data['url'];
        }
        if (isset($args['view_kontakt_linkname'])) {
            if (!empty($args['view_kontakt_linkname'])) {

                if ($args['view_kontakt_linkname'] == 'force-nolink') {
                    $url = '';
                } elseif ($args['view_kontakt_linkname'] == 'url') {
                    if ((isset($data['url'])) && (!empty(esc_url($data['url'])))) {
                        $url = $data['url'];
                    }
                } elseif ($args['view_kontakt_linkname'] == 'permalink') {
                    if ((isset($data['permalink'])) && (!empty(esc_url($data['permalink'])))) {
                        $url = $data['permalink'];
                    }
                } elseif ($args['view_kontakt_linkname'] == 'use-link') {
                    if ((isset($data['link'])) && (!empty(esc_url($data['link'])))) {
                        $url = $data['link'];
                    }
                }
            }
        }
        return $url;
    }

    public static function fau_person_markup($id, $display = array(), $arguments = array()) {
        if ($id == 0) {
            return;
        }

        $fields = self::get_kontakt_data($id);
        $viewopts = self::get_viewsettings();

        $content = '';
        Main::enqueueForeignThemes();

        $fields['description'] = self::get_description($id, $arguments['format'], $fields);
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);

        $data = self::filter_fields($fields, $display);

        $fullname = Schema::create_Name($data, 'name', '', 'a', false, $viewopts);
        $hoursavailable_output = Schema::create_ContactPoint($data);

        $class = 'fau-person';
        if (isset($viewopts['view_thumb_size'])) {
            if ((isset($arguments['class'])) && (!empty($arguments['class'])) && (preg_match("/thumb\-size\-/i", $arguments['class']))) {
                // thumb-size ist in der Class bereits enthalten, daher ignoriere ich die globale Setting einstweile
                // und lass es über die Class individuell durch den Redakteuer steuern, der es als class eingibt
            } else {
                $class .= ' thumb-size-' . esc_attr($viewopts['view_thumb_size']);
            }
        }
        if ((isset($arguments['class'])) && (!empty($arguments['class']))) {
            $class .= ' ' . esc_attr($arguments['class']);
        }
        if (isset($display['border'])) {
            if ($display['border']) {
                $class .= ' border';
            }
        }
        if (isset($arguments['background']) && (!empty($arguments['background']))) {
            $bg_array = array('grau', 'fau', 'phil', 'med', 'nat', 'tf', 'rw');
            if (in_array($arguments['background'], $bg_array)) {
                $class .= ' background-' . esc_attr($arguments['background']);
            }
        }

        $content .= '<div class="' . $class . '" itemscope itemtype="http://schema.org/Person">' . "\n";

        $content .= '<div class="row">';

        if (isset($display['bild']) && (!empty($display['bild']))) {
            $content .= Data::create_kontakt_image($id, 'person-thumb-v3', "person-thumb", true, true, '', false);
            $content .= '<div class="person-default-thumb">';
        } else {
            $content .= '<div class="person-default">';
        }
        if ($arguments['hstart']) {
            $hstart = intval($arguments['hstart']);
        } else {
            $hstart = 2;
        }
        if (($hstart < 1) || ($hstart > 6)) {
            $hstart = 2;
        }

        $content .= '<h' . $hstart . '>';
        $content .= $fullname;
        $content .= '</h' . $hstart . '>';

        $datacontent = '';
        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] == 'nach-name') {
            $datacontent .= Schema::create_SocialMedialist($data);
        }

        if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
            && (isset($data['workLocation']) && (!empty($data['workLocation'])))
        ) {
            $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
        }

        if (isset($data['jobTitle']) && (!empty($data['jobTitle']))) {
            $datacontent .= '<span class="person-info-position" itemprop="jobTitle">' . $data['jobTitle'] . '</span><br>';
        }
        $orgadata = array();
        if (isset($data['worksFor']) && (!empty($data['worksFor']))) {
            $orgadata['name'] = $data['worksFor'];
        }
        if (isset($data['department']) && (!empty($data['department']))) {
            $orgadata['department'] = $data['department'];
        }
        $datacontent .= Schema::create_Organization($orgadata, 'p', 'worksFor', '', false, false, false);

        if ((!isset($data['connection_only']))
            || ((isset($data['connection_only']) && $data['connection_only'] == false))
        ) {
            $adresse = Schema::create_PostalAdress($data, 'address', '', 'address', true);
            if (isset($adresse)) {
                $datacontent .= $adresse;
            }

            $datacontent .= Schema::create_contactpointlist($data, 'ul', '', 'contactlist', 'li', $viewopts);
        }
        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] !== 'nach-name') {
            $datacontent .= Schema::create_SocialMedialist($data);
        }

        if ((!empty($data['connection_text']) || !empty($data['connection_options']) || !empty($data['connections'])) && isset($display['ansprechpartner']) && $display['ansprechpartner'] == true) {
            $datacontent .= self::fau_person_connection($data['connection_text'], $data['connection_options'], $data['connections'], $hstart);
        }
        if (!empty($datacontent)) {
            $content .= '<div class="person-info">';
            $content .= $datacontent;
            $content .= '</div>';
        }

        $morecontent = '';
        if (isset($display['sprechzeiten']) && $display['sprechzeiten'] == true) {
            if ((!isset($data['connection_only']))
                || ((isset($data['connection_only']) && $data['connection_only'] == false))
            ) {
                $morecontent .= Schema::create_ContactPoint($data);
            }
        }

        if (!empty($data['description']) && isset($display['description']) && (!empty($display['description']))) {
            $morecontent .= '<div class="person-info-description" itemprop="description"><p>' . $data['description'] . '</p></div>' . "\n";
        }

        if (isset($display['link']) && (!empty($display['link']))) {
            $morelink = self::get_morelink_url($data, $viewopts);
            $screenreaderlink = __('Details for', 'fau-person') . ' ' . Schema::create_NameforAttributs($data);
            $morecontent .= self::get_more_link($morelink, $screenreaderlink);
        }

        if (!empty($morecontent)) {
            $content .= '</div><div class="person-default-more">'; // ende div class compactindex
            $content .= $morecontent;
        }

        $content .= '</div>'; // row

        $content .= '</div>';
        $content .= '</div>';
        return $content;
    }

    public static function fau_person_page($id, $display = array(), $arguments = array(), $is_shortcode = false) {
        $fields = self::get_kontakt_data($id);

        Main::enqueueForeignThemes();
        $viewopts = self::get_viewsettings();
        if (empty($display)) {
            $display = self::get_display_field('page');
        }
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);
        $data = self::filter_fields($fields, $display);

        if ((isset($arguments['hstart'])) && (!empty($arguments['hstart']))) {
            $hstart = intval($arguments['hstart']);
        } else {
            $hstart = 2;
        }
        if (($hstart < 1) || ($hstart > 6)) {
            $hstart = 2;
        }

        $class = 'fau-person page';
        if ((isset($arguments['class'])) && (!empty($arguments['class']))) {
            $class .= ' ' . esc_attr($arguments['class']);
        }
        if (isset($display['border'])) {
            if ($display['border']) {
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

        $viewcaption = true;
        if (isset($viewopts['view_kontakt_page_imagecaption'])) {
            $viewcaption = $viewopts['view_kontakt_page_imagecaption'];
        }
        $use_size = 'person-thumb-page-v3';
        if (isset($viewopts['view_kontakt_page_imagesize'])) {
            $use_size = $viewopts['view_kontakt_page_imagesize'];
        }
        if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
            && (isset($data['workLocation']) && (!empty($data['workLocation'])))
        ) {
            $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
        }

        $content = '<div class="' . $class . '" itemscope itemtype="http://schema.org/Person">';

        // if ( $is_shortcode) {
        $data['morelink'] = '';
        $content .= Schema::create_Name($data, 'name', '', 'h' . $hstart, false, $viewopts);
        // }
        $content .= '<div class="person-meta">';
        $content .= Data::create_kontakt_image($id, $use_size, "person-image alignright $use_size", false, false, '', $viewcaption);

        $content .= '<div class="person-info">';

        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] == 'nach-name') {
            $content .= Schema::create_SocialMedialist($data);
        }

        if (isset($data['jobTitle']) && (!empty($data['jobTitle']))) {
            $content .= '<span class="person-info-position" itemprop="jobTitle">' . $data['jobTitle'] . '</span><br>';
        }
        $orgadata = array();
        if (isset($data['worksFor']) && (!empty($data['worksFor']))) {
            $orgadata['name'] = $data['worksFor'];
        }
        if (isset($data['department']) && (!empty($data['department']))) {
            $orgadata['department'] = $data['department'];
        }
        $content .= Schema::create_Organization($orgadata, 'p', 'worksFor', '', false, false, false);

        if ((!isset($data['connection_only'])) ||
            ((isset($data['connection_only']) && $data['connection_only'] == false))
        ) {
            $adresse = Schema::create_PostalAdress($data, 'address', '', 'address', true);
            if (isset($adresse)) {
                $content .= $adresse;
            }

            $content .= Schema::create_contactpointlist($data, 'ul', '', 'contactlist', 'li', $viewopts);
        }
        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] !== 'nach-name') {
            $content .= Schema::create_SocialMedialist($data);
        }

        if ((!isset($data['connection_only'])) ||
            ((isset($data['connection_only']) && $data['connection_only'] == false))
        ) {
            $content .= Schema::create_ContactPoint($data, 'div', 'contactPoint', '', 'h3');
        }

        $content .= '</div>';
        $content .= '</div>';

        if (!empty($data['connection_text']) || !empty($data['connection_options']) || !empty($data['connections'])) {
            $content .= self::fau_person_connection($data['connection_text'], $data['connection_options'], $data['connections'], $hstart);
        }
        $postContent = $data['content'];

        if ($postContent) {
            $postContent = self::stripShortcode(['kontakt', 'person', 'kontaktliste', 'persons'], $postContent);
            $content .= '<div class="desc" itemprop="description">' . PHP_EOL;
            $content .= apply_filters('the_content', $postContent);
            $content .= '</div>';
        }
        $content .= '</div>';
        return $content;
    }

    protected static function stripShortcode(array $tagAry, string $content): string
    {
        global $shortcode_tags;

        foreach ($tagAry as $tag) {
            $stack = $shortcode_tags;
            $shortcode_tags = [$tag => 1];
            $content = strip_shortcodes($content);
            $shortcode_tags = $stack;
        }
        return $content;
    }

    public static function fau_person_tablerow($id = 0, $display = array(), $arguments = array())
    {
        if ($id == 0) {
            return;
        }
        $fields = self::get_kontakt_data($id);
        $viewopts = self::get_viewsettings();

        $content = '';
        Main::enqueueForeignThemes();

        $fields['description'] = self::get_description($id, $arguments['format'], $fields);
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);

        $data = self::filter_fields($fields, $display);
        if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
            && (isset($data['workLocation']) && (!empty($data['workLocation'])))
        ) {
            $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
        }
        $content .= '<tr class="person-info" itemscope itemtype="http://schema.org/Person">';
        $content .= '<td>' . Schema::create_Name($data, 'name', '', 'a', false, $viewopts) . '</td>';
        $content .= Schema::create_contactpointlist($data, '', '', '', 'td', $viewopts, true, false);

        $showorg = false;
        $orgadata = [];
        if (!empty($display['worksFor'])) {
            $showorg = true;
            if (isset($data['worksFor']) && (!empty($data['worksFor']))) {
                $orgadata['name'] = $fields['worksFor'];
            }
        }
        if (!empty($display['department'])) {
            $showorg = true;
            if (isset($data['department']) && (!empty($data['department']))) {
                $orgadata['department'] = $data['department'];
            }
        }
        if ($showorg) {
            $org = Schema::create_Organization($orgadata, 'td', 'worksFor', '', false, false, false);
            if (!empty($org)) {
                $content .= $org;
            } else {
                $content .= "<td>&nbsp;</td>";
            }
        }

        if (isset($display['description']) && $display['description']) {
            $content .= "<td>" . $data['description'] . '</td>';
        }
        if (isset($display['sprechzeiten']) && (!empty($display['sprechzeiten']))) {
            if ((!isset($data['connection_only'])) ||
                ((isset($data['connection_only']) && $data['connection_only'] == false))
            ) {
                $content .= '<td>' . Schema::create_ContactPoint($data) . '</td>';
            }
        }
        if (isset($display['socialmedia']) && $display['socialmedia']) {
            $content .= "<td>" . Schema::create_SocialMedialist($data) . '</td>';
        }

        $content .= '</tr>';

        return $content;
    }

    public static function fau_person_card($id = 0, $display = array(), $arguments = array()) {
        if ($id == 0) {
            return;
        }
        $fields = self::get_kontakt_data($id);
        $viewopts = self::get_viewsettings();

        $content = '';
        Main::enqueueForeignThemes();

        $fields['description'] = self::get_description($id, $arguments['format'], $fields);
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);

        $data = self::filter_fields($fields, $display);
        $class = 'card-item';
        if (isset($viewopts['view_card_size'])) {
            if ((isset($arguments['class'])) && (!empty($arguments['class'])) && (preg_match("/card\-/i", $arguments['class']))) {
                // thumb-size ist in der Class bereits enthalten, daher ignoriere ich die globale Setting einstweile
                // und lass es über die Class individuell durch den Redakteuer steuern, der es als class eingibt
                $class .= ' ' . esc_attr($arguments['class']);
            } else {
                $class .= ' card-' . esc_attr($viewopts['view_card_size']);
            }
        }

        $content .= '<div class="' . $class . '" itemscope itemtype="http://schema.org/Person">';

        if ((isset($display['bild'])) && (!empty($display['bild']))) {
            $thisurl = '';
            if (isset($viewopts['view_card_linkimage']) && $viewopts['view_card_linkimage'] == true) {
                if (isset($data['morelink'])) {
                    $thisurl = $data['morelink'];
                }
            }
            if ($thisurl) {
                $content .= Data::create_kontakt_image($id, 'medium', "person-thumb", true, true, '', false, $thisurl);
            } else {
                $content .= Data::create_kontakt_image($id, 'medium', "person-thumb", true, false, '', false);
            }
        }

        $fullname = Schema::create_Name($data, 'name', '', 'a', false, $viewopts);

        if ($arguments['hstart']) {
            $hstart = intval($arguments['hstart']);
        } else {
            $hstart = 3;
        }
        if (($hstart < 1) || ($hstart > 6)) {
            $hstart = 3;
        }

        $content .= '<h' . $hstart . '>';
        $content .= $fullname;
        $content .= '</h' . $hstart . '>';

        if (isset($data['jobTitle']) && (!empty($data['jobTitle']))) {
            $content .= '<span class="person-info-position" itemprop="jobTitle">' . $data['jobTitle'] . '</span><br>';
        }

        if ((isset($arguments['class'])) && (!empty($arguments['class'])) && (preg_match("/shrink\-contact/i", $arguments['class']))) {
            $viewopts['view_telefonlink'] = true;
        }

        $content .= Schema::create_contactpointlist($data, 'ul', '', 'contactpoints', 'li', $viewopts);

        if (isset($display['socialmedia']) && $display['socialmedia']) {
            $content .= Schema::create_SocialMedialist($data);
        }

        $content .= '</div>';

        return $content;
    }

    public static function fau_person_shortlist($id, $display = array(), $arguments = array())
    {
        if ($id == 0) {
            return;
        }
        $fields = self::get_kontakt_data($id);
        $viewopts = self::get_viewsettings();

        $content = '';
        Main::enqueueForeignThemes();

        $fields['description'] = self::get_description($id, $arguments['format'], $fields);
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);

        $data = self::filter_fields($fields, $display);

        if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
            && (isset($data['workLocation']) && (!empty($data['workLocation'])))
        ) {
            $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
        }

        if ($display['format'] == 'liste') {
            $content .= '<li itemscope itemtype="http://schema.org/Person">';
            $content .= Schema::create_Name($data, 'name', '', 'a', false, $viewopts);
        } else {
            $content .= '<span itemscope itemtype="http://schema.org/Person">';
            $content .= Schema::create_Name($data, 'name', '', 'a', true, $viewopts);
        }

        $cp = '';
        if ((!isset($data['connection_only'])) ||
            ((isset($data['connection_only']) && $data['connection_only'] == false))
        ) {
            if ($display['format'] == 'liste') {

                $cp = Schema::create_contactpointlist($data, 'span', '', '', 'span', $viewopts, false, true);
                if (!empty($cp)) {
                    $content .= ' (' . $cp . ')';
                }
            }
        }
        if (isset($display['socialmedia']) && $display['socialmedia']) {
            $sm = Schema::create_SocialMedialist($data, 'span', 'socialmedia', 'span');
            if (!empty($sm)) {
                $content .= ' ' . $sm;
            }
        }

        if ((isset($data['description'])) && (!empty($data['description'])) && isset($display['description']) && $display['description']) {
            $content .= "<br>" . $data['description'];
        }

        if ($display['format'] == 'liste') {
            $content .= '</li>';
        } else {
            $content .= '</span>';
        }
        return $content;
    }

    public static function fau_person_sidebar($id, $display = array(), $arguments = array()) {
        if ($id == 0) {
            return;
        }
        $fields = self::get_kontakt_data($id);
        $viewopts = self::get_viewsettings();

        $content = '';
        Main::enqueueForeignThemes();

        $fields['description'] = self::get_description($id, 'sidebar', $fields);
        $fields['morelink'] = self::get_morelink_url($fields, $viewopts);

        $data = self::filter_fields($fields, $display);

        if (isset($arguments['hstart'])) {
            $hstart = intval($arguments['hstart']);
        } else {
            $hstart = 2;
        }
        if (($hstart < 1) || ($hstart > 6)) {
            $hstart = 2;
        }

        $fullname = Schema::create_Name($data, 'name', '', 'a', false, $viewopts);

        $class = 'fau-person person sidebar';
        if (isset($viewopts['view_thumb_size'])) {
            if ((isset($arguments['class'])) && (!empty($arguments['class'])) && (preg_match("/thumb\-size\-/i", $arguments['class']))) {
                // thumb-size ist in der Class bereits enthalten, daher ignoriere ich die globale Setting einstweile
                // und lass es über die Class individuell durch den Redakteuer steuern, der es als class eingibt
            } else {
                $class .= ' thumb-size-' . esc_attr($viewopts['view_thumb_size']);
            }
        }
        if ((isset($arguments['class'])) && (!empty($arguments['class']))) {
            $class .= ' ' . esc_attr($arguments['class']);
        }
        if (isset($display['border'])) {
            if ($display['border']) {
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

        if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
            && (isset($data['workLocation']) && (!empty($data['workLocation'])))
        ) {
            $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
        }

        $content = '<div class="' . $class . '" itemscope itemtype="http://schema.org/Person">' . "\n";
        $content .= '<div class="side">';
        $content .= '<div class="row">' . "\n";

        if ((isset($display['bild'])) && (!empty($display['bild'])) && (has_post_thumbnail($id))) {
            $content .= Data::create_kontakt_image($id, 'person-thumb-v3', "person-thumb", false, false, '', false);
        }

        $content .= '<div class="person-sidebar">' . "\n";
        $content .= '<h' . $hstart . '>';
        $content .= $fullname;
        $content .= '</h' . $hstart . '>' . "\n";

        $content .= '<div class="person-info">';
        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] == 'nach-name') {
            $content .= Schema::create_SocialMedialist($data);
        }

        if (isset($data['jobTitle']) && (!empty($data['jobTitle']))) {
            $content .= '<span class="person-info-position" itemprop="jobTitle">' . $data['jobTitle'] . '</span><br>';
        }
        $orgadata = array();
        if (isset($data['worksFor']) && (!empty($data['worksFor']))) {
            $orgadata['name'] = $fields['worksFor'];
        }
        if (isset($data['department']) && (!empty($data['department']))) {
            $orgadata['department'] = $data['department'];
        }
        $content .= Schema::create_Organization($orgadata, 'p', 'worksFor', '', false, false, false);

        if ((!isset($data['connection_only'])) ||
            ((isset($data['connection_only']) && $data['connection_only'] == false))
        ) {
            $adresse = Schema::create_PostalAdress($data, 'address', '', 'address', true);
            if (isset($adresse)) {
                $content .= $adresse;
            }
            $content .= Schema::create_contactpointlist($data, 'ul', '', 'contactlist', 'li', $viewopts);
        }
        if (isset($viewopts['view_some_position']) && $viewopts['view_some_position'] !== 'nach-name') {
            $content .= Schema::create_SocialMedialist($data);
        }
        if (isset($display['sprechzeiten']) && (!empty($display['sprechzeiten']))) {
            if ((!isset($data['connection_only'])) ||
                ((isset($data['connection_only']) && $data['connection_only'] == false))
            ) {
                $sprechzeitentitletag = 'h' . ($hstart + 1);
                $content .= Schema::create_ContactPoint($data, 'div', 'contactPoint', '', $sprechzeitentitletag);
            }
        }
        $content .= '</div>';

        if (!empty($data['description']) && isset($display['description'])) {
            $content .= '<div class="person-info-description"><span class="screen-reader-text">' . __('Description', 'fau-person') . ': </span><span itemprop="description">' . $data['description'] . '</span></div>' . "\n";
        }

        if ((!empty($data['connection_text']) || !empty($data['connection_options']) || !empty($data['connections'])) && isset($display['ansprechpartner']) && $display['ansprechpartner'] == true) {
            $content .= self::fau_person_connection($data['connection_text'], $data['connection_options'], $data['connections'], $hstart);
        }

        $content .= '</div><!-- /sidebar -->';
        $content .= '</div><!-- /row -->';
        $content .= '</div><!-- /side -->';
        $content .= '</div><!-- /fau-person -->';

        return $content;
    }

    public static function fau_person_connection($connection_text, $connection_options, $connections, $hstart) {
        $content = '';
        $contactlist = '';
        $viewopts = self::get_viewsettings();

        foreach ($connections as $key => $value) {
            extract($connections[$key]);

            $data = $connections[$key];
            if (isset($connection_options) && is_array($connection_options)) {
                foreach ($connection_options as $i => $key) {
                    $par[$key] = true;
                }
                if (!isset($par['contactPoint'])) {
                    $data['streetAddress'] = '';
                    $data['addressLocality'] = '';
                    $data['postalCode'] = '';
                    $data['addressRegion'] = '';
                    $data['addressCountry'] = '';
                    $data['workLocation'] = '';
                }
                if (!isset($par['hoursAvailable'])) {
                    $data['hoursAvailable'] = '';
                    $data['hoursAvailable_group'] = '';
                    $data['hoursAvailable_text'] = '';
                }
                if (!isset($par['telephone'])) {
                    $data['telephone'] = '';
                }
                if (!isset($par['faxNumber'])) {
                    $data['faxNumber'] = '';
                }
                if (!isset($par['email'])) {
                    $data['email'] = '';
                }
            }
            $contactpoint = '';
            $surroundingtag = 'span';

            $contactlist .= '<li itemscope itemtype="http://schema.org/Person">';

            $data['permalink'] = get_permalink($data['nr']);
            if ($data['link']) {
                $data['url'] = $data['link'];
            }
            if ((isset($viewopts['view_raum_prefix'])) && (!empty(trim($viewopts['view_raum_prefix'])))
                && (isset($data['workLocation']) && (!empty($data['workLocation'])))
            ) {
                $data['workLocation'] = $viewopts['view_raum_prefix'] . ' ' . $data['workLocation'];
            }
            $oldurl = '';
            if (isset($data['url'])) {
                $oldurl = $data['url'];
            }
            if (($data['permalink']) || ($data['url'])) {
                $surroundingtag = 'a';
            }
            if (!empty(get_the_title($data['nr']))) {
                $data['name'] = get_the_title($data['nr']);
            }
            $fullname = Schema::create_Name($data, 'name', '', $surroundingtag, false, $viewopts);
            $data['url'] = $oldurl;
            $contactlist .= $fullname;

            $contactlist .= Schema::create_PostalAdress($data, 'address', '', 'address', true);
            $contactlist .= Schema::create_contactpointlist($data, 'ul', '', 'contactlist', 'li', $viewopts);
            $contactlist .= Schema::create_ContactPoint($data);
            $contactlist .= '</li>';
        }

        if (!empty($contactlist)) {
            $content = '<div class="connection">';
            if ($connection_text) {
                $content .= '<h' . ($hstart + 1) . '>' . $connection_text . '</h' . ($hstart + 1) . '>';
            }
            $content .= '<ul class="connection-list">';
            $content .= $contactlist;
            $content .= '</ul>';
            $content .= '</div>';
        }

        return $content;
    }

    public static function filter_fields($input, $filter)
    {
        if (!isset($input)) {
            return;
        }
        if (!isset($filter)) {
            return $input;
        }
        $res = array();

        if ((isset($filter['_all'])) && ($filter['_all'])) {
            return $input;
        }

        foreach ($input as $key => $value) {
            if (isset($filter[$key])) {
                if ($filter[$key] == true) {
                    $res[$key] = $input[$key];
                } else {
                    unset($res[$key]);
                }
            }
        }

        /*
         * Felder, die nicht gelöscht werden sollen, wieder einfügen
         */
        $dontfilter = "content, morelink, permalink, connection_only, hoursAvailable_group, kontakt_title";
        $stay = explode(',', $dontfilter);
        foreach ($stay as $value) {
            $key = esc_attr(trim($value));
            if ((!empty($key)) && isset($input[$key])) {
                $res[$key] = $input[$key];
            }
        }

        /*
         * Sonderbehandlung für Gruppenfilter, bei denen sonst Infos wegfallen
         */
        if ((isset($filter['socialmedia'])) && ($filter['socialmedia'])) {
            $list = Config::getSocialMediaList();
            foreach ($list as $key => $value) {
                $datakey = $key . "_url";
                if (isset($input[$datakey])) {
                    $res[$datakey] = $input[$datakey];
                }
            }
        }
        if ((isset($filter['adresse'])) && ($filter['adresse'])) {
            $adressfields = "streetAddress, postalCode, addressLocality, addressRegion, addressCountry";

            $adresskeys = explode(',', $adressfields);
            foreach ($adresskeys as $value) {
                $key = esc_attr(trim($value));
                if ((!empty($key)) && isset($input[$key])) {
                    $res[$key] = $input[$key];
                }
            }
        }
        if ((isset($filter['sprechzeiten'])) && ($filter['sprechzeiten'])) {
            $adressfields = "officehours, hoursAvailable, hoursAvailable_text";

            $adresskeys = explode(',', $adressfields);
            foreach ($adresskeys as $value) {
                $key = esc_attr(trim($value));
                if ((!empty($key)) && isset($input[$key])) {
                    $res[$key] = $input[$key];
                }
            }
        }

        if (((isset($filter['ansprechpartner'])) && ($filter['ansprechpartner'])) || ((isset($input['connection_only']) && $input['connection_only'] == false))) {
            $adressfields = "connections, connection_text, connection_options";

            $adresskeys = explode(',', $adressfields);
            foreach ($adresskeys as $value) {
                $key = esc_attr(trim($value));
                if ((!empty($key)) && isset($input[$key])) {
                    $res[$key] = $input[$key];
                }
            }
        }

        return $res;
    }

    //Legt die in UnivIS hinterlegten Werte in einem Array ab, Feldbezeichnungen
    public static function univis_defaults($id)  {
        // Die Synchronisation mit UnivIS ist beendet. Es werden nur noch die
        // leeren Vorgabewerte der Felder geliefert.
        return Config::getUnivISKeyFields('persons');
    }

    // Get Data Cache
    private static function get_data_cache() {
        // if (isset($GLOBALS['fau_person_data_cache'])) {
        //     return $GLOBALS['fau_person_data_cache'];
        // }
        return $GLOBALS['fau_person_data_cache'] ?? null;
    }

    // Set Data Cache
    private static function set_data_cache($id, $data)  {
        if ((isset($id)) && (isset($data))) {
            $GLOBALS['fau_person_data_cache'][$id] = $data;
            return $GLOBALS['fau_person_data_cache'][$id];
        }
        return;
    }
    // Zentraler Wrapper für self::get_fields(), bei dem das Ergebnis aus den
    // Datenfelder zwischengespeichert wird, damit weitere Datenbankanfragen unterbleiben
    // können
    public static function get_kontakt_data($id) {
        if (isset($id)) {
            $cacheddata = self::get_data_cache();

            if ((isset($cacheddata)) && (isset($cacheddata[$id]))) {
                return $cacheddata[$id];
            }
            $univis_id = get_post_meta($id, 'fau_person_univis_id', true);
            $data = self::get_fields($id, $univis_id, 0);
            $thispost = get_post($id);
            $postContent = $thispost ? $thispost->post_content : null;
            if (isset($postContent)) {
                $data['content'] = $postContent;
            }

            $post_excerpt = get_post_field('post_excerpt', $id);
            if ($post_excerpt) {
                $data['post_excerpt'] = $post_excerpt;
            }
            $data['permalink'] = get_permalink($id);
            $data['kontakt_title'] = get_the_title($id);

            if ((isset($data)) && (!empty($data))) {
                return self::set_data_cache($id, $data);
            }
        }
        return;
    }

    /**
     * Liefert eine gespeicherte Telefon-, Mobil- oder Faxnummer im einheitlichen Format.
     *
     * @param int    $id  ID des Kontakts.
     * @param string $key Feldname ohne Präfix.
     * @return string
     */
    private static function get_formatted_phone_number($id, $key) {
        $phone_number = get_post_meta($id, 'fau_person_' . $key, true);
        switch (get_post_meta($id, 'fau_person_telephone_select', true)) {
            case 'erl':
                return Sanitizer::correct_phone_number($phone_number, 'erl');
            case 'nbg':
                return Sanitizer::correct_phone_number($phone_number, 'nbg');
            default:
                return Sanitizer::correct_phone_number($phone_number, 'standard');
        }
    }

    /**
     * Formatiert eine Sprechzeit als lesbaren Text.
     *
     * Die Wiederholung kann getrennt (lokale Feldgruppe: 'w1' und ['1', '3'])
     * oder kombiniert ('w1 1,3') übergeben werden.
     *
     * @param string       $repeat         Wiederholung, z. B. 'w1'.
     * @param array|string $repeat_submode Wochentage (1 = Montag) oder leer.
     * @param string       $starttime      Beginn.
     * @param string       $endtime        Ende.
     * @param string       $office         Raum.
     * @param string|int   $comment        Bemerkung (0 = keine).
     * @return string
     */
    public static function officehours_repeat($repeat, $repeat_submode, $starttime, $endtime, $office, $comment) {
        $date = array();

        if (!$repeat_submode) {
            $repeat = strtok($repeat, ' ');
            $repeat_submode = strtok(' ');
            $repeat_submode = explode(',', $repeat_submode);
        }

        if (($repeat) && ($repeat !== '-')) {
            $dict = array(
                'd1' => __('Daily', 'fau-person'),
                'w1' => __('Each week', 'fau-person'),
                'w2' => __('Every second week', 'fau-person'),
            );

            if (array_key_exists($repeat, $dict)) {
                array_push($date, $dict[$repeat]);
            }

            if (is_array($repeat_submode) && !empty($repeat_submode[0])) {
                $days_short = array(
                    1 => __('<abbr title="Monday">Mo</abbr>', 'fau-person'),
                    2 => __('<abbr title="Tuesday">Tu</abbr>', 'fau-person'),
                    3 => __('<abbr title="Wednesday">We</abbr>', 'fau-person'),
                    4 => __('<abbr title="Thursday">Th</abbr>', 'fau-person'),
                    5 => __('<abbr title="Friday">Fr</abbr>', 'fau-person'),
                    6 => __('<abbr title="Saturday">Sa</abbr>', 'fau-person'),
                    7 => __('<abbr title="Sunday">Su</abbr>', 'fau-person')
                );

                $days_long = array(
                    1 => __('Monday', 'fau-person'),
                    2 => __('Tuesday', 'fau-person'),
                    3 => __('Wednesday', 'fau-person'),
                    4 => __('Thursday', 'fau-person'),
                    5 => __('Friday', 'fau-person'),
                    6 => __('Saturday', 'fau-person'),
                    7 => __('Sunday', 'fau-person')
                );
                foreach ($repeat_submode as $value) {
                    if (isset($days_short[$value])) {
                        $days_short[$value] = $days_short[$value] . ',';
                        array_push($date, $days_short[$value]);
                    }
                }
            }
        }
        if ($starttime) {
            $time = Sanitizer::convert_time($starttime);
            if ($endtime) {
                $time .= ' - ' . Sanitizer::convert_time($endtime);
            }
            $time = $time . ',';
            array_push($date, $time);
        }

        if ($office) {
            $office = __('Room', 'fau-person') . ' ' . $office . ',';
            array_push($date, $office);
        }

        if ($comment !== 0) {
            array_push($date, $comment);
        }

        $officehours = implode(' ', $date);

        return $officehours;
    }

    /**
     * Liefert die gespeicherten Sprechzeiten als Liste formatierter Texte.
     *
     * @param int $id ID des Kontakts.
     * @return array
     */
    private static function get_officehours($id) {
        $person_officehours = get_post_meta($id, 'fau_person_hoursAvailable_group', true);
        $officehours = array();
        if (!empty($person_officehours)) {
            foreach ($person_officehours as $num => $num_val) {
                $repeat = isset($person_officehours[$num]['repeat']) ? $person_officehours[$num]['repeat'] : 0;
                $repeat_submode = isset($person_officehours[$num]['repeat_submode']) ? $person_officehours[$num]['repeat_submode'] : 0;
                $starttime = isset($person_officehours[$num]['starttime']) ? $person_officehours[$num]['starttime'] : 0;
                $endtime = isset($person_officehours[$num]['endtime']) ? $person_officehours[$num]['endtime'] : 0;
                $office = isset($person_officehours[$num]['office']) ? $person_officehours[$num]['office'] : 0;
                $comment = isset($person_officehours[$num]['comment']) ? $person_officehours[$num]['comment'] : 0;
                $officehours[] = self::officehours_repeat($repeat, $repeat_submode, $starttime, $endtime, $office, $comment);
            }
        }
        return $officehours;
    }

    //gibt die lokal gespeicherten Werte der Person zurück,
    //Übergabewerte: ID der Person, (frühere UnivIS-ID, wird nicht mehr ausgewertet),
    //(früherer Default-Schalter, wird nicht mehr ausgewertet),
    //$ignore_connection=1 wenn die verknüpften Kontakte einer Person ignoriert werden sollen (z.B. wenn die Person selbst schon eine verknüpfte Kontaktperson ist)
    public static function get_fields($id, $univis_id, $defaults, $ignore_connection = 0, $setfields = false) {
        // Die Synchronisation mit UnivIS ist beendet. Es werden nur noch die lokal
        // gespeicherten Werte gelesen. $univis_id, $defaults und $setfields bleiben
        // aus Kompatibilität in der Signatur erhalten und werden nicht mehr ausgewertet.
        $connections = [];
        $fields = array();

        // Einfache Textfelder, in der Reihenfolge der bisherigen Ausgabe.
        $fields_text = array(
            'department',
            'honorificPrefix',
            'honorificSuffix',
            'givenName',
            'familyName',
            'jobTitle',
        );
        // Kontaktfelder; Telefonnummern werden für die Anzeige vereinheitlicht.
        $fields_location = array(
            'telephone',
            'mobilePhone',
            'pgp',
            'faxNumber',
            'email',
            'url',
            'streetAddress',
            'addressLocality',
            'workLocation',
        );
        $fields_phone = array(
            'telephone',
            'mobilePhone',
            'faxNumber',
        );
        $fields_fauperson = array(
            'contactPoint',
            'typ',
            'alternateName',
            'addressCountry',
            'link',
            'hoursAvailable_text',
            'hoursAvailable',
            'description',
            'small_description',
        );
        $fields_connection = array( // hier alle Felder ergänzen, die für die Anzeige der verknüpften Kontakte benötigt werden
            'connection_text' => '',
            'connection_only' => '',
            'connection_options' => array(),
            'connection_honorificPrefix' => 'honorificPrefix',
            'connection_givenName' => 'givenName',
            'connection_familyName' => 'familyName',
            'connection_honorificSuffix' => 'honorificSuffix',
            'connection_alternateName' => 'alternateName',
            'connection_streetAddress' => 'streetAddress',
            'connection_postalCode' => 'postalCode',
            'connection_addressLocality' => 'addressLocality',
            'connection_addressCountry' => 'addressCountry',
            'connection_workLocation' => 'workLocation',
            'connection_telephone' => 'telephone',
            'connection_mobilePhone' => 'mobilePhone',
            'connection_faxNumber' => 'faxNumber',
            'connection_email' => 'email',
            'connection_hoursAvailable' => 'hoursAvailable',
            'connection_hoursAvailable_group' => 'hoursAvailable_group',
            'connection_nr' => 'nr',
            'connection_link' => 'link',
        );
        foreach ($fields_text as $key) {
            $fields[$key] = get_post_meta($id, 'fau_person_' . $key, true);
        }

        foreach ($fields_location as $key) {
            if (in_array($key, $fields_phone, true)) {
                $fields[$key] = self::get_formatted_phone_number($id, $key);
            } else {
                $fields[$key] = get_post_meta($id, 'fau_person_' . $key, true);
            }
        }

        $fields['hoursAvailable_group'] = self::get_officehours($id);
        $fields['worksFor'] = get_post_meta($id, 'fau_person_worksFor', true);

        foreach ($fields_fauperson as $key) {
            $fields[$key] = get_post_meta($id, 'fau_person_' . $key, true);
        }

        $SocialMedia = Schema::get_SocialMediaList();
        foreach ($SocialMedia as $key => $value) {
            $datakey = $key . "_url";
            $fields[$datakey] = get_post_meta($id, 'fau_person_' . $datakey, true);
        }

        $fields['postalCode'] = get_post_meta($id, 'fau_person_postalCode', true);

        if (!$ignore_connection) {
            $connections = get_post_meta($id, 'fau_person_connection_id', true);
        }

        if (!empty($connections)) {
            $connection = array();
            $connection_fields = [];
            foreach ($connections as $ckey => $cvalue) {
                // Nicht veröffentlichte verknüpfte Kontakte nicht ausgeben.
                if (!self::is_published_contact($cvalue)) {
                    continue;
                }
                $connection_fields[$ckey] = self::get_fields($cvalue, get_post_meta($cvalue, 'fau_person_univis_id', true), 0, 1);
                $connection_fields[$ckey]['nr'] = $cvalue;
            }
            foreach ($connection_fields as $key => $value) {
                foreach ($fields_connection as $fckey => $fcvalue) {
                    if ($fckey == 'connection_text' || $fckey == 'connection_only' || $fckey == 'connection_options') {
                        $value = get_post_meta($id, 'fau_person_' . $fckey, true);
                        $fields[$fckey] = $value;
                    } else {
                        $value = $connection_fields[$key][$fcvalue];
                        $connection[$key][$fcvalue] = $value;
                    }
                }
            }
            $fields['connections'] = $connection;
        }

        return $fields;
    }

    public static function get_default_display($format = '')  {
        $display = '';
        switch ($format) {
            case 'name':
                $display = 'titel, familyName, givenName, name, suffix, permalink, url, link';
                break;
            case 'shortlist':
                $display = 'titel, familyName, givenName, name, mail, telefon, suffix, permalink, url, link';
                break;
            case 'plain':
                $display = 'titel, familyName, givenName, name';
                break;
            case 'full':
            case 'compactindex':
            case 'kompakt':
                $display = 'titel, familyName, givenName, name, suffix, position, telefon, mobilePhone, email,  socialmedia, adresse, bild, permalink, url, border, border, link';
                break;
            case 'page':
                $display = '_all';
                break;
            case 'listentry':
            case 'liste':
                $display = 'titel, familyName, givenName, name, suffix, description, permalink, url, link';
                break;
            case 'sidebar':
                $display = '';
                $sitebaropts = self::map_old_keys(self::get_viewsettings('sidebar'));
                if (isset($sitebaropts)) {
                    foreach ($sitebaropts as $key => $value) {
                        if (!empty($value)) {
                            if (!empty($display)) {
                                $display .= ", ";
                            }
                            $display .= $key;
                        }
                    }
                }
                if (empty(trim($display))) {
                    $display = 'titel, familyName, givenName, name, suffix, workLocation, worksFor, jobTitle, telefon, mobilePhone, email, socialmedia, fax, url, adresse, bild, permalink, url, sprechzeiten, ansprechpartner, description';
                }
                break;
            case 'table':
                $display = 'titel, familyName, givenName, name, suffix, telefon, email, permalink, url, link';
                break;
            case 'card':
                $display = 'titel, familyName, givenName, name, suffix, bild, position, permalink, socialmedia';
                break;
            default:
                $display = 'titel, familyName, givenName, name, suffix, worksFor, department, jobTitle, telefon, email, permalink, border, ansprechpartner';
        }
        return $display;
    }

    public static function get_display_field($format = '', $show = '', $hide = '')  {
        $display = self::get_default_display($format);
        $showfields = self::parse_liste($display, true);

        if ((isset($show)) && (!empty($show))) {
            $showfields = self::parse_liste($show, true, $showfields);
        }
        if ((isset($hide)) && (!empty($hide))) {
            $showfields = self::parse_liste($hide, false, $showfields);
        }

        $showfields = self::map_old_keys($showfields);
        if (!empty($format)) {
            $showfields['format'] = $format;
        }
        return $showfields;
    }

    public static function map_old_keys($liste) {
        $newlist = array();
        foreach ($liste as $key => $value) {
            switch ($key) {
                case 'kurzbeschreibung':
                case 'kurzauszug':
                case 'excerpt':
                    $newlist['description'] = $liste[$key];
                    break;
                case 'organisation':
                case 'institution':
                    $newlist['worksFor'] = $liste[$key];
                    break;
                case 'abteilung':
                    $newlist['department'] = $liste[$key];
                    break;
                case 'position':
                    $newlist['jobTitle'] = $liste[$key];
                    break;
                case 'bild':
                    $newlist['bild'] = $liste[$key];
                    $newlist['showthumb'] = $liste[$key];
                    break;
                case 'compactindex':
                    $newlist['kompakt'] = $liste[$key];
                    break;
                case 'mail':
                    $newlist['email'] = $liste[$key];
                    break;
                case 'fax':
                    $newlist['faxNumber'] = $liste[$key];
                    break;
                case 'telefon':
                    $newlist['telephone'] = $liste[$key];
                    break;
                case 'fax':
                    $newlist['faxNumber'] = $liste[$key];
                    break;
                case 'mobil':
                    $newlist['mobilePhone'] = $liste[$key];
                    break;
                case 'webseite':
                    $newlist['url'] = $liste[$key];
                    break;
                case 'mehrlink':
                    $newlist['link'] = $liste[$key];
                    break;
                case 'suffix':
                    $newlist['honorificSuffix'] = $liste[$key];
                    break;
                case 'title':
                case 'titel':
                case 'prefix':
                    $newlist['honorificPrefix'] = $liste[$key];
                    break;
                case 'sprechzeiten':
                    $newlist['hoursAvailable'] = $liste[$key];
                    $newlist['sprechzeiten'] = $liste[$key];
                    break;
                case 'ansprechpartner':
                    $newlist['ansprechpartner'] = $liste[$key];
                    break;
                case 'rahmen':
                    $newlist['border'] = $liste[$key];
                    break;
                case 'raum':
                case 'room':
                    $newlist['workLocation'] = $liste[$key];
                    break;

                default:
                    $newlist[$key] = $liste[$key];
            }
        }
        return $newlist;
    }

    public static function parse_liste($liste = '', $resbool = true, $showarray = array()) {
        if (!empty($liste)) {
            $showvals = explode(',', $liste);
            foreach ($showvals as $value) {
                $key = esc_attr(trim($value));
                if (!empty($key)) {
                    $showarray[$key] = $resbool;
                }
            }
        }
        return $showarray;
    }
}
