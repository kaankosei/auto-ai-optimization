<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="wrap auto-ai-opt-wrap">
    
    <div class="auto-ai-opt-header">
        <h1><?php esc_html_e( 'Auto AI Optimization', 'auto-ai-optimization' ); ?></h1>
        <p><?php esc_html_e( 'Optimize and configure how your site content is exposed to AI language models via /llms.txt and individual .md page endpoints.', 'auto-ai-optimization' ); ?></p>
    </div>

    <div class="auto-ai-opt-layout">
        
        <div class="auto-ai-opt-main">
            <div class="auto-ai-opt-card">
                <h2><span class="dashicons dashicons-admin-generic"></span> Configuration</h2>
                
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'auto_ai_opt_settings_group' );
                    $settings = wp_parse_args( get_option( 'auto_ai_opt_settings', array() ), array(
                        'enabled'              => 1,
                        'md_endpoints_enabled' => 1,
                        'md_excerpts'          => 1,
                        'description'          => '',
                        'post_types'           => array( 'post', 'page' ),
                        'posts_per_section'    => 30,
                        'optional_threshold'   => 90,
                        'cache_duration'       => 3600,
                        'include_tags'         => 1,
                        'include_categories'   => 1,
                        'md_links'             => 1,
                    ) );
                    ?>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Global Endpoints', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <div class="endpoint-toggles">
                                    <label class="switch-toggle">
                                        <input type="checkbox" name="auto_ai_opt_settings[enabled]" value="1" <?php checked( 1, $settings['enabled'] ); ?>>
                                        <span class="slider"></span>
                                        <span class="toggle-label"><?php esc_html_e( 'Enable /llms.txt', 'auto-ai-optimization' ); ?></span>
                                    </label>
                                    <br><br>
                                    <label class="switch-toggle">
                                        <input type="checkbox" name="auto_ai_opt_settings[md_endpoints_enabled]" value="1" <?php checked( 1, $settings['md_endpoints_enabled'] ); ?>>
                                        <span class="slider"></span>
                                        <span class="toggle-label"><?php esc_html_e( 'Enable /*.md pages', 'auto-ai-optimization' ); ?></span>
                                    </label>
                                </div>
                                <p class="description"><?php esc_html_e( 'Choose which AI standard endpoints to expose.', 'auto-ai-optimization' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Site Description', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <textarea name="auto_ai_opt_settings[description]" rows="3" class="large-text" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>"><?php echo esc_textarea( $settings['description'] ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Appears as the blockquote at the top of the llms.txt file.', 'auto-ai-optimization' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Post Types (llms.txt)', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <div class="checkbox-grid">
                                    <?php
                                    $public_post_types = get_post_types( array( 'public' => true ), 'objects' );
                                    foreach ( $public_post_types as $pt ) {
                                        if ( 'attachment' === $pt->name ) continue;
                                        $checked = in_array( $pt->name, (array) $settings['post_types'], true );
                                        ?>
                                        <label class="custom-checkbox">
                                            <input type="checkbox" name="auto_ai_opt_settings[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( true, $checked ); ?>>
                                            <span class="checkmark"></span>
                                            <?php echo esc_html( $pt->labels->name ); ?>
                                        </label>
                                        <?php
                                    }
                                    ?>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'List Limit', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <input type="number" name="auto_ai_opt_settings[posts_per_section]" value="<?php echo esc_attr( $settings['posts_per_section'] ); ?>" min="5" max="100" class="small-text">
                                <p class="description"><?php esc_html_e( 'Max items per H2 section in llms.txt.', 'auto-ai-optimization' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Optional Threshold (Days)', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <input type="number" name="auto_ai_opt_settings[optional_threshold]" value="<?php echo esc_attr( $settings['optional_threshold'] ); ?>" min="7" max="365" class="small-text">
                                <p class="description"><?php esc_html_e( 'Posts older than this move to the ## Optional block.', 'auto-ai-optimization' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Markdown Features', 'auto-ai-optimization' ); ?></th>
                            <td>
                                <div class="checkbox-list">
                                    <label class="custom-checkbox">
                                        <input type="checkbox" name="auto_ai_opt_settings[md_excerpts]" value="1" <?php checked( 1, $settings['md_excerpts'] ); ?>>
                                        <span class="checkmark"></span>
                                        <?php esc_html_e( 'Include Excerpt as blockquote on individual .md pages', 'auto-ai-optimization' ); ?>
                                    </label>
                                    <label class="custom-checkbox">
                                        <input type="checkbox" name="auto_ai_opt_settings[include_categories]" value="1" <?php checked( 1, $settings['include_categories'] ); ?>>
                                        <span class="checkmark"></span>
                                        <?php esc_html_e( 'Group posts into H2 sections by Category (llms.txt)', 'auto-ai-optimization' ); ?>
                                    </label>
                                    <label class="custom-checkbox">
                                        <input type="checkbox" name="auto_ai_opt_settings[include_tags]" value="1" <?php checked( 1, $settings['include_tags'] ); ?>>
                                        <span class="checkmark"></span>
                                        <?php esc_html_e( 'Include Tag archives in the Optional block (llms.txt)', 'auto-ai-optimization' ); ?>
                                    </label>
                                    <label class="custom-checkbox">
                                        <input type="checkbox" name="auto_ai_opt_settings[md_links]" value="1" <?php checked( 1, $settings['md_links'] ); ?>>
                                        <span class="checkmark"></span>
                                        <?php esc_html_e( 'Append .md to all links in llms.txt', 'auto-ai-optimization' ); ?>
                                    </label>
                                </div>
                            </td>
                        </tr>
                    </table>

                    <div class="submit-wrapper">
                        <?php submit_button( 'Save Configuration', 'primary large' ); ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="auto-ai-opt-sidebar">
            <div class="auto-ai-opt-card highlight-card">
                <h2><span class="dashicons dashicons-external"></span> Endpoints</h2>
                <div class="card-body">
                    <p><strong>Index:</strong></p>
                    <div class="endpoint-url">
                        <code><?php echo esc_url( home_url( '/llms.txt' ) ); ?></code>
                    </div>
                    <p><strong>Any Page/Post:</strong></p>
                    <div class="endpoint-url">
                        <code><?php echo esc_url( home_url( '/your-post-url.md' ) ); ?></code>
                    </div>
                    <div class="action-buttons">
                        <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" class="button button-secondary">
                            View llms.txt
                        </a>
                        <button type="button" id="auto-ai-opt-flush-btn" class="button button-secondary">
                            Flush Cache
                        </button>
                    </div>
                </div>
            </div>

            <div class="auto-ai-opt-card preview-card">
                <h2><span class="dashicons dashicons-visibility"></span> Live Previews</h2>
                <div class="card-body">
                    
                    <!-- Tabs -->
                    <div class="preview-tabs">
                        <button class="tab-link active" data-target="tab-llms">llms.txt</button>
                        <button class="tab-link" data-target="tab-md">Page .md</button>
                    </div>

                    <!-- llms.txt preview -->
                    <div id="tab-llms" class="tab-content active">
                        <p>Generate preview for /llms.txt</p>
                        <button type="button" id="auto-ai-opt-preview-btn" class="button button-primary action-btn">
                            Generate llms.txt Preview
                        </button>
                    </div>

                    <!-- markdown preview -->
                    <div id="tab-md" class="tab-content">
                        <p>Enter a Post/Page ID to preview its Markdown version.</p>
                        <div style="display:flex; gap:10px; margin-bottom:10px;">
                            <input type="number" id="debug-post-id" placeholder="Post ID" style="width:100px;">
                            <button type="button" id="auto-ai-opt-debug-btn" class="button button-primary">Debug</button>
                        </div>
                    </div>

                    <!-- Output area -->
                    <div id="preview-wrapper" style="display:none;">
                        <textarea id="auto-ai-opt-preview-output" readonly></textarea>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
