<?php
defined( 'ABSPATH' ) || exit;

function jinan_home_project( $slug, $require_image = true ) {
    $project = get_page_by_path( $slug, OBJECT, 'projects' );
    return $project && 'publish' === $project->post_status && ( ! $require_image || has_post_thumbnail( $project ) ) ? $project : null;
}

function jinan_service_project( $category ) {
    $projects = array(
        'masjid' => 'masjid-baitur-rahim-kediri',
        'pondok-pesantren' => 'pp-amanatul-ummah',
        'sekolah' => 'mts-amanatul-ummah-nusantara-kontemporer',
        'asrama' => 'gedung-asrama-universitas-abdul-chalim',
    );
    return isset( $projects[ $category ] ) ? jinan_home_project( $projects[ $category ] ) : null;
}

function jinan_home_exhibit_plates() {
    $plates = array();
    $sizes = '(max-width:700px) 96vw, (min-width:1600px) 1440px, 91vw';
    foreach ( array( 'interior-maktabah-pp-dalwa-2', 'mihrab-masjid-dupi', 'masjid-as-safinah', 'gedung-asrama-universitas-abdul-chalim', 'interior-maktabah-pp-dalwa' ) as $slug ) {
        $tour_project = 'interior-maktabah-pp-dalwa-2' === $slug;
        $project = jinan_home_project( $slug, ! $tour_project );
        if ( ! $project ) { continue; }
        $title = get_the_title( $project );
        if ( $tour_project ) {
            $markup = new WP_HTML_Tag_Processor( $project->post_content );
            while ( $markup->next_tag( 'iframe' ) ) {
                $src = $markup->get_attribute( 'src' );
                if ( is_string( $src ) && str_starts_with( $src, 'https://kuula.co/share/' ) ) {
                    $poster_sizes = '(max-width:599px) 92vw, 100vw';
                    $poster = get_the_post_thumbnail( $project, '1536x1536', array( 'alt' => '', 'sizes' => $poster_sizes, 'loading' => 'eager', 'fetchpriority' => 'high' ) );
                    $plates[] = array( 'title' => $title, 'url' => get_permalink( $project ), 'tour' => $src, 'poster' => jinan_picture( $poster, get_the_post_thumbnail_url( $project, '1536x1536' ), array( 'portrait' => array( '(max-width:700px)', $poster_sizes ) ), $poster_sizes ) );
                    break;
                }
            }
            continue;
        }
        $image = get_the_post_thumbnail( $project, '1536x1536', array( 'alt' => $title, 'sizes' => $sizes, 'loading' => $plates ? 'lazy' : 'eager', 'fetchpriority' => $plates ? 'auto' : 'high' ) );
        $image = jinan_picture( $image, get_the_post_thumbnail_url( $project, '1536x1536' ), array( 'portrait' => array( '(max-width:700px)', '92vw' ) ) );
        $plates[] = array( 'label' => 'Proyek pilihan', 'title' => $title, 'url' => get_permalink( $project ), 'image' => $image );
    }
    // These photographs come from the original homepage slideshow, in its saved order.
    $projects = array( 4357 => 'asrama-pp-dalwa-metode-fix-model', 4219 => 'mts-amanatul-ummah-nusantara-kontemporer' );
    $descriptions = array( 2440 => 'Fasad dengan kisi vertikal', 2433 => 'Deretan lengkung di halaman depan', 4030 => 'Lapangan MA PP Amanatul Ummah' );
    foreach ( wp_parse_id_list( get_option( 'jinan_hero_images', array() ) ) as $id ) {
        if ( ! wp_attachment_is_image( $id ) ) { continue; }
        $project = isset( $projects[ $id ] ) ? jinan_home_project( $projects[ $id ] ) : null;
        $title = $project ? get_the_title( $project ) : ( $descriptions[ $id ] ?? get_post_meta( $id, '_wp_attachment_image_alt', true ) );
        if ( ! $title ) { $title = get_the_title( $id ); }
        $attrs = array( 'alt' => $title, 'sizes' => $sizes, 'loading' => $plates ? 'lazy' : 'eager' );
        $image = function_exists( 'jinan_hero_source' ) ? jinan_hero_source( $id, ! $plates, $attrs ) : wp_get_attachment_image( $id, 'large', false, $attrs );
        $plates[] = array( 'label' => $project ? 'Proyek pilihan' : 'Arsip visual', 'title' => $title, 'url' => $project ? get_permalink( $project ) : wp_get_attachment_url( $id ), 'image' => $image );
    }
    return $plates;
}

