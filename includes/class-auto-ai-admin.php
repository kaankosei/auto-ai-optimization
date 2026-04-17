<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Admin {

    public function init() {
        add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_filter( 'plugin_action_links_' . AUTO_AI_OPT_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );

        add_action( 'wp_ajax_auto_ai_opt_preview', array( $this, 'ajax_preview' ) );
        add_action( 'wp_ajax_auto_ai_opt_flush_cache', array( $this, 'ajax_flush_cache' ) );
        add_action( 'wp_ajax_auto_ai_opt_debug_md', array( $this, 'ajax_debug_md' ) );
    }

    public function add_menu_page() {
        add_options_page(
            __( 'Auto AI Optimization', 'auto-ai-optimization' ),
            __( 'Auto AI Opt', 'auto-ai-optimization' ),
            'manage_options',
            'auto-ai-optimization',
            array( $this, 'render_admin_page' )
        );
    }

    public function register_settings() {
        register_setting( 'auto_ai_opt_settings_group', 'auto_ai_opt_settings', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_settings' ),
        ));
    }

    public function sanitize_settings( $input ) {
        $sanitized = array();
        $sanitized['enabled']               = ! empty( $input['enabled'] ) ? 1 : 0;
        $sanitized['md_endpoints_enabled']  = ! empty( $input['md_endpoints_enabled'] ) ? 1 : 0;
        $sanitized['md_excerpts']           = ! empty( $input['md_excerpts'] ) ? 1 : 0;
        $sanitized['description']           = sanitize_textarea_field( $input['description'] ?? '' );
        $sanitized['post_types']            = isset( $input['post_types'] ) && is_array( $input['post_types'] )
            ? array_map( 'sanitize_key', $input['post_types'] )
            : array( 'post', 'page' );
        $sanitized['posts_per_section']     = absint( $input['posts_per_section'] ?? 30 );
        $sanitized['posts_per_section']     = max( 5, min( 100, $sanitized['posts_per_section'] ) );
        $sanitized['optional_threshold']    = absint( $input['optional_threshold'] ?? 90 );
        $sanitized['optional_threshold']    = max( 7, min( 365, $sanitized['optional_threshold'] ) );
        $sanitized['cache_duration']        = absint( $input['cache_duration'] ?? 3600 );
        $sanitized['cache_duration']        = max( 300, min( 86400, $sanitized['cache_duration'] ) );
        $sanitized['include_tags']          = ! empty( $input['include_tags'] ) ? 1 : 0;
        $sanitized['include_categories']    = ! empty( $input['include_categories'] ) ? 1 : 0;
        $sanitized['md_links']              = ! empty( $input['md_links'] ) ? 1 : 0;

        Auto_AI_Cache::invalidate_all();
        // Since rewrite rules depend on endpoints being enabled/disabled, we flush them.
        flush_rewrite_rules();

        return $sanitized;
    }

    public function enqueue_assets( $hook ) {
        if ( 'settings_page_auto-ai-optimization' !== $hook ) return;

        wp_enqueue_style(
            'auto-ai-opt-admin',
            AUTO_AI_OPT_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            AUTO_AI_OPT_VERSION
        );
        wp_enqueue_script(
            'auto-ai-opt-admin',
            AUTO_AI_OPT_PLUGIN_URL . 'admin/js/admin-script.js',
            array( 'jquery' ),
            AUTO_AI_OPT_VERSION,
            true
        );
        wp_localize_script( 'auto-ai-opt-admin', 'autoAiOptAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'auto_ai_opt_admin_nonce' ),
        ));
    }

    public function add_settings_link( $links ) {
        $url  = admin_url( 'options-general.php?page=auto-ai-optimization' );
        $link = '<a href="' . esc_url( $url ) . '">' . __( 'Settings', 'auto-ai-optimization' ) . '</a>';
        array_unshift( $links, $link );
        return $links;
    }

    public function ajax_preview() {
        check_ajax_referer( 'auto_ai_opt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $content = new Auto_AI_Content();
        $output  = $content->generate();

        wp_send_json_success( array( 'output' => $output ) );
    }

    public function ajax_flush_cache() {
        check_ajax_referer( 'auto_ai_opt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        Auto_AI_Cache::invalidate_all();
        wp_send_json_success( array( 'message' => 'Cache flushed successfully.' ) );
    }

    public function ajax_debug_md() {
        check_ajax_referer( 'auto_ai_opt_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        if ( ! $post_id ) {
            wp_send_json_error( 'Invalid Post ID' );
        }

        $post = get_post( $post_id );
        if ( ! $post || 'publish' !== $post->post_status ) {
            wp_send_json_error( 'Post not found or not published.' );
        }

        $settings = get_option( 'auto_ai_opt_settings', array() );
        $generator = new Auto_AI_Markdown_Generator( $settings );
        $output = $generator->generate_for_post( $post );

        wp_send_json_success( array( 'output' => $output ) );
    }

    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        include AUTO_AI_OPT_PLUGIN_DIR . 'templates/admin-page.php';
    }
}
