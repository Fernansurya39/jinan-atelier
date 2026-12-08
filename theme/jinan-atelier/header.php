<!doctype html>
<html <?php language_attributes(); ?><?php if ( is_front_page() ) { echo ' data-type="service" data-motion="calm"'; } ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><?php if ( is_front_page() ) : ?><meta name="page-type" content="service"><meta name="site-kind" content="other"><?php endif; ?><?php wp_head(); ?></head>
<body <?php body_class( 'jinan-studio' ); ?>>
<?php wp_body_open(); ?>
<div class="studio-arrival" aria-hidden="true"><div class="arrival-signature"><?php
    echo wp_get_attachment_image( absint( get_option( 'jinan_header_logo' ) ), 'medium', false, array( 'alt' => '', 'decoding' => 'async', 'sizes' => '185px' ) );
?><i></i></div></div>
<div class="studio-scroll-mist" aria-hidden="true"></div>
<header class="studio-header nav"><a class="skip-link" href="#content">Langsung ke konten</a><div class="studio-wrap studio-header-inner wrap">
    <a class="studio-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php
        $brand_sizes = '(max-width:475px) 23vw, (max-width:700px) 142px, 195px';
        echo wp_get_attachment_image( absint( get_option( 'jinan_header_logo' ) ), 'medium', false, array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager', 'sizes' => $brand_sizes ) );
        if ( '2025/03/logo-jinan-putih.webp' === get_post_meta( 46, '_wp_attached_file', true ) ) {
            echo wp_get_attachment_image( 46, 'medium', false, array( 'class' => 'studio-brand-night', 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy', 'sizes' => $brand_sizes ) );
        }
    ?></a>
    <nav class="studio-nav" aria-label="Navigasi utama">
        <button class="studio-menu-toggle" hidden aria-expanded="false" aria-controls="studio-menu">Menu</button>
        <?php wp_nav_menu( array( 'theme_location' => 'primary', 'menu_id' => 'studio-menu', 'container' => false, 'fallback_cb' => false ) ); ?>
    </nav>
    <label class="studio-theme-switch" title="Ganti mode terang atau gelap">
        <input type="checkbox" role="switch" aria-label="Mode gelap" data-theme-toggle><span class="studio-theme-glyph" aria-hidden="true"></span><span class="studio-theme-name" aria-hidden="true"></span>
    </label>
    <details class="studio-search"><summary aria-label="Cari di situs"><span class="studio-search-icon" aria-hidden="true"></span></summary><?php get_search_form(); ?></details>
    <?php jinan_pattern( 'header_cta' ); ?>
</div>
<?php wp_nav_menu( array(
    'theme_location' => 'primary', 'depth' => 1, 'fallback_cb' => false,
    'container' => 'nav', 'container_class' => 'studio-dock', 'container_aria_label' => 'Navigasi bawah',
    'menu_class' => 'studio-dock-links', 'menu_id' => 'studio-dock-links',
) ); ?>
</header>
<main id="content" tabindex="-1"<?php if ( is_front_page() ) { echo ' class="studio-home"'; } ?>>