function jinan_home_hero( $html ) {
    // Take the hero copy and services from the published page so block editor edits are reflected here.
    if ( ! preg_match( '~<h1[^>]*>(.*?)</h1>.*?<h2[^>]*>(.*?)</h2>\s*<p>(.*?)</p>~s', $html, $copy ) ) { return $html; }
    $cards = jinan_home_exhibit_plates();
    if ( ! $cards ) { return $html; }
    $services = array();
    preg_match_all( '~<div class="studio-feature">(.*?)</div>~s', $html, $services );
    $lines = explode( ',', wp_strip_all_tags( $copy[2] ), 2 );
    $intro = preg_split( '~(?<=\.)\s+~u', $copy[3], 2 );
    ob_start(); ?>
    <section class="atelier-hero hero hero--film<?php echo ! empty( $cards[0]['tour'] ) ? ' has-panorama' : ''; ?>" data-enter aria-labelledby="atelier-headline">
        <div class="atelier-spread wrap">
            <div class="hero-text atelier-cover">
            <div class="atelier-intro" id="atelier-intro">
                <div class="atelier-title">
                    <h1 id="atelier-headline"><span class="atelier-eyebrow"><span aria-hidden="true"></span>Studio arsitektur Islami</span> <?php echo esc_html( $lines[0] ); ?><?php if ( isset( $lines[1] ) ) : ?>, <br><em><?php echo esc_html( trim( $lines[1] ) ); ?></em><?php endif; ?></h1>
                </div>
                <div class="atelier-summary">
                    <p class="atelier-lead"><?php echo wp_kses_post( $intro[0] ); ?></p>
                    <a class="atelier-primary btn" href="#portofolio">Jelajahi portofolio <span aria-hidden="true"><i class="ja-arrow ja-arrow-down" aria-hidden="true"></i></span></a>
                </div>
            </div>
            <div class="atelier-exhibit" data-exhibit>
                <div class="atelier-arch">
                    <?php foreach ( $cards as $index => $plate ) : ?>
                        <?php if ( $index ) : ?><template data-exhibit-template><?php endif; ?>
                        <?php if ( ! empty( $plate['tour'] ) ) : ?>
                        <div class="atelier-plate atelier-tour-cover">
                            <?php
                            echo $plate['poster']; // WordPress project photograph, visible while Kuula starts.
                            $tour_frame = sprintf( '<iframe src="%s" title="%s" allow="xr-spatial-tracking; gyroscope; accelerometer; fullscreen" allowfullscreen></iframe>',
                                esc_url( add_query_arg( array( 'thumbs' => '0', 'inst' => '0', 'zoom' => '0' ), $plate['tour'] ) ), esc_attr( 'Tur 360° · ' . $plate['title'] ) );
                            ?>
                            <template data-live-tour><?php echo $tour_frame; ?></template>
                            <noscript><?php echo $tour_frame; ?></noscript>
                        </div>
                        <?php else : ?>
                        <a class="atelier-plate" href="<?php echo esc_url( $plate['url'] ); ?>">
                            <?php echo $plate['image']; // Generated by WordPress attachment helpers. ?>
                            <div class="atelier-project-label"><span><small><?php echo esc_html( $plate['label'] ); ?></small><strong><?php echo esc_html( $plate['title'] ); ?></strong></span><b aria-hidden="true"><i class="ja-arrow ja-arrow-up" aria-hidden="true"></i></b></div>
                        </a>
                        <?php endif; ?>
                        <?php if ( $index ) : ?></template><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php if ( ! empty( $cards[0]['tour'] ) ) : ?>
                <button class="atelier-panorama-toggle" type="button" aria-controls="atelier-intro" aria-expanded="true" hidden>Sembunyikan teks</button>
                <?php endif; ?>
                <noscript><ul class="atelier-exhibit-links"><?php foreach ( array_slice( $cards, 1 ) as $plate ) : ?><li><a href="<?php echo esc_url( $plate['url'] ); ?>"><?php echo esc_html( $plate['title'] ); ?></a></li><?php endforeach; ?></ul></noscript>
                <div class="atelier-exhibit-bar">
                    <?php if ( ! empty( $cards[0]['tour'] ) ) : ?>
                    <div class="atelier-tour-credit">
                        <div><span class="atelier-tour-kicker">Tur virtual 360°</span>
                            <a class="atelier-tour-source" href="<?php echo esc_url( $cards[0]['tour'] ); ?>" target="_blank" rel="noopener" aria-label="Buka tur asli di Kuula">Kuula <i class="ja-arrow ja-arrow-up" aria-hidden="true"></i></a></div>
                        <a class="atelier-tour-name" href="<?php echo esc_url( $cards[0]['url'] ); ?>"><?php echo esc_html( $cards[0]['title'] ); ?></a>
                    </div>
                    <?php endif; ?>
                    <div class="atelier-switch" hidden><span data-exhibit-position aria-live="polite">01 / <?php echo esc_html( sprintf( '%02d', count( $cards ) ) ); ?></span>
                        <button type="button" data-direction="-1" aria-label="Foto sebelumnya"><i class="ja-arrow ja-arrow-left" aria-hidden="true"></i></button><button type="button" data-direction="1" aria-label="Foto berikutnya"><i class="ja-arrow ja-arrow-right" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </section>
    <?php if ( ! empty( $services[0] ) ) : ?>
    <section class="atelier-services" id="layanan"><div class="atelier-service-wrap wrap">
        <div class="atelier-service-intro"><h2>Layanan arsitektur</h2><?php if ( ! empty( $intro[1] ) ) : ?><p><?php echo wp_kses_post( $intro[1] ); ?></p><?php endif; ?></div>
        <div class="atelier-service-list"><?php foreach ( $services[0] as $i => $service ) :
            $tag = new WP_HTML_Tag_Processor( $service );
            $target = $tag->next_tag( 'a' ) ? (string) $tag->get_attribute( 'href' ) : '';
            $slug = basename( untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) ) );
            $photo = jinan_service_project( $slug ); ?>
            <article class="atelier-service-card">
                <?php if ( $photo ) :
                    $size = '(max-width:900px) 45vw, 23vw';
                    $image = get_the_post_thumbnail( $photo, 'large', array( 'alt' => get_the_title( $photo ), 'loading' => 'lazy', 'sizes' => $size ) ); ?>
                    <div class="atelier-service-photo"<?php if ( 0 === $i ) { echo ' data-moment="picture-develops"'; } ?>><?php echo jinan_picture( $image, get_the_post_thumbnail_url( $photo, 'large' ), array( 'square' => array( 'all', $size ) ), $size ); ?></div><?php endif; ?>
                <?php
                $labels = array( 'masjid' => 'Desain masjid', 'pondok-pesantren' => 'Desain pondok pesantren', 'sekolah' => 'Desain sekolah', 'asrama' => 'Desain asrama santri' );
                if ( isset( $labels[ $slug ] ) ) {
                    $service = preg_replace( '~(<a\b[^>]*>)[^<]*(</a>)~', '$1' . esc_html( $labels[ $slug ] ) . '$2', $service, 1 );
                }
                echo $service; ?>
            </article>
        <?php endforeach; ?></div>
    </div></section>
    <?php endif;
    return ob_get_clean();
}

