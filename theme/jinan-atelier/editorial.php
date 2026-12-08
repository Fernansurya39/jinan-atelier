<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'render_block_core/html', static function ( $html ) {
    if ( is_page( array( 'kontak-kami', 'contact-us' ) ) && str_starts_with( ltrim( $html ), '<iframe ' )
        && str_contains( $html, 'src="https://maps.google.com/' ) ) {
        return '<div class="studio-embedded-map"><button type="button" class="studio-vr-toggle" aria-pressed="false" hidden>Aktifkan peta</button>' . $html . '</div>';
    }
    return $html;
} );

add_filter( 'render_block_core/group', static function ( $html, $block ) {
    if ( ! is_page( 'tentang-kami' ) || ! in_the_loop() || ! is_main_query() ) { return $html; }
    $children = $block['innerBlocks'] ?? array();
    if ( 'studio-section' !== ( $block['attrs']['className'] ?? '' ) || 1 !== count( $children )
        || 'core/heading' !== $children[0]['blockName'] || 'Kegiatan Kami' !== trim( wp_strip_all_tags( $children[0]['innerHTML'] ) )
        || ! shortcode_exists( 'jinan_list' ) ) { return $html; }

    // This imported section contains only its title. Show published work while it has no editor-supplied body.
    return '<div class="studio-section studio-activity" role="region" aria-labelledby="kegiatan-studio"><h2 id="kegiatan-studio">Kegiatan Kami</h2>'
        . do_shortcode( '[jinan_list type="projects" count="2"]' ) . '</div>';
}, 10, 2 );

// Older editorial HTML contains empty spacer headings and paragraphs inside lists.
// Correct the reading order on singular pages without modifying authors' stored content.
add_filter( 'the_content', static function ( $html ) {
    if ( is_admin() || ! is_singular( array( 'page', 'post', 'projects' ) ) || is_front_page() || ! in_the_loop() || ! is_main_query() ) {
        return $html;
    }
    $previous = 1;
    $html = preg_replace_callback( '~<h([1-6])(\s[^>]*)?>(.*?)</h\1>~is', static function ( $match ) use ( &$previous ) {
        $label = trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( $match[3] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        if ( '' === $label ) {
            return preg_match( '~<(?:img|svg|a|video|iframe)\b~i', $match[3] ) ? '<div' . $match[2] . '>' . $match[3] . '</div>' : '';
        }
        $level = min( $previous + 1, max( 2, (int) $match[1] ) );
        $previous = $level;
        return '<h' . $level . $match[2] . '>' . $match[3] . '</h' . $level . '>';
    }, $html );
    return preg_replace( '~(<(?:ol|ul)\b[^>]*>|</li>)\s*(?:<p>\s*</p>|</?p>)(?=\s*<(?:li\b|/(?:ul|ol)>))~i', '$1', $html );
}, 98 );

