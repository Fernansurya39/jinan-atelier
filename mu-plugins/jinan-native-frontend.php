<?php
/**
 * Plugin Name: Jinan native frontend
 * Description: Keep the legacy editing and form handlers available while serving the native theme.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'option_active_plugins', static function ( $plugins ) {
    if ( 'jinan-atelier' !== get_option( 'stylesheet' ) || is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
        return $plugins;
    }
    // WordPress resolves the REST_REQUEST constant after regular plugins load.
    $path = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
    $rest = preg_quote( rest_get_url_prefix(), '~' );
    if ( isset( $_GET['rest_route'] ) || preg_match( '~(?:^|/)' . $rest . '(?:/|$)~', (string) $path ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
        return $plugins;
    }
    $legacy = array(
        'elementor', 'elementor-pro', 'crocoblock-wizard', 'elementskit-lite',
        'essential-addons-for-elementor-lite', 'happy-elementor-addons',
        'jet-blocks', 'jet-blog', 'jet-elements', 'jet-menu', 'jet-popup',
        'jet-reviews', 'jet-search', 'jet-smart-filters', 'jet-tabs', 'jet-theme-core',
        'powerpack-lite-for-elementor', 'skyboot-custom-icons-for-elementor',
        'envato-elements', 'templately',
    );
    return array_values( array_filter( $plugins, static function ( $path ) use ( $legacy ) {
        return ! in_array( dirname( $path ), $legacy, true );
    } ) );
} );
