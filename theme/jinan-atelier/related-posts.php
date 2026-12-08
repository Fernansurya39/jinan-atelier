<?php
$category_ids = wp_get_post_categories( get_the_ID() );
if ( ! $category_ids || is_wp_error( $category_ids ) ) { return; }
$items = get_posts( array( 'category__in' => $category_ids, 'post__not_in' => array( get_the_ID() ), 'posts_per_page' => 3 ) );
if ( ! $items ) { return; }
?>
<section class="studio-wrap studio-related"><h2>Artikel terkait</h2><div class="studio-grid">
<?php foreach ( $items as $item ) { jinan_card( $item->ID ); } ?>
</div></section>
