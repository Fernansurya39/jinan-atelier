<?php
defined( 'ABSPATH' ) || exit;

// The map is published atomically by prepare-renditions.py. Newly uploaded media
// continue to use native WordPress sizes until the next preparation.
function jinan_renditions( $url, $shape = '' ) {
    static $map = null, $covers = null, $bundled = null, $base, $prefix;
    if ( null === $map ) {
        $uploads = wp_get_upload_dir();
        $file = $uploads['basedir'] . '/jinan-atelier/renditions/manifest.json';
        $map = is_readable( $file ) ? (array) json_decode( file_get_contents( $file ), true ) : array();
        $base = trailingslashit( $uploads['baseurl'] ) . 'jinan-atelier/renditions/';
        $prefix = trailingslashit( $uploads['baseurl'] );
    }
    if ( ! is_string( $url ) || ! str_starts_with( $url, $prefix ) ) { return array(); }
    $key = rawurldecode( substr( strtok( $url, '?#' ), strlen( $prefix ) ) );
    if ( 'avif' === $shape ) {
        if ( null === $covers ) {
            $file = wp_get_upload_dir()['basedir'] . '/jinan-atelier/renditions/covers.json';
            $covers = is_readable( $file ) ? (array) json_decode( file_get_contents( $file ), true ) : array();
        }
        if ( null === $bundled ) {
            $file = get_theme_file_path( 'assets/covers/covers.json' );
            $bundled = is_readable( $file ) ? (array) json_decode( file_get_contents( $file ), true ) : array();
        }
        $entry = $covers[ $key ] ?? $bundled[ $key ] ?? null;
        if ( ! $entry ) { return array(); }
        $cover_base = isset( $covers[ $key ] ) ? $base : trailingslashit( get_theme_file_uri( 'assets/covers' ) );
        list( $stem, $widths ) = $entry;
        $sources = array();
        foreach ( $widths as $width ) { $sources[ $width ] = $cover_base . rawurlencode( $stem ) . '-' . absint( $width ) . '.avif'; }
        return $sources;
    }
    $variants = $map[ $key . ( $shape ? '#' . $shape : '' ) ] ?? array();
    return array_map( static fn( $name ) => $base . rawurlencode( $name ), $variants );
}

function jinan_rendition_srcset( $url, $shape ) {
    $set = array();
    foreach ( jinan_renditions( $url, $shape ) as $width => $src ) { $set[] = $src . ' ' . $width . 'w'; }
    return implode( ', ', $set );
}

function jinan_picture( $html, $original, $frames, $photo_sizes = '' ) {
    $sources = '';
    // Authored crops take precedence over an uncropped cover in every format.
    if ( $photo_sizes ) { $frames['avif'] = array( 'all', $photo_sizes ); }
    foreach ( $frames as $shape => list( $media, $size ) ) {
        $set = jinan_rendition_srcset( $original, $shape );
        if ( ! $set ) { continue; }
        $type = 'avif' === $shape ? 'image/avif' : 'image/webp';
        $sources .= '<source type="' . $type . '" media="' . esc_attr( $media ) . '" sizes="' . esc_attr( $size ) . '" srcset="' . esc_attr( $set ) . '">';
    }
    return $sources ? '<picture>' . $sources . $html . '</picture>' : $html;
}

function jinan_responsive_attributes( $attrs ) {
    $variants = jinan_renditions( $attrs['src'] ?? '' );
    if ( ! $variants ) { return $attrs; }
    $width = max( 1, (int) ( $attrs['width'] ?? 800 ) );
    $fallback = null;
    $candidates = array();
    foreach ( $variants as $w => $url ) {
        $candidates[] = $url . ' ' . $w . 'w';
        if ( null === $fallback && $w >= $width ) { $fallback = $url; }
    }
    $attrs['data-jinan-source'] = $attrs['src'];
    $attrs['src'] = $fallback ?? end( $variants );
    $attrs['srcset'] = implode( ', ', $candidates );
    if ( empty( $attrs['sizes'] ) ) { $attrs['sizes'] = '(max-width:700px) 92vw, 50vw'; }
    return $attrs;
}

add_filter( 'wp_get_attachment_image_attributes', static function ( $attrs ) {
    return is_admin() ? $attrs : jinan_responsive_attributes( $attrs );
}, 30 );

add_filter( 'the_content', static function ( $html ) {
    if ( ! is_front_page() || ! in_the_loop() || ! str_contains( $html, '<img' ) ) { return $html; }
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag( 'IMG' ) ) {
        $original = $tags->get_attribute( 'src' );
        $attrs = jinan_responsive_attributes( array( 'src' => $original, 'width' => $tags->get_attribute( 'width' ), 'sizes' => $tags->get_attribute( 'sizes' ) ) );
        if ( $attrs['src'] === $original ) { continue; }
        foreach ( array( 'src', 'srcset', 'sizes', 'data-jinan-source' ) as $key ) { $tags->set_attribute( $key, $attrs[ $key ] ); }
    }
    return $tags->get_updated_html();
}, 99 );
