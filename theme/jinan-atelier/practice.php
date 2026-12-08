<?php
defined( 'ABSPATH' ) || exit;

// Each plate is a published example of the studio's work. Keep the virtual tour
// linked to the project and fragment saved in the corresponding WordPress block.
function jinan_practice_plate( $slug, $tour_link = '' ) {
    $project = jinan_home_project( $slug );
    if ( ! $project ) { return ''; }
    $photo = get_post_thumbnail_id( $project );
    if ( $tour_link ) {
        $uploads = wp_get_upload_dir();
        $aisle = attachment_url_to_postid( trailingslashit( $uploads['baseurl'] ) . '2026/10/Scene-2-scaled.jpg' );
        $gallery = wp_parse_id_list( get_post_meta( $project->ID, 'project_gallery', true ) );
        if ( $aisle && in_array( $aisle, $gallery, true ) ) { $photo = $aisle; }
    }
    $sizes = '(max-width: 780px) 92vw, (min-width: 1600px) 760px, 49vw';
    $image = wp_get_attachment_image( $photo, 'large', false, array( 'sizes' => $sizes, 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) );
    if ( ! $image ) { return ''; }
    $url = $tour_link ?: get_permalink( $project );
    $terms = jinan_project_terms( $project->ID );
    $label = $tour_link ? 'Tur virtual 360°' : ( $terms ? $terms[0]->name : '' );
    ob_start(); ?>
    <a class="practice-plate" href="<?php echo esc_url( $url ); ?>">
        <?php echo $image; ?>
        <?php if ( $label ) : ?><span class="practice-kind"><?php echo esc_html( $label ); ?></span><?php endif; ?>
        <span class="practice-caption"><strong><?php echo esc_html( get_the_title( $project ) ); ?></strong><i aria-hidden="true"><span class="ja-arrow ja-arrow-up"></span></i></span>
    </a>
    <?php return trim( ob_get_clean() );
}

function jinan_practice_section( $html ) {
    if ( ! class_exists( 'DOMDocument' ) ) { return $html; }
    $doc = new DOMDocument();
    $doc->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
    $query = new DOMXPath( $doc );
    $section = $doc->getElementsByTagName( 'section' )->item( 0 );
    if ( ! $section ) { return $html; }
    $wrap = $query->query( './div[1]', $section )->item( 0 );
    if ( ! $wrap ) { return $html; }
    $columns = $query->query( './div[contains(concat(" ", @class, " "), " studio-group ")]', $wrap );
    if ( 2 !== $columns->length ) { return $html; }
    $head = $query->query( './/h2[1]', $columns[0] )->item( 0 );
    $intro = $head ? $query->query( 'following-sibling::*[1][self::p]', $head )->item( 0 ) : null;
    $features = $query->query( './/div[@class="studio-feature"]', $wrap );
    if ( ! $head || ! $intro || ! $features->length ) { return $html; }

    $projects = array(
        'kreatifitas-tak-terbatas'        => 'mihrab-masjid-dupi',
        'terpercaya-dan-berpengalaman'    => 'gedung-perkuliahan-universitas-kh-abdul-chalim',
        'tim-profesional-solusi-tepat'    => 'masjid-as-safinah',
    );
    $plates = array();
    $group = wp_unique_id( 'keunggulan-' );
    $team_answer = null;
    foreach ( $features as $feature ) {
        $title = $query->query( './h3', $feature )->item( 0 );
        // Preserve custom linked headings as authored instead of nesting them inside a control.
        if ( ! $title || $title->getElementsByTagName( 'a' )->length ) { continue; }
        $key = sanitize_title( $title->textContent );
        $tour = $query->query( './/a[contains(@href,"#tur-virtual")]', $feature )->item( 0 );
        $href = $tour ? $tour->getAttribute( 'href' ) : '';
        $slug = $href ? basename( untrailingslashit( (string) wp_parse_url( $href, PHP_URL_PATH ) ) ) : ( $projects[ $key ] ?? '' );
        $plate = $slug ? jinan_practice_plate( $slug, $href ) : '';
        $note = $doc->createElement( 'details' );
        $note->setAttribute( 'class', 'practice-note' );
        $note->setAttribute( 'name', $group );
        if ( $plate ) {
            if ( ! $plates ) { $note->setAttribute( 'open', '' ); }
            $note->setAttribute( 'data-practice-key', $key );
            $plates[ $key ] = $plate;
        }
        $summary = $note->appendChild( $doc->createElement( 'summary' ) );
        $summary->appendChild( $title );
        $answer = $note->appendChild( $doc->createElement( 'div' ) );
        $answer->setAttribute( 'class', 'practice-answer' );
        while ( $feature->firstChild ) { $answer->appendChild( $feature->firstChild ); }
        $feature->parentNode->replaceChild( $note, $feature );
        if ( 'tim-profesional-solusi-tepat' === $key ) { $team_answer = $answer; }
    }
    if ( ! $plates ) { return $html; }
    // Keep the original team illustration with the team copy. The shortcode may
    // still be waiting for the normal the_content pass to render the attachment.
    if ( $team_answer ) {
        $art = $query->query( './/img | .//text()[contains(., "[jinan_image ")]', $columns[1] )->item( 0 );
        if ( $art ) {
            $old_parent = $art->parentNode;
            $thumb = $doc->createElement( 'div' );
            $thumb->setAttribute( 'class', 'practice-team-art' );
            $team_answer->insertBefore( $thumb, $team_answer->firstChild );
            $thumb->appendChild( $art );
            if ( 'p' === $old_parent->nodeName && ! $old_parent->hasChildNodes() ) { $old_parent->parentNode->removeChild( $old_parent ); }
        }
    }
    $section->setAttribute( 'class', $section->getAttribute( 'class' ) . ' practice-section' );
    if ( ! $section->hasAttribute( 'id' ) ) { $section->setAttribute( 'id', 'keunggulan' ); }
    $header = $doc->createElement( 'header' );
    $header->setAttribute( 'class', 'practice-head' );
    $wrap->insertBefore( $header, $columns[0] );
    $header->appendChild( $head );
    $header->appendChild( $intro );
    $marker = $doc->createComment( 'jinan-practice-stage' );
    $wrap->insertBefore( $marker, $columns[0] );
    $index = $doc->createElement( 'div' );
    $index->setAttribute( 'class', 'practice-index' );
    $wrap->insertBefore( $index, $columns[0] );
    foreach ( $columns as $column ) { $index->appendChild( $column ); }
    $first = array_key_first( $plates );
    $stage = '<div class="practice-stage" data-initial="' . esc_attr( $first ) . '">' . $plates[ $first ];
    foreach ( $plates as $key => $plate ) {
        if ( $key !== $first ) { $stage .= '<template data-practice-plate="' . esc_attr( $key ) . '">' . $plate . '</template>'; }
    }
    return str_replace( '<!--jinan-practice-stage-->', $stage . '</div>', $doc->saveHTML( $section ) );
}
