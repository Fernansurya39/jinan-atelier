<?php
/**
 * Plugin Name: Jinan Interactive
 * Description: Server-rendered portfolio, image galleries and isolated interactive modules.
 * Version: 1.1.0
 */
defined( 'ABSPATH' ) || exit;

// Plugin activation can include this file after the active theme has already loaded.
if ( ! function_exists( 'jinan_module' ) ) {
    function jinan_interactive_asset_url( $file ) {
        return plugins_url( 'dist/' . $file, __FILE__ );
    }
    require_once __DIR__ . '/runtime.php';
}
