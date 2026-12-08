<?php
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/source-blocks.php';
require_once __DIR__ . '/native-assets.php';
require_once __DIR__ . '/public-cache.php';

function jinan_public_template_request() {
    return ! is_admin() && ! wp_doing_ajax() && ! is_customize_preview() && ! is_preview()
        && ! is_feed() && ! is_embed() && ! isset( $_GET['elementor-preview'] )
        && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
}

// Translate published source layouts for this response. Editorial data remains in WordPress.
function jinan_source_page( $id ) {
    static $cache = array();
    if ( ! array_key_exists( $id, $cache ) ) {
        $cache[ $id ] = array( 'blocks' => '', 'options' => array() );
        $post = get_post( $id );
        if ( ! $post || 'publish' !== $post->post_status || $post->post_password
            || ! in_array( $post->post_type, array( 'page', 'post' ), true )
            || has_blocks( $post->post_content ) || get_post_meta( $id, '_jinan_native_v1', true )
            || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
            return $cache[ $id ];
        }
        $options = array();
        try {
            $blocks = jinan_source_convert( jinan_source_nodes( $id ), 0, $options, $id );
            $cache[ $id ] = compact( 'blocks', 'options' );
        } catch ( RuntimeException $e ) {
            // A new widget needs its own renderer. Let its original template handle the full page.
        }
    }
    return $cache[ $id ];
}

function jinan_published_template_nodes( $id ) {
    static $cache = array();
    if ( ! array_key_exists( $id, $cache ) ) {
        $post = get_post( $id );
        $cache[ $id ] = $post && 'elementor_library' === $post->post_type && 'publish' === $post->post_status
            ? jinan_source_nodes( $id ) : array();
    }
    return $cache[ $id ];
}

function jinan_source_pattern( $key ) {
    if ( ! jinan_public_template_request() ) { return ''; }
    try {
        if ( 'footer' === $key ) { return jinan_source_convert( jinan_published_template_nodes( 2641 ) ); }
        $nodes = jinan_published_template_nodes( 'project_cta' === $key ? 2958 : 2671 );
        if ( 'topbar' === $key ) { return jinan_source_convert( jinan_source_find( $nodes, 'icon-list' ) ); }
        if ( in_array( $key, array( 'header_cta', 'project_cta' ), true ) ) {
            $buttons = jinan_source_find( $nodes, 'button' );
            return $buttons ? jinan_source_widget( $buttons[0] ) : '';
        }
    } catch ( RuntimeException $e ) {
        // Preserve any future unrecognized footer widget through its original published template.
        if ( 'footer' === $key && shortcode_exists( 'elementor-template' ) ) { return '[elementor-template id="2641"]'; }
    }
    return '';
}

add_filter( 'default_option_jinan_header_logo', static function ( $value ) {
    if ( ! jinan_public_template_request() ) { return $value; }
    $images = jinan_source_find( jinan_published_template_nodes( 2671 ), 'image' );
    return $images[0]['settings']['image']['id'] ?? $value;
} );

foreach ( array( 'jinan_hero_images', 'jinan_contact_form' ) as $jinan_source_option ) {
    add_filter( 'default_option_' . $jinan_source_option, static function ( $value, $name ) {
        if ( ! jinan_public_template_request() || ! is_singular() ) { return $value; }
        return jinan_source_page( get_queried_object_id() )['options'][ $name ] ?? $value;
    }, 10, 2 );
}

add_filter( 'theme_mod_nav_menu_locations', static function ( $locations ) {
    if ( ! empty( $locations['primary'] ) || ! did_action( 'wp' ) || ! jinan_public_template_request() ) { return $locations; }
    $menu = wp_get_nav_menu_object( 'primary-menu' );
    return $menu ? array_merge( (array) $locations, array( 'primary' => $menu->term_id ) ) : $locations;
} );

add_filter( 'template_include', static function ( $template ) {
    if ( ! jinan_public_template_request() ) { return $template; }
    $project = is_singular( 'projects' ) || is_post_type_archive( 'projects' ) || is_tax( array( 'kategori', 'project', 'label' ) );
    $page = is_singular( array( 'page', 'post' ) ) && (
        jinan_source_page( get_queried_object_id() )['blocks']
        || get_post_meta( get_queried_object_id(), '_jinan_native_v1', true )
        || ( ! get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true )
            && 'default' === ( get_page_template_slug() ?: 'default' ) )
    );
    if ( ! $project && ! $page && ! is_home() && ! is_search() && ! is_404() ) { return $template; }

    // Remove only the header/footer substitution callbacks installed by the legacy theme builders.
    foreach ( array( 'get_header', 'get_footer' ) as $tag ) {
        foreach ( $GLOBALS['wp_filter'][ $tag ]->callbacks ?? array() as $priority => $callbacks ) {
            foreach ( $callbacks as $entry ) {
                $fn = $entry['function'];
                if ( is_array( $fn ) && is_object( $fn[0] ) && (
                    ( is_a( $fn[0], 'ElementorPro\Modules\ThemeBuilder\Classes\Theme_Support' ) && $fn[1] === $tag )
                    || ( str_starts_with( get_class( $fn[0] ), 'Jet_Theme_Core' ) && $fn[1] === str_replace( 'get_', 'get_override_', $tag ) )
                ) ) { remove_action( $tag, $fn, $priority ); }
            }
        }
    }
    add_filter( 'body_class', static function ( $classes ) {
        return array_values( preg_grep( '/^elementor-(kit|page)(-|$)/', $classes, PREG_GREP_INVERT ) );
    }, 100 );
    jinan_prepare_native_frontend_assets();
    jinan_prepare_public_cache();
    return get_theme_file_path( 'index.php' );
}, PHP_INT_MAX );

function jinan_template_content() {
    if ( ! jinan_public_template_request() || post_password_required() ) { the_content(); return; }
    $source = jinan_source_page( get_the_ID() )['blocks'];
    if ( ! $source && ! is_singular( 'projects' ) && ! get_post_meta( get_the_ID(), '_jinan_native_v1', true ) ) {
        the_content();
        return;
    }
    $supply_blocks = static function () use ( $source ) { return $source; };
    $frontend = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->frontend : null;
    $callback = array( $frontend, 'apply_builder_in_content' );
    $priority = $frontend ? has_filter( 'the_content', $callback ) : false;
    if ( false !== $priority ) { remove_filter( 'the_content', $callback, $priority ); }
    if ( $source ) { add_filter( 'the_content', $supply_blocks, 7 ); }
    try { the_content(); }
    finally {
        if ( $source ) { remove_filter( 'the_content', $supply_blocks, 7 ); }
        if ( false !== $priority ) { add_filter( 'the_content', $callback, $priority ); }
    }
}
