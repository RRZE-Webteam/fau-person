<?php


namespace FAU_Person\Templates;
use FAU_Person\Config;

defined('ABSPATH') || exit;

/**
 * Define Templates
 */
class Templates
{

    protected $pluginFile;
    private $settings = '';

    public function __construct($pluginFile, $settings)
    {
        $this->pluginFile = $pluginFile;
        $this->settings = $settings;
    }


    /**
     * Prüft, ob eines der FAU-Themes aktiv ist (Liste 'fauthemes' in Config).
     *
     * @return bool
     */
    public static function isFAUTheme() {
        $themelist = Config::get('fauthemes', []);
        $activeTheme = wp_get_theme()->get('Name');
        return in_array($activeTheme, (array) $themelist, true);
    }

    public function onLoaded()
    {
        add_filter('single_template', array($this, 'include_single_template'));
        add_filter('archive_template', array($this, 'include_archive_template'));
    }


    public function include_single_template($template_path)
    {
        global $post;
        if ($post->post_type == 'person') {
            //if (is_single()) {
            // checks if the file exists in the theme first,
            // otherwise serve the file from the plugin
            if ($theme_file = locate_template(array('single-person.php'))) {
                $template_path = $theme_file;
            }
            else {
                if (self::isFAUTheme()) {
                    $template_path = dirname($this->pluginFile) . '/includes/Templates/single-person-fau-theme.php';
                }
                else {
                    $template_path = dirname($this->pluginFile) . '/includes/Templates/single-person.php';
                }
            }
        //}
        }
        return $template_path;
    }

    public function include_archive_template($template_path)
    {
        global $post;

        if (empty($post)){
            return $template_path;
        }

        if ($post->post_type == 'person') {
            //if (is_single()) {
            // checks if the file exists in the theme first,
            // otherwise serve the file from the plugin
            if ($theme_file = locate_template(array('archive-person.php'))) {
                $template_path = $theme_file;
            }
            else {

                if (self::isFAUTheme()) {
                    $template_path = dirname($this->pluginFile) . '/includes/Templates/archive-person-fau-theme.php';
                }
                else {
                    $template_path = dirname($this->pluginFile) . '/includes/Templates/archive-person.php';
                }


            }
        //}
        }
        return $template_path;
    }

}