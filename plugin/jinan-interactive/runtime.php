<?php
defined( 'ABSPATH' ) || exit;

function jinan_module( $entry ) {
    static $manifest;
    if ( null === $manifest ) {
        $path = __DIR__ . '/dist/.vite/manifest.json';
        $manifest = is_readable( $path ) ? json_decode( file_get_contents( $path ), true ) : array();
    }
    if ( isset( $manifest[ $entry ]['file'] ) ) {
        $file = $manifest[ $entry ]['file'];
        wp_enqueue_script_module( 'jinan-' . basename( $entry ), jinan_interactive_asset_url( $file ), array(), null );
    }
}
add_action( 'wp_enqueue_scripts', static function () {
    if ( 'jinan-atelier' === get_template() ) { jinan_module( 'src/motion.ts' ); }
    if ( is_front_page() || is_singular( 'projects' ) || is_page( array( 'contact-us', 'kontak-kami', 'tentang-kami' ) ) ) {
        jinan_module( 'src/studio.ts' );
    }
} );

function jinan_gallery_html( $atts ) {
    $args = shortcode_atts( array( 'ids' => '', 'layout' => 'grid' ), $atts );
    $ids = wp_parse_id_list( $args['ids'] );
    if ( ! $ids ) { return ''; }
    jinan_module( 'src/studio.ts' );
    $slider = 'slider' === $args['layout'];
    if ( $slider && is_front_page() && function_exists( 'jinan_testimonial_stories' ) ) {
        $stories = jinan_testimonial_stories( $ids );
        if ( '' !== $stories ) { return $stories; }
    }
    ob_start(); ?>
    <div class="studio-gallery <?php echo $slider ? 'is-slider' : ''; ?>" data-jinan-gallery>
        <div class="studio-gallery-track" <?php if ( $slider ) { echo 'data-lenis-prevent-horizontal tabindex="0" role="region" aria-label="Galeri testimoni"'; } ?>>
            <?php foreach ( $ids as $id ) :
                $src = wp_get_attachment_image_url( $id, 'full' );
                if ( ! $src ) { continue; } ?>
                <a class="studio-frame" href="<?php echo esc_url( $src ); ?>" data-photo data-thumb="<?php echo esc_url( wp_get_attachment_image_url( $id, 'thumbnail' ) ); ?>" aria-label="<?php echo esc_attr( 'Perbesar ' . get_the_title( $id ) ); ?>"><?php echo wp_get_attachment_image( $id, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => $slider ? '(max-width: 700px) 74vw, (max-width: 1000px) 36vw, 28vw' : '(max-width: 640px) 90vw, 33vw' ) ); ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ( $slider ) : ?><div class="studio-slider-controls" hidden><button type="button" data-scroll="-1" aria-label="Testimoni sebelumnya"><i class="ja-arrow ja-arrow-left" aria-hidden="true"></i></button><button type="button" data-scroll="1" aria-label="Testimoni berikutnya"><i class="ja-arrow ja-arrow-right" aria-hidden="true"></i></button></div><?php endif; ?>
    </div>
    <?php return ob_get_clean();
}
add_shortcode( 'jinan_gallery', 'jinan_gallery_html' );

add_shortcode( 'jinan_image', static function ( $atts ) {
    $args = shortcode_atts( array( 'id' => 0, 'size' => 'large', 'priority' => 'normal' ), $atts );
    $first = 'high' === $args['priority'];
    return wp_get_attachment_image( absint( $args['id'] ), sanitize_key( $args['size'] ), false, array(
        'loading' => $first ? 'eager' : 'lazy', 'fetchpriority' => $first ? 'high' : 'auto',
        'sizes' => $first ? '100vw' : '(max-width: 720px) 100vw, 60vw',
    ) );
} );

