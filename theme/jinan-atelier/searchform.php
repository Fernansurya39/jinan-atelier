<?php
defined( 'ABSPATH' ) || exit;
$project_search = ! empty( $args['jinan_project_search'] );
$category = $project_search ? ( $args['jinan_category'] ?? false ) : false;
$label = $project_search ? 'Cari proyek' : 'Cari proyek atau artikel';
if ( $category ) { $label .= ' di ' . $category->name; }
?>
<form role="search" method="get" class="search-form" aria-label="<?php echo esc_attr( $args['aria_label'] ?: $label ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label>
        <span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
        <input class="search-field" type="search" name="s" placeholder="<?php echo esc_attr( $label ); ?>" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required />
    </label>
    <?php if ( $project_search ) : ?><input type="hidden" name="post_type" value="projects" /><?php endif; ?>
    <?php if ( $category ) : ?><input type="hidden" name="kategori_proyek" value="<?php echo esc_attr( $category->slug ); ?>" /><?php endif; ?>
    <button class="search-submit studio-button" type="submit">Cari</button>
</form>
