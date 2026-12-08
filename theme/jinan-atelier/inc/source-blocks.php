<?php
defined( 'ABSPATH' ) || exit;

function jinan_source_nodes( $id ) {
    $nodes = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
    return is_array( $nodes ) ? $nodes : array();
}
function jinan_source_find( $nodes, $type ) {
    $out = array();
    foreach ( $nodes as $node ) {
        if ( ( $node['widgetType'] ?? '' ) === $type ) { $out[] = $node; }
        $out = array_merge( $out, jinan_source_find( $node['elements'] ?? array(), $type ) );
    }
    return $out;
}
function jinan_source_html( $html ) { return $html ? "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->\n" : ''; }
function jinan_source_short( $code ) { return "<!-- wp:shortcode -->\n" . $code . "\n<!-- /wp:shortcode -->\n"; }
function jinan_source_group( $class, $inner ) {
    if ( '' === trim( $inner ) ) { return ''; }
    return '<!-- wp:group ' . wp_json_encode( array( 'className' => $class ) ) . ' --><div class="wp-block-group ' . esc_attr( $class ) . '">' . $inner . '</div><!-- /wp:group -->';
}
function jinan_source_img( $id, $priority = false ) {
    if ( ! absint( $id ) ) { return ''; }
    return jinan_source_short( '[jinan_image id="' . absint( $id ) . '" size="' . ( $priority ? 'full' : 'large' ) . '"' . ( $priority ? ' priority="high"' : '' ) . ']' );
}
function jinan_source_link( $text, $url, $class = '' ) {
    $url = preg_replace( '~^http://wa\.me/~', 'https://wa.me/', trim( (string) $url ) );
    return $url ? '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . $text . '</a>' : $text;
}
function jinan_source_button( $s ) { return jinan_source_html( jinan_source_link( esc_html( $s['text'] ?? '' ), $s['link']['url'] ?? '', 'studio-button' ) ); }
function jinan_source_heading( $text, $level = 2 ) {
    $level = min( 6, max( 1, intval( $level ) ) );
    if ( preg_match( '/<(?:h[1-6]|p)\b/i', $text ) ) { return jinan_source_html( wp_kses_post( $text ) ); }
    return '<!-- wp:heading ' . wp_json_encode( array( 'level' => $level ) ) . ' --><h' . $level . ' class="wp-block-heading">' . wp_kses_post( $text ) . '</h' . $level . '><!-- /wp:heading -->';
}
function jinan_source_widget( $n, &$options = array(), $post_id = 0 ) {
    $s = $n['settings']; $type = $n['widgetType']; $id = $n['id'];
    switch ( $type ) {
        case 'heading':
            if ( in_array( $id, array( 'f22a966', 'c6b8822' ), true ) ) { return jinan_source_html( '<p class="studio-kicker">' . esc_html( $s['title'] ) . '</p>' ); }
            return jinan_source_heading( $s['title'] ?? '', (int) substr( $s['header_size'] ?? 'h2', 1 ) ?: 2 );
        case 'text-editor':
            if ( ! isset( $s['editor'] ) ) {
                // An inherited widget default was visible on the original public page.
                if ( ! class_exists( '\Elementor\Plugin' ) ) { throw new RuntimeException( 'Source text requires widget defaults.' ); }
                $widget = \Elementor\Plugin::instance()->widgets_manager->get_widget_types( 'text-editor' );
                $control = $widget ? $widget->get_controls( 'editor' ) : null;
                if ( ! isset( $control['default'] ) ) { throw new RuntimeException( 'Cannot read the source text for widget ' . $id ); }
                $s['editor'] = $control['default'];
            }
            return jinan_source_html( wp_kses_post( wpautop( $s['editor'] ) ) );
        case 'image':
            return jinan_source_img( $s['image']['id'] ?? 0 );
        case 'button':
            return jinan_source_button( $s );
        case 'icon-box':
            $title = wp_kses_post( $s['title_text'] ?? '' );
            $url = $s['link']['url'] ?? '';
            $service = array( 'd254782' => 'masjid', 'b60bf67' => 'pondok-pesantren', 'abbe478' => 'sekolah', '8ec17bb' => 'asrama' );
            if ( isset( $service[ $id ] ) ) {
                $term = get_term_by( 'slug', $service[ $id ], 'kategori' );
                if ( $term ) { $url = get_term_link( $term ); }
            }
            $extra = '';
            if ( 'd797569' === $id ) {
                $tour = get_page_by_path( 'interior-maktabah-pp-dalwa-2', OBJECT, 'projects' );
                if ( $tour && str_contains( $tour->post_content, 'kuula.co' ) ) { $extra = jinan_source_link( 'Jelajahi tur virtual', get_permalink( $tour ) . '#tur-virtual', 'studio-text-link' ); }
            }
            return jinan_source_html( '<div class="studio-feature"><h3>' . jinan_source_link( $title, $url ) . '</h3><p>' . wp_kses_post( $s['description_text'] ?? '' ) . '</p>' . $extra . '</div>' );
        case 'icon-list':
            $list = '';
            foreach ( $s['icon_list'] ?? array() as $item ) {
                $list .= '<li>' . jinan_source_link( wp_kses_post( $item['text'] ), $item['link']['url'] ?? '' ) . '</li>';
            }
            return jinan_source_html( '<ul class="studio-links">' . $list . '</ul>' );
        case 'social-icons':
            $links = '';
            foreach ( $s['social_icon_list'] ?? array() as $item ) {
                $url = $item['link']['url'] ?? '';
                if ( ! $url ) { continue; }
                $host = preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
                $links .= '<li>' . jinan_source_link( esc_html( ucfirst( explode( '.', $host )[0] ) ), $url ) . '</li>';
            }
            return jinan_source_html( '<ul class="studio-links">' . $links . '</ul>' );
        case 'counter':
            $value = $s['ending_number'] ?? 100;
            return jinan_source_html( '<div class="studio-stat"><strong><span data-count="' . esc_attr( $value ) . '">' . esc_html( $value ) . '</span>' . esc_html( $s['suffix'] ?? '' ) . '</strong><span>' . esc_html( $s['title'] ?? '' ) . '</span></div>' );
        case 'image-carousel':
            $ids = array_filter( array_map( 'absint', wp_list_pluck( $s['carousel'] ?? array(), 'id' ) ) );
            if ( 'f46b807' === $id ) {
                $html = '';
                foreach ( $ids as $logo ) { $html .= wp_get_attachment_image( $logo, 'medium', false, array( 'loading' => 'lazy' ) ); }
                return jinan_source_html( '<div class="studio-logos">' . $html . '</div>' );
            }
            return jinan_source_short( '[jinan_gallery layout="slider" ids="' . implode( ',', $ids ) . '"]' );
        case 'loop-grid':
            return jinan_source_short( '[jinan_list type="projects" count="6"]' ) . jinan_source_html( jinan_source_link( 'Lihat semua proyek', get_post_type_archive_link( 'projects' ), 'studio-text-link' ) );
        case 'posts':
            return jinan_source_short( '[jinan_list type="post" count="' . absint( $s['posts_per_page'] ?? 4 ) . '"]' );
        case 'divider':
            return 'line_text' === ( $s['look'] ?? '' ) ? jinan_source_heading( $s['text'] ) : '';
        case 'spacer': return '';
        case 'form':
            $fields = array();
            foreach ( $s['form_fields'] as $field ) {
                $fields[] = array( 'label' => $field['field_label'], 'name' => 'form_fields[' . sanitize_key( $field['custom_id'] ) . ']', 'type' => $field['field_type'] ?? 'text', 'required' => ! empty( $field['required'] ) );
            }
            $options['jinan_contact_form'] = array( 'fields' => $fields, 'submit' => $s['button_text'] ?? 'Kirim', 'hidden' => array( 'post_id' => $post_id, 'form_id' => $id, 'queried_id' => $post_id, 'referer_title' => get_the_title( $post_id ) . ' - ' . get_bloginfo( 'name' ) ) );
            return jinan_source_short( '[jinan_contact_form]' );
        case 'google_maps':
            $src = 'https://maps.google.com/maps?q=' . rawurlencode( $s['address'] ?? '' ) . '&t=m&z=' . absint( $s['zoom']['size'] ?? 14 ) . '&output=embed&iwloc=near';
            return jinan_source_html( '<iframe loading="lazy" title="' . esc_attr( $s['address'] ?? 'Google Maps' ) . '" src="' . esc_url( $src ) . '" width="800" height="440"></iframe>' );
        case 'elementskit-accordion':
            $html = '';
            foreach ( $s['ekit_accordion_items'] ?? array() as $item ) { $html .= '<details class="studio-accordion"><summary>' . esc_html( $item['acc_title'] ) . '</summary>' . wp_kses_post( $item['acc_content'] ?? '' ) . '</details>'; }
            return jinan_source_html( $html );
        case 'elementskit-team':
            return jinan_source_img( $s['ekit_team_image']['id'] ?? 0 ) . jinan_source_html( wp_kses_post( implode( ' ', array_filter( array( $s['ekit_team_name'] ?? '', $s['ekit_team_position'] ?? '', $s['ekit_team_short_description'] ?? '', $s['ekit_team_description'] ?? '' ) ) ) ) );
        case 'elementskit-video':
        case 'video':
            $url = $s['youtube_url'] ?? $s['ekit_video_popup_url'] ?? '';
            if ( is_array( $url ) ) { $url = $url['url'] ?? ''; }
            return $url ? jinan_source_html( '<div class="studio-video">' . jinan_source_link( 'Putar video', $url, 'studio-video-link' ) . '</div>' ) : '';
        default:
            throw new RuntimeException( 'Unmapped widget: ' . $type . ' (' . $id . ')' );
    }
}
function jinan_source_convert( $nodes, $depth = 0, &$options = array(), $post_id = 0 ) {
    $classes = array(
        '0e6dabe'=>'studio-hero','a523958'=>'studio-hero-copy','050d4dc'=>'studio-services',
        '7782b1a'=>'studio-section studio-about','18b5687'=>'studio-section','548d3ad'=>'studio-section studio-stats',
        '89da2a8'=>'studio-section studio-reviews','790346f'=>'studio-videos','ccc91e6'=>'studio-section',
        '2729ddd'=>'studio-section studio-consult','02a056a'=>'studio-consult-action',
        'e060543'=>'studio-team','577e9de'=>'studio-footer-columns','3a0f29c'=>'studio-footer-cta','321f663'=>'studio-footer-base',
    );
    $out = '';
    foreach ( $nodes as $n ) {
        // The Indonesian roster was hidden on every device. The English roster belongs to the demo kit.
        if ( in_array( $n['id'], array( 'e697aba', '75dc6ce3' ), true ) ) { continue; }
        if ( isset( $n['widgetType'] ) ) { $out .= jinan_source_widget( $n, $options, $post_id ); continue; }
        $s = $n['settings']; $id = $n['id']; $class = $classes[ $id ] ?? ( 0 === $depth ? 'studio-section' : 'studio-group' );
        $children = jinan_source_convert( $n['elements'] ?? array(), $depth + 1, $options, $post_id );
        if ( '0e6dabe' === $id ) {
            $images = wp_list_pluck( $s['background_slideshow_gallery'] ?? array(), 'id' );
            if ( $images ) {
                $options['jinan_hero_images'] = array_map( 'absint', $images );
                $children = jinan_source_short( '[jinan_hero]' ) . $children;
            }
        } elseif ( ! empty( $s['background_image']['id'] ) && ! in_array( $id, array( '7782b1a','89da2a8' ), true ) ) {
            $children = jinan_source_group( 'studio-section-image', jinan_source_img( $s['background_image']['id'] ) ) . $children;
        }
        if ( trim( $children ) ) { $out .= jinan_source_group( $class, $children ); }
    }
    return $out;
}
