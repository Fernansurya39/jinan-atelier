<?php
// Restore saved editor content on a local or staging copy. Keep subsequent native edits in recovery metadata.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { exit; }
if ( ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) || 'restore' !== ( $args[0] ?? '' ) ) {
    WP_CLI::error( 'Pass restore on a local or staging environment.' );
}
$items = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_jinan_native_v1' ) );
foreach ( $items as $item ) {
    if ( ! metadata_exists( 'post', $item->ID, '_jinan_original_content' ) ) {
        WP_CLI::error( 'Missing original editor content for entry ' . $item->ID );
    }
}
foreach ( $items as $item ) {
    wp_save_post_revision( $item->ID );
    update_post_meta( $item->ID, '_jinan_native_recovery', wp_slash( $item->post_content ) );
    $old = get_post_meta( $item->ID, '_jinan_original_content', true );
    kses_remove_filters();
    try {
        $saved = wp_update_post( wp_slash( array( 'ID' => $item->ID, 'post_content' => $old ) ), true );
    } finally {
        kses_init_filters();
    }
    if ( is_wp_error( $saved ) ) { WP_CLI::error( $saved->get_error_message() ); }
    foreach ( array( '_wp_page_template', '_elementor_edit_mode' ) as $key ) {
        if ( metadata_exists( 'post', $item->ID, '_jinan_before' . $key ) ) {
            update_post_meta( $item->ID, $key, get_post_meta( $item->ID, '_jinan_before' . $key, true ) );
        }
    }
    $fields = get_post_meta( $item->ID, '_jinan_seo_migration', true ) ?: array();
    foreach ( $fields as $key => $record ) {
        // Keep a later editorial override across a rollback.
        if ( get_post_meta( $item->ID, $key, true ) !== $record['assigned'] ) { continue; }
        if ( $record['existed'] ) { update_post_meta( $item->ID, $key, '' ); }
        else { delete_post_meta( $item->ID, $key ); }
    }
    delete_post_meta( $item->ID, '_jinan_seo_migration' );
    delete_post_meta( $item->ID, '_jinan_native_v1' );
}
WP_CLI::success( count( $items ) . ' original editor entries restored.' );
