<?php
// Correct previously imported pages. New imports already omit these two demo rosters.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) ) { exit; }

$front_id = (int) get_option( 'page_on_front' );
foreach ( array( $front_id, 1176, 2729 ) as $id ) {
    if ( ! get_post_meta( $id, '_jinan_native_v1', true ) ) { continue; }
    $source = get_post_field( 'post_content', $id, 'raw' );
    $content = $source;
    if ( $front_id === $id ) {
        $content = preg_replace( '~<a\b[^>]*href="[^"]*/tentang-kami/#tim-kami"[^>]*>Temui tim kami</a>~i', '', $content );
    } else {
        $blocks = parse_blocks( $source );
        $count = count( $blocks );
        foreach ( $blocks as $i => $block ) {
            $markup = serialize_block( $block );
            if ( 1176 === $id && 'core/html' === $block['blockName'] && '<span id="tim-kami"></span>' === trim( $block['innerHTML'] ) ) {
                unset( $blocks[ $i ] );
                continue;
            }
            if ( 'core/group' !== $block['blockName'] ) { continue; }
            $indonesian = 1176 === $id && str_contains( $markup, 'wp-block-group studio-team' ) && str_contains( $markup, 'Mr. Antok' );
            $english = 2729 === $id && str_contains( $markup, '>Meet Our Team<' ) && str_contains( $markup, 'Creating Inspiring Interiors with Our Passionate Design Team' );
            if ( $indonesian || $english ) { unset( $blocks[ $i ] ); }
        }
        if ( count( $blocks ) < $count ) { $content = serialize_blocks( $blocks ); }
    }
    if ( $source === $content ) { continue; }
    wp_save_post_revision( $id );
    kses_remove_filters();
    try {
        $result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $content ) ), true );
    } finally {
        kses_init_filters();
    }
    if ( is_wp_error( $result ) ) { WP_CLI::error( $result->get_error_message() ); }
    if ( $content !== get_post_field( 'post_content', $id, 'raw' ) ) { WP_CLI::error( 'Could not verify native content for page ' . $id ); }
    WP_CLI::log( 'Updated native content for page ' . $id );
}
