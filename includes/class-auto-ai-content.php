<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Auto_AI_Content {
    // This class handles the generation of /llms.txt specifically.
    
    private $settings;

    public function __construct() {
        $this->settings = wp_parse_args( get_option( 'auto_ai_opt_settings', array() ), array(
            'enabled'            => 1,
            'description'        => '',
            'post_types'         => array( 'post', 'page' ),
            'posts_per_section'  => 30,
            'optional_threshold' => 90,
            'include_tags'       => 1,
            'include_categories' => 1,
            'md_links'           => 1,
        ));
    }

    public function generate() {
        $lines = array();

        $title = sanitize_text_field( get_bloginfo( 'name' ) );
        $lines[] = '# ' . $title;
        $lines[] = '';

        $desc = $this->get_description();
        $lines[] = '> ' . $desc;
        $lines[] = '';

        $intro = $this->build_intro_paragraph();
        if ( $intro ) {
            $lines[] = $intro;
            $lines[] = '';
        }

        $sections = $this->build_sections();
        $optional = $this->build_optional_section();

        foreach ( $sections as $section_name => $items ) {
            if ( empty( $items ) ) continue;
            $lines[] = '## ' . $section_name;
            $lines[] = '';
            foreach ( $items as $item ) {
                $lines[] = '- ' . $this->format_link( $item );
            }
            $lines[] = '';
        }

        if ( ! empty( $optional ) ) {
            $lines[] = '## Optional';
            $lines[] = '';
            foreach ( $optional as $item ) {
                $lines[] = '- ' . $this->format_link( $item );
            }
            $lines[] = '';
        }

        return implode( "\n", $lines );
    }

    private function get_description() {
        $custom = isset( $this->settings['description'] ) ? trim( $this->settings['description'] ) : '';
        if ( $custom ) {
            return sanitize_text_field( $custom );
        }
        $desc = get_bloginfo( 'description' );
        return $desc ? sanitize_text_field( $desc ) : sanitize_text_field( get_bloginfo( 'name' ) ) . ' — A WordPress site.';
    }

    private function build_intro_paragraph() {
        $site_url = esc_url( home_url( '/' ) );
        $name     = sanitize_text_field( get_bloginfo( 'name' ) );
        $count    = wp_count_posts( 'post' );
        $pub      = isset( $count->publish ) ? (int) $count->publish : 0;

        if ( $pub > 0 ) {
            return "This file provides an overview of {$name} ({$site_url}) content for LLM consumption. The site contains {$pub} published posts across multiple topics.";
        }
        return "This file provides an overview of {$name} ({$site_url}) content for LLM consumption.";
    }

    private function build_sections() {
        $sections = array();
        $post_types = (array) $this->settings['post_types'];
        $limit = absint( $this->settings['posts_per_section'] );
        $threshold_days = absint( $this->settings['optional_threshold'] );
        $threshold_date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$threshold_days} days" ) );

        if ( in_array( 'page', $post_types, true ) ) {
            $pages = $this->get_posts_of_type( 'page', $limit, $threshold_date, 'recent' );
            if ( ! empty( $pages ) ) {
                $sections['Pages'] = $pages;
            }
        }

        if ( in_array( 'post', $post_types, true ) && $this->settings['include_categories'] ) {
            $cat_sections = $this->build_category_sections( $limit, $threshold_date );
            $sections = array_merge( $sections, $cat_sections );

            $uncategorized = $this->get_uncategorized_posts( $limit, $threshold_date, array_keys( $cat_sections ) );
            if ( ! empty( $uncategorized ) ) {
                $sections['Blog Posts'] = $uncategorized;
            }
        } elseif ( in_array( 'post', $post_types, true ) ) {
            $posts = $this->get_posts_of_type( 'post', $limit, $threshold_date, 'recent' );
            if ( ! empty( $posts ) ) {
                $sections['Blog Posts'] = $posts;
            }
        }

        foreach ( $post_types as $pt ) {
            if ( in_array( $pt, array( 'post', 'page' ), true ) ) continue;
            $pt_obj = get_post_type_object( $pt );
            if ( ! $pt_obj ) continue;
            $label = $pt_obj->labels->name;
            $items = $this->get_posts_of_type( $pt, $limit, $threshold_date, 'recent' );
            if ( ! empty( $items ) ) {
                $sections[ $this->humanize_section_name( $label ) ] = $items;
            }
        }

        return $sections;
    }

    private function build_category_sections( $limit, $threshold_date ) {
        $sections = array();
        $categories = get_categories( array(
            'hide_empty' => true,
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => 15,
            'exclude'    => array( 1 ),
        ));

        foreach ( $categories as $cat ) {
            $posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'category'       => $cat->term_id,
                'posts_per_page' => min( $limit, 20 ),
                'date_query'     => array(
                    array( 'after' => $threshold_date ),
                ),
                'orderby'        => 'date',
                'order'          => 'DESC',
            ));

            if ( empty( $posts ) ) continue;

            $items = array();
            foreach ( $posts as $p ) {
                $items[] = $this->post_to_item( $p );
            }

            $section_name = $this->humanize_section_name( $cat->name );
            $sections[ $section_name ] = $items;
        }

        return $sections;
    }

    private function get_uncategorized_posts( $limit, $threshold_date, $used_category_names ) {
        $exclude_cat_ids = array();
        $cats = get_categories( array( 'hide_empty' => true ) );
        foreach ( $cats as $c ) {
            $human = $this->humanize_section_name( $c->name );
            if ( in_array( $human, $used_category_names, true ) ) {
                $exclude_cat_ids[] = $c->term_id;
            }
        }

        $args = array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'date_query'     => array( array( 'after' => $threshold_date ) ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( ! empty( $exclude_cat_ids ) ) {
            $args['category__not_in'] = $exclude_cat_ids;
        }

        $posts = get_posts( $args );
        $items = array();
        foreach ( $posts as $p ) {
            $items[] = $this->post_to_item( $p );
        }
        return $items;
    }

    private function get_posts_of_type( $type, $limit, $threshold_date, $order_by = 'recent' ) {
        $args = array(
            'post_type'      => $type,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( $type !== 'page' ) {
            $args['date_query'] = array( array( 'after' => $threshold_date ) );
        }

        $posts = get_posts( $args );
        $items = array();
        foreach ( $posts as $p ) {
            $items[] = $this->post_to_item( $p );
        }
        return $items;
    }

    private function build_optional_section() {
        $post_types = (array) $this->settings['post_types'];
        $threshold_days = absint( $this->settings['optional_threshold'] );
        $threshold_date = gmdate( 'Y-m-d H:i:s', strtotime( "-{$threshold_days} days" ) );
        $items = array();

        foreach ( $post_types as $pt ) {
            $posts = get_posts( array(
                'post_type'      => $pt,
                'post_status'    => 'publish',
                'posts_per_page' => 10,
                'date_query'     => array(
                    array( 'before' => $threshold_date ),
                ),
                'orderby'        => 'date',
                'order'          => 'DESC',
            ));
            foreach ( $posts as $p ) {
                $items[] = $this->post_to_item( $p );
            }
        }

        if ( $this->settings['include_tags'] ) {
            $tags = get_tags( array(
                'hide_empty' => true,
                'orderby'    => 'count',
                'order'      => 'DESC',
                'number'     => 10,
            ));
            foreach ( $tags as $tag ) {
                $items[] = array(
                    'title'       => $tag->name . ' Archive',
                    'url'         => get_tag_link( $tag->term_id ),
                    'description' => "Posts tagged with {$tag->name} ({$tag->count} posts)",
                );
            }
        }

        return $items;
    }

    private function post_to_item( $post ) {
        $title = sanitize_text_field( get_the_title( $post ) );
        if ( empty( $title ) ) {
            $title = 'Untitled Post #' . $post->ID;
        }

        $url = get_permalink( $post );
        if ( $this->settings['md_links'] ) {
            $url = $this->to_md_url( $url );
        }

        $desc = $this->extract_description( $post );

        return array(
            'title'       => $title,
            'url'         => $url,
            'description' => $desc,
        );
    }

    private function extract_description( $post ) {
        if ( has_excerpt( $post ) ) {
            $excerpt = wp_strip_all_tags( get_the_excerpt( $post ) );
            return sanitize_text_field( wp_trim_words( $excerpt, 15, '...' ) );
        }

        $content = wp_strip_all_tags( $post->post_content );
        if ( $content ) {
            return sanitize_text_field( wp_trim_words( $content, 15, '...' ) );
        }

        $pt_obj = get_post_type_object( $post->post_type );
        $label  = $pt_obj ? $pt_obj->labels->singular_name : 'Content';
        return "A {$label} on this site";
    }

    private function to_md_url( $url ) {
        $url = untrailingslashit( $url );
        if ( substr( $url, -3 ) !== '.md' ) {
            $url .= '.md';
        }
        return $url;
    }

    private function format_link( $item ) {
        $title = str_replace( array( '[', ']' ), array( '(', ')' ), $item['title'] );
        $url   = esc_url( $item['url'] );
        $desc  = sanitize_text_field( $item['description'] );
        return "[{$title}]({$url}): {$desc}";
    }

    private function humanize_section_name( $name ) {
        $name = sanitize_text_field( $name );
        $name = ucwords( str_replace( array( '-', '_' ), ' ', $name ) );

        $mappings = array(
            'Docs'          => 'Documentation',
            'Doc'           => 'Documentation',
            'Faq'           => 'FAQ',
            'Faqs'          => 'FAQ',
            'Api'           => 'API Reference',
            'Apis'          => 'API Reference',
            'How To'        => 'Guides',
            'Howto'         => 'Guides',
            'Tutorials'     => 'Guides',
            'Tutorial'      => 'Guides',
        );

        return isset( $mappings[ $name ] ) ? $mappings[ $name ] : $name;
    }
}
