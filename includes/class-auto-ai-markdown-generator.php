<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Markdown_Generator {

    private $settings;

    public function __construct( $settings ) {
        $this->settings = $settings;
    }

    public function generate_for_post( $post ) {
        $lines = array();

        // 1. Title
        $title = sanitize_text_field( get_the_title( $post ) );
        if ( empty( $title ) ) {
            $title = 'Untitled';
        }
        $lines[] = '# ' . $title;
        $lines[] = '';

        // 2. Excerpt (Optional)
        if ( ! empty( $this->settings['md_excerpts'] ) ) {
            $excerpt = '';
            if ( has_excerpt( $post ) ) {
                $excerpt = get_the_excerpt( $post );
            } else {
                $excerpt = wp_trim_words( $post->post_content, 30, '...' );
            }
            $excerpt = wp_strip_all_tags( $excerpt );
            if ( ! empty( $excerpt ) ) {
                $lines[] = '> ' . $excerpt;
                $lines[] = '';
            }
        }

        // 3. Content
        // Apply the_content to execute blocks, but avoid some shortcodes if possible.
        // To be safe, we temporarily remove shortcodes that might inject heavy HTML (like galleries) 
        // or just rely on strip tags later. Using apply_filters is standard.
        $content = apply_filters( 'the_content', $post->post_content );
        $content = str_replace( ']]>', ']]&gt;', $content );

        // Strip scripts and styles first
        $content = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $content );

        // Convert common blocks/tags to markdown structure
        
        // Headers
        $content = preg_replace_callback( '/<h([1-6])[^>]*>(.*?)<\/h\1>/is', function( $matches ) {
            $level = intval( $matches[1] );
            $text = wp_strip_all_tags( $matches[2] );
            return "\n\n" . str_repeat( '#', $level ) . ' ' . trim( $text ) . "\n\n";
        }, $content );

        // Lists (ul/ol and li)
        // Convert li first
        $content = preg_replace( '/<li[^>]*>(.*?)<\/li>/is', "\n- $1", $content );
        $content = preg_replace( '/<\/?(ul|ol)[^>]*>/i', "\n", $content );

        // Links
        $content = preg_replace_callback( '/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', function( $matches ) {
            $url = $matches[1];
            $text = wp_strip_all_tags( $matches[2] );
            if ( empty( trim( $text ) ) ) return '';
            return "[$text]($url)";
        }, $content );

        // Strong/Bold and Em/Italic
        $content = preg_replace( '/<(strong|b)[^>]*>(.*?)<\/\1>/is', '**$2**', $content );
        $content = preg_replace( '/<(em|i)[^>]*>(.*?)<\/\1>/is', '*$2*', $content );

        // Code blocks
        $content = preg_replace( '/<pre[^>]*><code[^>]*>(.*?)<\/code><\/pre>/is', "\n```\n$1\n```\n", $content );
        $content = preg_replace( '/<code[^>]*>(.*?)<\/code>/is', '`$1`', $content );

        // Paragraphs and breaks
        $content = preg_replace( '/<p[^>]*>/i', "\n\n", $content );
        $content = preg_replace( '/<\/p>/i', "\n\n", $content );
        $content = preg_replace( '/<br\s*\/?>/i', "\n", $content );

        // Blockquotes
        $content = preg_replace_callback( '/<blockquote[^>]*>(.*?)<\/blockquote>/is', function( $matches ) {
            $text = wp_strip_all_tags( $matches[1] );
            $lines = explode( "\n", trim( $text ) );
            $quoted = array_map( function($line) { return '> ' . $line; }, $lines );
            return "\n\n" . implode( "\n", $quoted ) . "\n\n";
        }, $content );

        // Finally, strip any remaining HTML tags (like divs, spans, etc.)
        $content = wp_strip_all_tags( $content );

        // Cleanup extra whitespace and empty lines
        $content = html_entity_decode( $content, ENT_QUOTES, 'UTF-8' );
        $content = preg_replace( "/\n\s+\n/", "\n\n", $content );
        $content = preg_replace( "/\n{3,}/", "\n\n", $content );
        
        $lines[] = trim( $content );
        $lines[] = '';

        // 4. Footer
        $lines[] = '---';
        $lines[] = 'Source: ' . esc_url( get_permalink( $post ) );

        return implode( "\n", $lines );
    }
}
