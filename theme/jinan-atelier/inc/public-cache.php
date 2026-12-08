<?php
defined( 'ABSPATH' ) || exit;

function jinan_prepare_public_cache() {
    if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || '' !== ( $_SERVER['QUERY_STRING'] ?? '' ) || ! empty( $_GET )
        || '' !== ( $_SERVER['HTTP_COOKIE'] ?? '' ) || ! empty( $_COOKIE ) || is_user_logged_in()
        // Apache can populate both authorization variables with empty strings.
        || '' !== ( $_SERVER['HTTP_AUTHORIZATION'] ?? '' ) || '' !== ( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '' )
        || isset( $_SERVER['PHP_AUTH_USER'] ) || ! empty( $_SERVER['REMOTE_USER'] )
        || '' !== ( $_SERVER['HTTP_RANGE'] ?? '' ) || is_search() || is_404() || headers_sent() ) { return; }

    $post = is_singular() ? get_queried_object() : null;
    if ( $post && ( 'publish' !== $post->post_status || $post->post_password ) ) { return; }

    // Match the same public routes as the CDN rule, after WordPress resolves the template.
    $path = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
    $public_page = ( '/' === $path && is_front_page() ) || ( '/blog/' === $path && is_home() )
        || ( '/tentang-kami/' === $path && is_page( 'tentang-kami' ) );
    $portfolio = str_starts_with( (string) $path, '/projects/' ) && ( is_post_type_archive( 'projects' ) || is_singular( 'projects' ) );
    $category = str_starts_with( (string) $path, '/kategori/' ) && is_tax( 'kategori' );
    if ( ! $public_page && ! $portfolio && ! $category ) { return; }

    header_register_callback( 'jinan_send_public_cache_headers' );
}

function jinan_send_public_cache_headers() {
    if ( 200 !== http_response_code() || ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) ) { return; }

    $type = '';
    foreach ( headers_list() as $line ) {
        list( $name, $value ) = array_pad( explode( ':', $line, 2 ), 2, '' );
        $name = strtolower( trim( $name ) );
        if ( in_array( $name, array( 'set-cookie', 'location', 'content-range', 'cache-control', 'cdn-cache-control', 'cloudflare-cdn-cache-control', 'surrogate-control', 'expires', 'pragma' ), true ) ) { return; }
        if ( 'content-type' === $name ) { $type = strtolower( trim( explode( ';', $value, 2 )[0] ) ); }
        if ( 'vary' === $name ) {
            $vary = array_map( 'trim', explode( ',', strtolower( $value ) ) );
            if ( array_diff( $vary, array( 'accept-encoding', 'user-agent' ) ) ) { return; }
        }
    }
    if ( 'text/html' !== $type ) { return; }

    header( 'Cloudflare-CDN-Cache-Control: public, s-maxage=180' );
    header( 'Cache-Control: max-age=0, must-revalidate' );
}
