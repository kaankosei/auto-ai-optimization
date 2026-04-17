<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Generator {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    public function init() {
        require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-i18n.php';
        $i18n = new Auto_AI_i18n();
        $i18n->init();

        Auto_AI_Cache::register_invalidation_hooks();

        $endpoint = new Auto_AI_Endpoint();
        $endpoint->init();

        if ( is_admin() ) {
            $admin = new Auto_AI_Admin();
            $admin->init();
        }
    }
}
