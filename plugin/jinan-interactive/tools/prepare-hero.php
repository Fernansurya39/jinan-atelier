<?php
// Build responsive derivatives of the verified hero attachments without changing the originals.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) ) { exit; }
$uploads = wp_get_upload_dir();
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach ( wp_parse_id_list( get_option( 'jinan_hero_images', array() ) ) as $id ) {
    $source = get_attached_file( $id );
    if ( ! $source || ! is_readable( $source ) ) { WP_CLI::error( 'Missing hero attachment ' . $id ); }
    $size = wp_getimagesize( $source );
    if ( ! $size ) { WP_CLI::error( 'Unreadable hero image ' . $id ); }
    $dir = 'jinan-atelier/hero/' . $id . '-' . substr( hash_file( 'sha256', $source ), 0, 12 );
    wp_mkdir_p( $uploads['basedir'] . '/' . $dir );
    $variants = array();
    foreach ( array_unique( array_map( static fn( $w ) => min( $w, $size[0] ), array( 480, 768, 1200, 1920 ) ) ) as $width ) {
        $path = $uploads['basedir'] . '/' . $dir . '/' . $width . '.webp';
        if ( ! is_readable( $path ) ) {
            $editor = wp_get_image_editor( $source );
            if ( is_wp_error( $editor ) ) { WP_CLI::error( $editor->get_error_message() ); }
            $editor->set_quality( 78 );
            if ( $width < $size[0] ) { $editor->resize( $width, null ); }
            $saved = $editor->save( $path, 'image/webp' );
            if ( is_wp_error( $saved ) || 'image/webp' !== $saved['mime-type'] ) { WP_CLI::error( 'WebP generation failed for ' . $id ); }
        }
        $variants[ $width ] = $dir . '/' . $width . '.webp';
    }
    update_post_meta( $id, '_jinan_hero_webp', $variants );
}
WP_CLI::success( 'Responsive hero assets prepared.' );
