<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_i18n {
    
    public function init() {
        add_filter( 'gettext', array( $this, 'translate_strings' ), 10, 3 );
    }

    public function translate_strings( $translation, $text, $domain ) {
        if ( 'auto-ai-optimization' !== $domain ) {
            return $translation;
        }
        
        static $translations = null;
        if ( null === $translations ) {
            $locale = determine_locale(); // e.g. tr_TR
            $lang_short = substr( $locale, 0, 2 ); // e.g. tr
            
            $file_full = AUTO_AI_OPT_PLUGIN_DIR . 'languages/' . $locale . '.php';
            $file_short = AUTO_AI_OPT_PLUGIN_DIR . 'languages/' . $lang_short . '.php';
            
            if ( file_exists( $file_full ) ) {
                $translations = include $file_full;
            } elseif ( file_exists( $file_short ) ) {
                $translations = include $file_short;
            } else {
                $translations = array();
            }
        }
        
        return isset( $translations[$text] ) ? $translations[$text] : $translation;
    }
}
