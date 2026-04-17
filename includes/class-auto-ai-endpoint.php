<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Endpoint {

    public function init() {
        add_action( 'init', array( $this, 'register_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_request' ), 1 ); // Priority 1 to catch early
    }

    public function register_rewrite_rules() {
        // Rule for /llms.txt
        add_rewrite_rule(
            '^llms\.txt$',
            'index.php?auto_ai_endpoint=llmstxt',
            'top'
        );

        // Rule for any .md file
        // It matches paths ending with .md and maps them to a query var.
        add_rewrite_rule(
            '^(.+?)\.md/?$',
            'index.php?auto_ai_endpoint=markdown&auto_ai_path=$matches[1]',
            'top'
        );
    }

    public function register_query_vars( $vars ) {
        $vars[] = 'auto_ai_endpoint';
        $vars[] = 'auto_ai_path';
        return $vars;
    }

    public function handle_request() {
        $endpoint = get_query_var( 'auto_ai_endpoint' );
        
        if ( ! $endpoint ) {
            return;
        }

        $settings = get_option( 'auto_ai_opt_settings', array() );

        if ( 'llmstxt' === $endpoint ) {
            $this->serve_llms_txt( $settings );
        } elseif ( 'markdown' === $endpoint ) {
            $this->serve_markdown( $settings );
        }
    }

    private function serve_llms_txt( $settings ) {
        if ( isset( $settings['enabled'] ) && ! $settings['enabled'] ) {
            status_header( 404 );
            nocache_headers();
            echo '# Not Found' . "\n\n" . '> The llms.txt endpoint is currently disabled.';
            exit;
        }

        $output = Auto_AI_Cache::get_llms_txt();

        if ( false === $output ) {
            $content = new Auto_AI_Content();
            $output  = $content->generate();
            Auto_AI_Cache::set_llms_txt( $output );
        }

        status_header( 200 );
        nocache_headers();
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        header( 'X-LLMs-Txt-Version: ' . AUTO_AI_OPT_VERSION );

        echo $output;
        exit;
    }

    private function serve_markdown( $settings ) {
        if ( isset( $settings['md_endpoints_enabled'] ) && ! $settings['md_endpoints_enabled'] ) {
            status_header( 404 );
            nocache_headers();
            echo '# Not Found' . "\n\n" . '> The markdown endpoints are currently disabled.';
            exit;
        }

        $path = get_query_var( 'auto_ai_path' );
        if ( ! $path ) {
            global $wp_query;
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
            return;
        }

        // Try to find the post or page by path
        $post = get_page_by_path( $path, OBJECT, get_post_types( array( 'public' => true ) ) );

        if ( ! $post || 'publish' !== $post->post_status ) {
            global $wp_query;
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
            return;
        }

        // Generate markdown
        $output = Auto_AI_Cache::get_md( $post->ID );

        if ( false === $output ) {
            $generator = new Auto_AI_Markdown_Generator( $settings );
            $output    = $generator->generate_for_post( $post );
            Auto_AI_Cache::set_md( $post->ID, $output );
        }

        status_header( 200 );
        nocache_headers();
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        header( 'X-MD-Version: ' . AUTO_AI_OPT_VERSION );

        echo $output;
        exit;
    }
}
