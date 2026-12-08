<?php
$id = get_the_ID();
$terms = jinan_project_terms( $id );
$fields = array( 'client_name' => 'Klien', 'location' => 'Lokasi', 'year' => 'Tahun', 'style' => 'Gaya' );
?>
<article class="studio-project studio-wrap">
    <nav class="studio-breadcrumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( get_post_type_archive_link( 'projects' ) ); ?>">Portofolio</a>
        <?php foreach ( $terms as $term ) : ?><span aria-hidden="true"> / </span><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a><?php endforeach; ?>
    </nav>
    <header class="studio-project-heading"><h1><?php the_title(); ?></h1>
    <dl class="studio-specs"><?php foreach ( $fields as $field => $label ) :
        $value = get_post_meta( $id, $field, true );
        if ( is_string( $value ) && '' !== trim( $value ) ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endif;
    endforeach; ?></dl></header>
    <?php if ( has_post_thumbnail() ) {
        $sizes = '(max-width: 1560px) 92vw, 1440px';
        $cover = get_the_post_thumbnail( $id, 'full', array( 'class' => 'studio-project-cover', 'fetchpriority' => 'high', 'sizes' => $sizes ) );
        echo jinan_picture( $cover, get_the_post_thumbnail_url( $id, 'full' ), array(), $sizes );
    } ?>
    <div class="studio-prose"><?php
        $anchor_vr = static function ( $content ) {
            return preg_replace_callback( '~<iframe\b[^>]*src=["\'](https://kuula\.co/[^"\']+)["\'][^>]*>\s*</iframe>~i', static function ( $match ) {
                $frame = new WP_HTML_Tag_Processor( $match[0] );
                $frame->next_tag( 'iframe' );
                $frame->set_attribute( 'loading', 'lazy' );
                $frame->set_attribute( 'title', 'Tur virtual · ' . get_the_title() );
                $url = html_entity_decode( $match[1], ENT_QUOTES );
                $frame->set_attribute( 'src', add_query_arg( 'zoom', '0', $url ) );
                return '<figure class="studio-vr" id="tur-virtual"><h2>Tur virtual</h2><span role="status" hidden>Memuat tur…</span><div class="studio-panorama-window">' . $frame->get_updated_html() . '</div><figcaption><a href="' . esc_url( $url ) . '">Buka tur di Kuula</a></figcaption></figure>';
            }, $content, 1 );
        };
        add_filter( 'the_content', $anchor_vr, 99 );
        jinan_template_content();
        remove_filter( 'the_content', $anchor_vr, 99 );
    ?></div>
    <?php
    $gallery = get_post_meta( $id, 'project_gallery', true );
    if ( is_array( $gallery ) ) { $gallery = implode( ',', array_map( 'absint', $gallery ) ); }
    if ( $gallery && shortcode_exists( 'jinan_gallery' ) ) { echo '<div id="galeri-proyek">' . do_shortcode( '[jinan_gallery ids="' . esc_attr( $gallery ) . '"]' ) . '</div>'; }
    jinan_pattern( 'project_cta' );
    if ( $terms ) {
        $related = get_posts( array( 'post_type' => 'projects', 'posts_per_page' => 3, 'post__not_in' => array( $id ), 'tax_query' => array( array( 'taxonomy' => 'kategori', 'terms' => wp_list_pluck( $terms, 'term_id' ) ) ) ) );
        if ( $related ) {
            echo '<section class="studio-related"><h2>Proyek terkait</h2><div class="studio-grid">';
            foreach ( $related as $item ) { jinan_card( $item->ID, true ); }
            echo '</div></section>';
        }
    }
    ?>
</article>
