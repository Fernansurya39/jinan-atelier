<?php
$term = is_tax( 'kategori' ) ? get_queried_object() : null;
$archive = get_post_type_archive_link( 'projects' );
$project = $term ? jinan_service_project( $term->slug ) : jinan_home_project( 'masjid-qanaah' );

if ( ! $project || ( $term && ! has_term( $term->term_id, 'kategori', $project ) ) ) {
    $project = null;
    foreach ( $GLOBALS['wp_query']->posts as $candidate ) {
        if ( 'projects' === $candidate->post_type && has_post_thumbnail( $candidate ) ) {
            $project = $candidate;
            break;
        }
    }
}

$sizes = '(max-width: 650px) 90vw, (min-width: 1600px) 640px, 40vw';
$image = $project ? get_the_post_thumbnail( $project, 'large', array(
    'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => $sizes, 'decoding' => 'async',
) ) : '';
?>
<header class="jinan-category-masthead<?php if ( $image ) { echo ' has-feature'; } ?>">
    <div class="studio-category-copy">
        <?php if ( $term && $archive ) : ?>
            <a class="studio-category-parent" href="<?php echo esc_url( $archive ); ?>">
                <i class="ja-arrow ja-arrow-left" aria-hidden="true"></i> Portofolio
            </a>
        <?php endif; ?>
        <h1><?php echo esc_html( $term ? $term->name : 'Semua proyek' ); ?></h1>
        <p class="studio-inventory"><?php echo esc_html( number_format_i18n( $GLOBALS['wp_query']->found_posts ) . ' proyek' ); ?></p>
    </div>
    <?php if ( $image ) : ?>
        <a class="studio-category-feature" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
            <?php echo jinan_picture( $image, get_the_post_thumbnail_url( $project, 'large' ), array(), $sizes ); ?>
            <span class="studio-category-caption">
                <?php echo esc_html( get_the_title( $project ) ); ?>
                <i class="ja-arrow ja-arrow-up" aria-hidden="true"></i>
            </span>
        </a>
    <?php endif; ?>
</header>
