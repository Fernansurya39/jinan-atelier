<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/source-compat.php';

// The dashboard ZIP includes the same runtime used by the companion plugin.
if ( ! function_exists( 'jinan_module' ) && is_readable( __DIR__ . '/inc/interactive/runtime.php' ) ) {
    function jinan_interactive_asset_url( $file ) {
        return get_parent_theme_file_uri( 'inc/interactive/dist/' . $file );
    }
    require_once __DIR__ . '/inc/interactive/runtime.php';
}

add_action( 'after_setup_theme', static function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    register_nav_menus( array( 'primary' => 'Navigasi utama' ) );
} );

add_action( 'wp_enqueue_scripts', static function () {
    $style = is_front_page() ? 'assets/site-home.min.css' : 'assets/site.min.css';
    wp_enqueue_style( 'jinan-brand', get_theme_file_uri( $style ), array(), filemtime( get_theme_file_path( $style ) ) );
    wp_enqueue_script( 'jinan-navigation', get_theme_file_uri( 'assets/navigation.js' ), array(), filemtime( get_theme_file_path( 'assets/navigation.js' ) ), true );
    wp_enqueue_script( 'jinan-effects', get_theme_file_uri( 'assets/effects.js' ), array(), filemtime( get_theme_file_path( 'assets/effects.js' ) ), true );
} );

add_filter( 'wp_preload_resources', static function ( $resources ) {
    $resources[] = array( 'href' => get_theme_file_uri( 'assets/fonts/domine-latin.woff2' ), 'as' => 'font', 'type' => 'font/woff2', 'crossorigin' => 'anonymous' );
    return $resources;
} );

add_action( 'wp_head', static function () {
    // Resolve the stored preference before WordPress paints the page.
    wp_print_inline_script_tag( file_get_contents( get_theme_file_path( 'assets/appearance.js' ) ), array( 'id' => 'jinan-appearance' ) );
}, 0 );