function jinan_home_portfolio( $items, $limit ) {
    $terms = get_terms( array( 'taxonomy' => 'kategori', 'hide_empty' => true ) );
    if ( is_wp_error( $terms ) ) { $terms = array(); }
    $rendered = array_fill_keys( wp_list_pluck( $items, 'ID' ), true );
    ob_start(); ?>
    <div class="atelier-portfolio" data-portfolio>
        <nav class="folio-filter" aria-label="Filter proyek"><a data-filter="all" aria-current="true" href="<?php echo esc_url( get_post_type_archive_link( 'projects' ) ); ?>">Semua</a>
        <?php foreach ( $terms as $term ) : ?>
            <a data-filter="<?php echo esc_attr( $term->slug ); ?>" href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
        <?php endforeach; ?></nav>
        <div class="studio-grid atelier-project-grid" data-portfolio-results><?php foreach ( $items as $item ) { jinan_card( $item->ID, true ); } ?></div>
        <span class="screen-reader-text" data-portfolio-status role="status"></span>
        <?php foreach ( $terms as $term ) :
            $selected = get_posts( array( 'post_type' => 'projects', 'post_status' => 'publish', 'posts_per_page' => $limit, 'tax_query' => array( array( 'taxonomy' => 'kategori', 'terms' => $term->term_id ) ) ) ); ?>
            <template data-portfolio-term="<?php echo esc_attr( $term->slug ); ?>" data-projects="<?php echo esc_attr( implode( ',', wp_list_pluck( $selected, 'ID' ) ) ); ?>"><?php
                foreach ( $selected as $item ) {
                    if ( isset( $rendered[ $item->ID ] ) ) { continue; }
                    jinan_card( $item->ID, true );
                    $rendered[ $item->ID ] = true;
                }
            ?></template>
        <?php endforeach; ?>
    </div><?php return ob_get_clean();
}

