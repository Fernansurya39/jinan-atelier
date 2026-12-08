<?php
// Preserve verified fallbacks in the same SEO providers' editable fields.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
if ( ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) ) {
    WP_CLI::error( 'This migration runs on a local or staging copy.' );
}
$baseline = json_decode( file_get_contents( __DIR__ . '/seo-baseline.json' ), true, 512, JSON_THROW_ON_ERROR );
$uploads = wp_get_upload_dir();
$allowed = array( '_thinkrank_meta_description', 'rank_math_description' );
$changes = array();
foreach ( $baseline as $path => $entry ) {
    $post = '/' === $path ? get_post( get_option( 'page_on_front' ) ) : get_page_by_path( trim( $path, '/' ) );
    if ( ! $post || $post->ID !== $entry['id'] || ! get_post_meta( $post->ID, '_jinan_native_v1', true ) ) {
        WP_CLI::error( 'Verify the native source for ' . $path );
    }
    $source = str_replace( '\/', '/', get_post_meta( $post->ID, '_elementor_data', true ) );
    $host = preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '~' );
    $source = preg_replace( '~https?://(?:jinanatelier\.com|' . $host . ')(?=/|")~i', '{site}', $source );
    if ( ! hash_equals( $entry['layout_sha256'], hash( 'sha256', $source ) ) ) {
        WP_CLI::error( 'Source layout changed. Refresh the SEO comparison for ' . $path );
    }
    $values = array_intersect_key( $entry['fields'], array_flip( $allowed ) );
    if ( ! empty( $entry['image'] ) ) {
        $url = trailingslashit( $uploads['baseurl'] ) . $entry['image'];
        $image_id = attachment_url_to_postid( $url );
        if ( ! $image_id ) {
            $image_id = attachment_url_to_postid( preg_replace( '~-([0-9]+)x([0-9]+)(?=\.[a-z]+$)~i', '', $url ) );
        }
        if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
            WP_CLI::error( 'Missing original social image for ' . $path );
        }
        $values['rank_math_facebook_image_id'] = (string) $image_id;
        $values['rank_math_facebook_image']    = $url;
    }
    $changes[ $post->ID ] = $values;
}
foreach ( $changes as $id => $values ) {
    $history = get_post_meta( $id, '_jinan_seo_migration', true ) ?: array();
    foreach ( $values as $key => $value ) {
        if ( isset( $history[ $key ] ) || '' !== get_post_meta( $id, $key, true ) ) { continue; }
        $history[ $key ] = array( 'existed' => metadata_exists( 'post', $id, $key ), 'assigned' => $value );
        update_post_meta( $id, '_jinan_seo_migration', wp_slash( $history ) );
        update_post_meta( $id, $key, wp_slash( $value ) );
    }
}
WP_CLI::success( 'Preserved the verified native SEO fields for ' . count( $changes ) . ' pages.' );

