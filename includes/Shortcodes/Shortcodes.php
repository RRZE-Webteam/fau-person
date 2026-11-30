<?php

namespace FAU_Person\Shortcodes;

defined('ABSPATH') || exit;

use FAU_Person\Main;
use FAU_Person\Shortcodes\Kontakt;


/**
 * Laden und definieren der Shortcodes
 */
class Shortcodes {
    protected $pluginFile;
    private $settings = '';
    
     public function __construct($pluginFile, $settings) {
        $this->pluginFile = $pluginFile;
        $this->settings = $settings;
    }

    public function onLoaded() {
    	$kontakt_shortcode = new Kontakt($this->pluginFile,  $this->settings);
    	$kontakt_shortcode->onLoaded();
    }


    public function isGutenberg(){
        $postID = get_the_ID();
        if ($postID && !use_block_editor_for_post($postID)){
            return false;
        }

        return true;        
    }

}

