<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Cache {
    const TRANSIENT_KEY_LLMS = 'auto_ai_opt_llms_txt';
    const TRANSIENT_PREFIX_MD = 'auto_ai_opt_md_';

    public static function get_llms_txt() {
        return get_transient( self::TRANSIENT_KEY_LLMS );
    }

    public static function set_llms_txt( $output ) {
        $settings = get_option( 'auto_ai_opt_settings', array() );
        $duration = isset( $settings['cache_duration'] ) ? absint( $settings['cache_duration'] ) : 3600;
        return set_transient( self::TRANSIENT_KEY_LLMS, $output, $duration );
    }

    public static function get_md( $post_id ) {
        return get_transient( self::TRANSIENT_PREFIX_MD . $post_id );
    }

    public static function set_md( $post_id, $output ) {
        $settings = get_option( 'auto_ai_opt_settings', array() );
        $duration = isset( $settings['cache_duration'] ) ? absint( $settings['cache_duration'] ) : 3600;
        return set_transient( self::TRANSIENT_PREFIX_MD . $post_id, $output, $duration );
    }

    public static function invalidate_all() {
        delete_transient( self::TRANSIENT_KEY_LLMS );
        global $wpdb;
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_auto_ai_opt_md_%' OR option_name LIKE '_transient_timeout_auto_ai_opt_md_%'" );
    }

    public static function invalidate_post( $post_id ) {
        delete_transient( self::TRANSIENT_KEY_LLMS ); // llms.txt always invalidates on any post change
        delete_transient( self::TRANSIENT_PREFIX_MD . $post_id ); // invalidate specific post md
    }

    public static function register_invalidation_hooks() {
        add_action( 'save_post', array( __CLASS__, 'invalidate_post' ) );
        add_action( 'delete_post', array( __CLASS__, 'invalidate_post' ) );
        add_action( 'trashed_post', array( __CLASS__, 'invalidate_post' ) );
        add_action( 'untrashed_post', array( __CLASS__, 'invalidate_post' ) );
        
        add_action( 'created_term', array( __CLASS__, 'invalidate_all' ) );
        add_action( 'edited_term', array( __CLASS__, 'invalidate_all' ) );
        add_action( 'delete_term', array( __CLASS__, 'invalidate_all' ) );
        
        add_action( 'update_option_auto_ai_opt_settings', array( __CLASS__, 'invalidate_all' ) );
        add_action( 'update_option_blogname', array( __CLASS__, 'invalidate_all' ) );
        add_action( 'update_option_blogdescription', array( __CLASS__, 'invalidate_all' ) );
    }
}