// Resolve only audited Media Library assets used by this template.
add_action( 'wp_enqueue_scripts', static function () {
    $assets = array();
    if ( is_front_page() || jinan_has_portfolio_masthead() || is_page( array( 'tentang-kami', 'cara-pemesanan' ) ) ) {
        $assets['arabesque'] = array( 2854, '2025/04/arabesque.webp', 'medium_large' );
    } elseif ( is_page( array( 'about-us', 'contact-us' ) ) ) {
        $assets['legacy-mark'] = array( 2948, '2025/04/bg_img2.png', 'full' );
        if ( is_page( 'about-us' ) ) { $assets['legacy-value'] = array( 2553, '2025/04/bg_img3.png', 'full' ); }
    }
    $tokens = '';
    $small_pattern = '';
    foreach ( $assets as $name => list( $id, $path, $size ) ) {
        if ( get_post_meta( $id, '_wp_attached_file', true ) !== $path ) { continue; }
        $url = wp_get_attachment_image_url( $id, $size );
        if ( 'arabesque' === $name ) { $url = jinan_renditions( $url )[640] ?? $url; }
        if ( $url ) { $tokens .= '--ja-' . $name . ':url(' . wp_json_encode( esc_url_raw( $url ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ');'; }
        if ( 'arabesque' === $name ) {
            $small_url = wp_get_attachment_image_url( $id, 'medium' );
            $small_url = jinan_renditions( $small_url )[360] ?? $small_url;
            if ( $small_url ) { $small_pattern = '@media(max-width:480px){:root{--ja-arabesque:url(' . wp_json_encode( esc_url_raw( $small_url ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ');}}'; }
        }
    }
    if ( $tokens ) { wp_add_inline_style( 'jinan-brand', ':root{' . $tokens . '}' . $small_pattern ); }
}, 11 );

add_filter( 'body_class', static function ( $classes ) {
    if ( is_page( 'kontak-kami' ) ) { $classes[] = 'jinan-contact'; }
    if ( is_page( 'tentang-kami' ) ) { $classes[] = 'jinan-profile'; }
    if ( is_page( array( 'tentang-kami', 'cara-pemesanan' ) ) ) { $classes[] = 'jinan-inner-arabesque'; }
    if ( is_page( 'about-us' ) ) { $classes[] = 'jinan-legacy-about'; }
    if ( is_page( 'contact-us' ) ) { $classes[] = 'jinan-legacy-contact'; }
    return $classes;
} );

function jinan_pattern_blocks( $key ) {
    static $patterns = array();
    if ( ! array_key_exists( $key, $patterns ) ) {
        $id = absint( get_option( 'jinan_pattern_' . $key ) );
        $pattern = $id ? get_post( $id ) : null;
        $patterns[ $key ] = $pattern && 'wp_block' === $pattern->post_type ? $pattern->post_content : jinan_source_pattern( $key );
    }
    return $patterns[ $key ];
}

function jinan_pattern( $key ) {
    $blocks = jinan_pattern_blocks( $key );
    if ( $blocks ) {
        $html = do_shortcode( do_blocks( $blocks ) );
        if ( 'footer' === $key ) {
            // Group each of the footer's link lists into a named navigation landmark.
            $html = preg_replace_callback( '~(<h4\b[^>]*>(.*?)</h4>)(\s*<ul class="studio-links">.*?</ul>)~s', static function ( $match ) {
                if ( ! str_contains( $match[3], '<a ' ) ) { return $match[0]; }
                return '<nav aria-label="' . esc_attr( wp_strip_all_tags( $match[2] ) . ' footer' ) . '">' . $match[0] . '</nav>';
            }, $html );
            $html = preg_replace( '~<h2\b[^>]*>(Copyright\s[^<]*)</h2>~i', '<small>$1</small>', $html );
        }
        // Distinguish the WhatsApp action from the contact-page navigation item.
        echo 'header_cta' === $key ? str_replace( '>Kontak Kami<', '>Konsultasi<', $html ) : $html;
    }
}

add_filter( 'nav_menu_item_title', static function ( $title, $item, $args, $depth ) {
    if ( 0 !== $depth || 'primary' !== ( $args->theme_location ?? '' ) ) { return $title; }
    $labels = array( 'Home' => 'Beranda', 'Projects' => 'Portofolio', 'Kontak kami' => 'Kontak', 'Tentang kami' => 'Tentang studio' );
    if ( 'studio-dock-links' === ( $args->menu_id ?? '' ) ) { $labels['Tentang kami'] = 'Studio'; }
    return $labels[ $title ] ?? $title;
}, 10, 4 );

add_filter( 'nav_menu_item_id', static function ( $id, $item, $args ) {
    return 'studio-dock-links' === ( $args->menu_id ?? '' ) ? '' : $id;
}, 10, 3 );

add_filter( 'nav_menu_link_attributes', static function ( $attrs, $item, $args ) {
    if ( 'studio-dock-links' !== ( $args->menu_id ?? '' ) ) { return $attrs; }
    $path = untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) );
    $archive = untrailingslashit( (string) wp_parse_url( get_post_type_archive_link( 'projects' ), PHP_URL_PATH ) );
    $attrs['data-symbol'] = 'page';
    if ( (int) $item->object_id === (int) get_option( 'page_on_front' ) ) {
        $attrs['data-symbol'] = 'home';
    } elseif ( $archive && $path === $archive ) {
        $attrs['data-symbol'] = 'projects';
        if ( is_post_type_archive( 'projects' ) ) { $attrs['aria-current'] = 'page'; }
        elseif ( is_singular( 'projects' ) || is_tax( 'kategori' ) ) { $attrs['aria-current'] = 'location'; }
    } elseif ( 'tentang-kami' === basename( $path ) ) {
        $attrs['data-symbol'] = 'studio';
    } elseif ( 'kontak-kami' === basename( $path ) ) {
        $attrs['data-symbol'] = 'contact';
    }
    return $attrs;
}, 10, 3 );

function jinan_project_terms( $id ) {
    $terms = get_the_terms( $id, 'kategori' );
    return $terms && ! is_wp_error( $terms ) ? $terms : array();
}

function jinan_has_portfolio_masthead() {
    return ! is_search() && ( is_post_type_archive( 'projects' ) || is_tax( 'kategori' ) );
}

function jinan_project_search_term( $slug ) {
    return is_string( $slug ) && '' !== $slug ? get_term_by( 'slug', sanitize_title( $slug ), 'kategori' ) : false;
}

function jinan_card( $id, $is_project = false, $archive = false ) {
    $heading = $archive ? 'h2' : 'h3';
    $title = get_the_title( $id );
    if ( $is_project && is_front_page() ) {
        $title = str_replace( array( 'PP. ', 'KH. ' ), array( 'Pondok Pesantren ', 'Kiai Haji ' ), $title );
    }
    $cover = get_post_thumbnail_id( $id );
    if ( ! $cover && ! $is_project && 'post' === get_post_type( $id ) ) {
        // Some published articles use an inline WordPress image as their opening photograph.
        $body = get_post_field( 'post_content', $id );
        if ( preg_match( '~<img\b[^>]*\bwp-image-([0-9]+)\b~i', $body, $match ) && wp_attachment_is_image( (int) $match[1] ) ) {
            $cover = (int) $match[1];
        }
    }
    $terms = $is_project ? jinan_project_terms( $id ) : array();
    $caption = $is_project ? implode( ' · ', wp_list_pluck( $terms, 'name' ) ) : get_the_date( '', $id );
    if ( is_search() ) {
        if ( $is_project ) {
            $caption = $caption ? 'Proyek · ' . $caption : 'Proyek';
        } elseif ( 'page' === get_post_type( $id ) ) {
            $caption = 'Halaman';
        } elseif ( 'post' === get_post_type( $id ) ) {
            $caption = 'Artikel · ' . $caption;
        }
    }
    ?>
    <article class="studio-card"<?php if ( $is_project && is_front_page() ) { printf( ' data-project-id="%d"', $id ); } ?>>
        <a href="<?php echo esc_url( get_permalink( $id ) ); ?>">
            <?php if ( $cover ) : ?>
                <div class="studio-frame"><?php
                $home_project = $is_project && is_front_page();
                $sizes = $home_project ? '(max-width:599px) 91vw, (max-width:999px) 44vw, (min-width:1600px) 464px, 30vw' : '(max-width:700px) 92vw, 50vw';
                $first = $archive && ! jinan_has_portfolio_masthead() && 0 === $GLOBALS['wp_query']->current_post;
                $image = wp_get_attachment_image( $cover, 'large', false, array( 'loading' => $first ? 'eager' : 'lazy', 'fetchpriority' => $first ? 'high' : 'auto', 'sizes' => $sizes ) );
                $frames = $home_project ? array( 'square' => array( 'all', 'auto, ' . $sizes ) ) : array();
                echo jinan_picture( $image, wp_get_attachment_image_url( $cover, 'large' ), $frames, $first ? $sizes : 'auto, ' . $sizes );
                ?></div>
            <?php endif; ?>
            <div class="studio-caption"><?php echo esc_html( $caption ); ?></div>
            <?php printf( '<%1$s>%2$s</%1$s>', $heading, esc_html( $title ) ); ?>
        </a>
    </article>
    <?php
}

function jinan_term_nav() {
    $terms = get_terms( array( 'taxonomy' => 'kategori', 'hide_empty' => true ) );
    if ( is_wp_error( $terms ) ) { return; }
    echo '<nav class="studio-filters" aria-label="Kategori proyek"><a ' . ( is_post_type_archive( 'projects' ) ? 'aria-current="page" ' : '' ) . 'href="' . esc_url( get_post_type_archive_link( 'projects' ) ) . '">Semua proyek</a>';
    foreach ( $terms as $term ) {
        $link = get_term_link( $term );
        if ( ! is_wp_error( $link ) ) {
            printf( '<a %shref="%s">%s</a>', is_tax( 'kategori', $term->slug ) ? 'aria-current="page" ' : '', esc_url( $link ), esc_html( $term->name ) );
        }
    }
    echo '</nav>';
}

add_filter( 'query_vars', static function ( $vars ) {
    $vars[] = 'kategori_proyek';
    return $vars;
} );

add_action( 'pre_get_posts', static function ( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) { return; }

    if ( $query->is_search() ) {
        $post_type = $query->get( 'post_type' );
        if ( 'projects' === $post_type ) {
            $slug = $query->get( 'kategori_proyek' );
            $term = jinan_project_search_term( $slug );
            if ( $term ) {
                $filter = array( 'taxonomy' => 'kategori', 'terms' => $term->term_id, 'include_children' => false );
                $tax_query = $query->get( 'tax_query' );
                $query->set( 'tax_query', $tax_query ? array( 'relation' => 'AND', $tax_query, $filter ) : array( $filter ) );
            } elseif ( '' !== $slug ) {
                $query->set( 'post__in', array( 0 ) );
            }
        } elseif ( empty( $post_type ) || 'any' === $post_type ) {
            $types = get_post_types( array( 'exclude_from_search' => false ) );
            $projects = get_post_type_object( 'projects' );
            if ( $projects && $projects->publicly_queryable ) {
                $types['projects'] = 'projects';
                $query->set( 'post_type', array_values( $types ) );
            }
        }
    } elseif ( $query->is_tax( 'kategori' ) ) {
        $query->set( 'post_type', 'projects' );
        $query->set( 'posts_per_page', $query->is_tax( 'kategori', 'masjid' ) ? 9 : 6 );
    }
} );

add_filter( 'render_block', static function ( $html ) {
    return str_replace( 'href="http://wa.me/', 'href="https://wa.me/', $html );
}, 99 );

require_once __DIR__ . '/editorial.php';
require_once __DIR__ . '/homepage.php';
require_once __DIR__ . '/practice.php';
require_once __DIR__ . '/testimonials.php';
require_once __DIR__ . '/renditions.php';

add_action( 'wp_enqueue_scripts', static function () {
    // The native project archive builds its own grid. Keep Jet's styles for custom archive descriptions.
    $plain_archive = is_post_type_archive( 'projects' ) && '' === trim( (string) get_post_type_object( 'projects' )->description );
    if ( $plain_archive || ( is_front_page() && ! has_block( 'jet-engine/listing-grid' ) && ! str_contains( (string) get_post_field( 'post_content', get_queried_object_id() ), 'jet-' ) ) ) {
        wp_dequeue_style( 'jet-engine-frontend' );
    }
}, 100 );

add_action( 'wp_enqueue_scripts', static function () {
    if ( ! is_front_page() ) { return; }
    wp_enqueue_script_module( 'jinan-photo-moments', get_theme_file_uri( 'assets/moments/moments.js' ), array(), filemtime( get_theme_file_path( 'assets/moments/moments.js' ) ) );
} );
