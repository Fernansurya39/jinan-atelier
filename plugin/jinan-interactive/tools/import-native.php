<?php
// Run with wp eval-file on a verified local clone. Preserve the source layouts and original editor content.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) ) { exit; }

require_once get_theme_root() . '/jinan-atelier/inc/source-blocks.php';

function jn_pattern( $name, $title, $blocks ) {
    if ( get_option( 'jinan_pattern_' . $name ) || ! $blocks ) { return; }
    $id = wp_insert_post( wp_slash( array( 'post_type'=>'wp_block', 'post_status'=>'publish', 'post_title'=>$title, 'post_content'=>$blocks ) ), true );
    if ( is_wp_error( $id ) ) { WP_CLI::error( $id->get_error_message() ); }
    add_option( 'jinan_pattern_' . $name, $id );
}
$header = jinan_source_nodes( 2671 ); $footer = jinan_source_nodes( 2641 ); $project = jinan_source_nodes( 2958 );
if ( ! $header || ! $footer || ! $project || ! jinan_source_nodes( get_option( 'page_on_front' ) ) ) { WP_CLI::error( 'Expected Jinan source templates are missing.' ); }
$drafts = array();
foreach ( get_posts( array( 'post_type'=>array( 'post','page' ),'post_status'=>'publish','numberposts'=>-1 ) ) as $item ) {
    if ( metadata_exists( 'post', $item->ID, '_jinan_native_v1' ) ) { continue; }
    $nodes = jinan_source_nodes( $item->ID );
    if ( ! $nodes ) { continue; }
    $options = array();
    $drafts[ $item->ID ] = jinan_source_convert( $nodes, 0, $options, $item->ID );
    foreach ( $options as $name => $value ) { add_option( $name, $value, '', false ); }
}
$logo = jinan_source_find( $header, 'image' );
$cta = jinan_source_find( $header, 'button' );
$project_cta = jinan_source_find( $project, 'button' );
add_option( 'jinan_header_logo', absint( $logo[0]['settings']['image']['id'] ) );
jn_pattern( 'topbar', 'Jinan · Kontak di header', jinan_source_convert( jinan_source_find( $header, 'icon-list' ) ) );
jn_pattern( 'header_cta', 'Jinan · Tombol header', jinan_source_widget( $cta[0] ) );
jn_pattern( 'project_cta', 'Jinan · Konsultasi proyek', jinan_source_widget( $project_cta[0] ) );
jn_pattern( 'footer', 'Jinan · Footer', jinan_source_convert( $footer ) );
foreach ( $drafts as $id => $blocks ) {
    $original = get_post( $id );
    add_post_meta( $id, '_jinan_original_content', wp_slash( $original->post_content ), true );
    wp_save_post_revision( $id );
    // Preserve embeds and trusted markup from the source during a local CLI migration.
    kses_remove_filters();
    try { $saved = wp_update_post( wp_slash( array( 'ID'=>$id, 'post_content'=>$blocks ) ), true ); }
    finally { kses_init_filters(); }
    if ( is_wp_error( $saved ) ) { WP_CLI::error( $saved->get_error_message() ); }
    update_post_meta( $id, '_jinan_native_v1', 1 );
}
WP_CLI::success( count( $drafts ) . ' entries converted to native content. Source layouts retained.' );

// Point migrated entries at native editing and preserve the old template choices for rollback.
foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'numberposts' => -1, 'meta_key' => '_jinan_native_v1' ) ) as $item ) {
    foreach ( array( '_wp_page_template' => 'default', '_elementor_edit_mode' => '' ) as $key => $native ) {
        $current = get_post_meta( $item->ID, $key, true );
        if ( $current && $current !== $native ) {
            add_post_meta( $item->ID, '_jinan_before' . $key, $current, true );
            update_post_meta( $item->ID, $key, $native );
        }
    }
}