add_shortcode( 'jinan_list', static function ( $atts ) {
    if ( ! function_exists( 'jinan_card' ) ) { return ''; }
    $args = shortcode_atts( array( 'type' => 'projects', 'count' => 6 ), $atts );
    $type = 'post' === $args['type'] ? 'post' : 'projects';
    $items = get_posts( array( 'post_type' => $type, 'posts_per_page' => min( 12, max( 1, absint( $args['count'] ) ) ), 'post_status' => 'publish' ) );
    if ( 'projects' === $type && is_front_page() && function_exists( 'jinan_home_portfolio' ) ) {
        return jinan_home_portfolio( $items, count( $items ) ?: 6 );
    }
    if ( 'post' === $type && is_front_page() && count( $items ) > 1 ) {
        ob_start();
        echo '<div class="studio-journal"><div class="journal-lead">';
        jinan_card( $items[0]->ID );
        echo '</div><div class="journal-list">';
        foreach ( array_slice( $items, 1 ) as $item ) { jinan_card( $item->ID ); }
        echo '</div></div>';
        return ob_get_clean();
    }
    ob_start();
    echo '<div class="studio-grid">';
    foreach ( $items as $item ) { jinan_card( $item->ID, 'projects' === $type ); }
    echo '</div>';
    return ob_get_clean();
} );

add_shortcode( 'jinan_contact_form', static function () {
    $data = get_option( 'jinan_contact_form' );
    if ( ! is_array( $data ) || empty( $data['fields'] ) ) { return ''; }
    jinan_module( 'src/studio.ts' );
    ob_start(); ?>
    <form class="studio-form" method="post" data-jinan-form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
        <input type="hidden" name="action" value="elementor_pro_forms_send_form">
        <?php foreach ( $data['hidden'] as $key => $value ) : ?><input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>"><?php endforeach; ?>
        <?php foreach ( $data['fields'] as $field ) :
            $name = $field['name']; $required = $field['required'] ? ' required' : ''; ?>
            <label><?php echo esc_html( $field['label'] ); ?>
            <?php if ( 'textarea' === $field['type'] ) : ?><textarea name="<?php echo esc_attr( $name ); ?>"<?php echo $required; ?>></textarea>
            <?php else : ?><input type="<?php echo esc_attr( $field['type'] ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $required; ?>><?php endif; ?></label>
        <?php endforeach; ?>
        <button class="studio-button" type="submit"><?php echo esc_html( $data['submit'] ); ?></button>
        <p role="status" aria-live="polite"></p>
    </form>
    <?php return ob_get_clean();
} );

function jinan_hero_source( $id, $first = false, $attributes = array() ) {
    $attr = array( 'loading' => 'eager', 'fetchpriority' => $first ? 'high' : 'auto', 'sizes' => '100vw' );
    $variants = get_post_meta( $id, '_jinan_hero_webp', true );
    if ( is_array( $variants ) && $variants ) {
        $uploads = wp_get_upload_dir();
        $srcset = array();
        foreach ( $variants as $width => $path ) {
            $srcset[] = $uploads['baseurl'] . '/' . $path . ' ' . absint( $width ) . 'w';
        }
        $attr['srcset'] = implode( ', ', $srcset );
        $attr['src'] = $uploads['baseurl'] . '/' . end( $variants );
    }
    return wp_get_attachment_image( $id, 'full', false, array_merge( $attr, $attributes ) );
}

add_shortcode( 'jinan_hero', static function () {
    $ids = wp_parse_id_list( get_option( 'jinan_hero_images', array() ) );
    if ( ! $ids ) { return ''; }
    $first = array_shift( $ids );
    $html = '<div class="studio-hero-image" data-hero-slides>' . jinan_hero_source( $first, true );
    foreach ( $ids as $id ) {
        $html .= '<template>' . jinan_hero_source( $id ) . '</template>';
    }
    return $html . '</div><div class="studio-hero-controls" hidden><button type="button" data-hero-step="-1" aria-label="Gambar arsitektur sebelumnya"><i class="ja-arrow ja-arrow-left" aria-hidden="true"></i></button><button type="button" data-hero-step="1" aria-label="Gambar arsitektur berikutnya"><i class="ja-arrow ja-arrow-right" aria-hidden="true"></i></button><span class="screen-reader-text" aria-live="polite"></span></div>';
} );
