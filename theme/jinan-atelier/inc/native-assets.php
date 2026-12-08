<?php
defined( 'ABSPATH' ) || exit;

function jinan_prepare_native_frontend_assets() {
    if ( jinan_requires_builder_assets() ) { return; }

    // This extension prints its initialization even when the Elementor cursor is disabled.
    if ( class_exists( '\Happy_Addons\Elementor\Extensions\Custom_Mouse_Cursor', false ) ) {
        $cursor = \Happy_Addons\Elementor\Extensions\Custom_Mouse_Cursor::instance();
        remove_action( 'wp_footer', array( $cursor, 'render_custom_mouse_cursor_html' ) );
    }
    add_action( 'wp_print_styles', 'jinan_trim_builder_assets', PHP_INT_MAX );
    add_action( 'wp_print_scripts', 'jinan_trim_builder_assets', PHP_INT_MAX );
    add_action( 'wp_print_footer_scripts', 'jinan_trim_builder_assets', 9 );
}

function jinan_requires_builder_assets() {
    $content = array( jinan_pattern_blocks( 'footer' ), jinan_pattern_blocks( 'header_cta' ) );
    if ( is_singular() ) {
        $post = get_queried_object();
        $settings = get_post_meta( $post->ID, '_elementor_page_settings', true );
        if ( 'yes' === ( $settings['ha_cmc_init_switcher'] ?? '' ) ) { return true; }
        $source = jinan_source_page( $post->ID )['blocks'];
        $content[] = $source ?: $post->post_content;
        if ( is_singular( 'projects' ) ) { $content[] = jinan_pattern_blocks( 'project_cta' ); }
    }
    // Preserve the assets of builder shortcodes, blocks and saved widget HTML.
    return (bool) preg_match(
        '~\[/?(?:elementor|jet|ekit|eael|happy|powerpack)[-_]|<!--\s*wp:(?:elementor|jet[\w-]*|elementskit|essential-addons)/|class=[\x22\x27][^\x22\x27]*\b(?:elementor-widget|ha-cursor|jet-listing|jet-smart-filters)\b~i',
        implode( "\n", $content )
    );
}

function jinan_trim_builder_assets() {
    $builders = array(
        'elementor', 'elementor-pro', 'elementskit-lite', 'essential-addons-for-elementor-lite',
        'happy-elementor-addons', 'jet-blocks', 'jet-blog', 'jet-elements', 'jet-menu', 'jet-popup',
        'jet-reviews', 'jet-search', 'jet-smart-filters', 'jet-tabs', 'jet-theme-core',
        'powerpack-lite-for-elementor', 'skyboot-custom-icons-for-elementor',
    );
    $plugin_path = trailingslashit( (string) wp_parse_url( plugins_url(), PHP_URL_PATH ) );
    $upload_path = trailingslashit( (string) wp_parse_url( wp_get_upload_dir()['baseurl'], PHP_URL_PATH ) );

    foreach ( array( wp_styles(), wp_scripts() ) as $assets ) {
        foreach ( $assets->queue as $handle ) {
            $src = $assets->registered[ $handle ]->src ?? '';
            $path = (string) wp_parse_url( $src, PHP_URL_PATH );
            $plugin = str_starts_with( $path, $plugin_path ) ? strtok( substr( $path, strlen( $plugin_path ) ), '/' ) : false;
            if ( in_array( $plugin, $builders, true ) || str_starts_with( $path, $upload_path . 'elementor/' ) ) {
                // Leave registrations available for any retained asset that declares a dependency.
                $assets->dequeue( $handle );
            }
        }
    }
}