// The hero block also renders the services section. Place the studio's strengths right after it.
add_filter( 'the_content', static function ( $content ) {
    if ( ! is_front_page() || ! in_the_loop() || ! is_main_query() || ! has_blocks( $content ) ) { return $content; }
    $blocks = parse_blocks( $content );
    $changed = false;
    $sections = array();
    foreach ( $blocks as $index => $block ) {
        if ( 'core/group' === $block['blockName'] && ! empty( $block['attrs']['className'] ) ) {
            $sections[ $block['attrs']['className'] ] ??= $index;
        }
    }

    $hero = $sections['studio-hero'] ?? null;
    $practice = $sections['studio-section studio-about'] ?? null;
    $stats = $sections['studio-section studio-stats'] ?? null;
    if ( isset( $practice, $stats ) && ! empty( $blocks[ $practice ]['innerContent'] ) ) {
        // Some saved homepages place the figures after the portfolio block.
        $blocks[ $practice ]['innerBlocks'][] = $blocks[ $stats ];
        array_splice( $blocks[ $practice ]['innerContent'], -1, 0, array( null ) );
        unset( $blocks[ $stats ] );
        $changed = true;
    }
    if ( isset( $hero, $practice ) ) {
        $section = $blocks[ $practice ];
        unset( $blocks[ $practice ] );
        $hero_position = array_search( $hero, array_keys( $blocks ), true );
        array_splice( $blocks, $hero_position + 1, 0, array( $section ) );
        $changed = true;
    }

    // Keep the consultation button with its original section.
    $previous = null;
    foreach ( $blocks as $index => $block ) {
        if ( empty( $block['blockName'] ) ) { continue; }
        if ( null !== $previous && 'studio-consult-action' === ( $block['attrs']['className'] ?? '' )
             && 'studio-section studio-consult' === ( $blocks[ $previous ]['attrs']['className'] ?? '' )
             && 'core/group' === $blocks[ $previous ]['blockName'] && ! empty( $blocks[ $previous ]['innerContent'] ) ) {
            $blocks[ $previous ]['innerBlocks'][] = $block;
            array_splice( $blocks[ $previous ]['innerContent'], -1, 0, array( null ) );
            unset( $blocks[ $index ] );
            $changed = true;
            continue;
        }
        $previous = $index;
    }
    return $changed ? serialize_blocks( $blocks ) : $content;
}, 8 );

