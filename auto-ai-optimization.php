<?php
/**
 * Plugin Name: Auto AI Optimization
 * Plugin URI:  https://github.com/kaankosei/auto-ai-optimization
 * Description: Generates a fully spec-compliant /llms.txt file and provides automatic .md markdown endpoints for all posts and pages to optimize content for AI language models.
 * Version:     1.1.0
 * Author:      Kaan KOSE (@kaankosei)
 * Author URI:  https://github.com/kaankosei/auto-ai-optimization
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: auto-ai-optimization
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'AUTO_AI_OPT_VERSION', '1.1.0' );
define( 'AUTO_AI_OPT_PLUGIN_FILE', __FILE__ );
define( 'AUTO_AI_OPT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AUTO_AI_OPT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AUTO_AI_OPT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoload classes
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-cache.php';
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-markdown-generator.php';
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-content.php';
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-endpoint.php';
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-admin.php';
require_once AUTO_AI_OPT_PLUGIN_DIR . 'includes/class-auto-ai-generator.php';

/**
 * Initialize the plugin.
 */
function auto_ai_opt_init() {
    $generator = Auto_AI_Generator::get_instance();
    $generator->init();
}
add_action( 'plugins_loaded', 'auto_ai_opt_init' );

/**
 * Activation hook — flush rewrite rules.
 */
function auto_ai_opt_activate() {
    // Register the rewrite rule first
    $endpoint = new Auto_AI_Endpoint();
    $endpoint->register_rewrite_rules();

    // Set default options
    $defaults = array(
        'enabled'            => 1,
        'md_endpoints_enabled'=> 1,
        'md_excerpts'        => 1,
        'description'        => '',
        'post_types'         => array( 'post', 'page' ),
        'posts_per_section'  => 30,
        'optional_threshold' => 90, // days
        'cache_duration'     => 3600, // 1 hour
        'include_tags'       => 1,
        'include_categories' => 1,
        'md_links'           => 1,
    );

    if ( ! get_option( 'auto_ai_opt_settings' ) ) {
        add_option( 'auto_ai_opt_settings', $defaults );
    }

    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'auto_ai_opt_activate' );

/**
 * Deactivation hook — flush rewrite rules.
 */
function auto_ai_opt_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'auto_ai_opt_deactivate' );

/**
 * Uninstall cleanup.
 */
function auto_ai_opt_uninstall() {
    delete_option( 'auto_ai_opt_settings' );
    delete_transient( 'auto_ai_opt_output' );
}
register_uninstall_hook( __FILE__, 'auto_ai_opt_uninstall' );