add_filter( 'render_block_core/group', static function ( $html, $block ) {
    if ( ! is_front_page() || is_admin() || ! in_the_loop() ) { return $html; }
    $class = $block['attrs']['className'] ?? '';
    if ( 'studio-hero' === $class ) { return jinan_home_hero( $html ); }
    if ( 'studio-section studio-reviews' === $class ) { $html = jinan_testimonial_films( $html ); }
    if ( in_array( $class, array( 'studio-section studio-about', 'studio-section studio-reviews' ), true ) ) {
        $group = new WP_HTML_Tag_Processor( $html );
        if ( $group->next_tag() ) {
            $group->add_class( 'jinan-relief' );
            if ( 'studio-section studio-reviews' === $class && ! $group->get_attribute( 'id' ) ) {
                $group->set_attribute( 'id', 'testimoni' );
            }
        }
        $html = $group->get_updated_html();
    }
    if ( 'studio-section' === $class && ( str_contains( $html, 'data-portfolio-results' ) || str_contains( $html, '[jinan_list type="projects"' ) ) ) {
        $tag = new WP_HTML_Tag_Processor( $html );
        if ( $tag->next_tag() ) { $tag->set_attribute( 'id', 'portofolio' ); $tag->add_class( 'atelier-folio-section' ); }
        $html = $tag->get_updated_html();
    }
    if ( str_contains( $class, 'studio-consult' ) && ! str_contains( $class, 'action' ) ) {
        $html = preg_replace( '~<h3([^>]*)>(.*?)</h3>~s', '<h2$1>$2</h2>', $html, 1 );
        $html = preg_replace( '~<p>\s*</p>~', '', $html );
        $project = jinan_home_project( 'masjid-qanaah' );
        if ( $project ) {
            $photo = get_the_post_thumbnail( $project, '1536x1536', array( 'alt' => get_the_title( $project ), 'sizes' => '(max-width:700px) 92vw, 55vw', 'loading' => 'lazy' ) );
            $photo = jinan_picture( $photo, get_the_post_thumbnail_url( $project, '1536x1536' ), array( 'landscape' => array( 'all', '(max-width:700px) 92vw, 50vw' ) ) );
            $html = preg_replace( '~</div>(\s*)</div>\s*$~', '<a class="consult-project" href="' . esc_url( get_permalink( $project ) ) . '">' . $photo . '<span>' . esc_html( get_the_title( $project ) ) . ' <i class="ja-arrow ja-arrow-up" aria-hidden="true"></i></span></a></div>$1</div>', $html, 1 );
        }
        $html = preg_replace( '~<span\b[^>]*>([^<]+)</span>~s', '<p class="atelier-statement" data-moment="word-highlight">$1</p>', $html, 1, $matched );
        if ( ! $matched ) {
            $html = preg_replace( '~<(h[2-4])([^>]*)>(.*?)</\1>~s', '<$1$2 data-moment="word-highlight">$3</$1>', $html, 1 );
        }
        if ( str_contains( $html, 'class="consult-project"' ) ) {
            $html = preg_replace( '~(<h2\b.*?)(<a class="consult-project")~s', '<div class="consult-copy">$1</div>$2', $html, 1 );
        }
    }
    if ( in_array( 'studio-section', explode( ' ', $class ), true ) ) {
        if ( 'studio-section studio-stats' !== $class ) {
            $html = preg_replace( '~^(\s*)<div\b~', '$1<section', $html, 1 );
            $html = preg_replace( '~</div>(\s*)$~', '</section>$1', $html, 1 );
            $wrapping = new WP_HTML_Tag_Processor( $html );
            if ( $wrapping->next_tag( 'section' ) && $wrapping->next_tag( array( 'class_name' => 'wp-block-group__inner-container' ) ) ) {
                $wrapping->add_class( 'wrap' );
                $html = $wrapping->get_updated_html();
            }
        }
    }
    return 'studio-section studio-about' === $class ? jinan_practice_section( $html ) : $html;
}, 20, 2 );

