<?php
get_header();
if ( is_singular() ) :
    while ( have_posts() ) : the_post();
        if ( is_singular( 'projects' ) ) :
            get_template_part( 'project' );
        elseif ( is_front_page() ) :
            jinan_template_content();
            wp_link_pages();
        else : ?>
            <article <?php post_class( 'studio-page studio-wrap' ); ?>>
                    <header class="studio-page-head<?php echo is_page( 'tentang-kami' ) ? ' studio-profile-head' : ''; ?>"><div><h1><?php the_title(); ?></h1>
                    <?php if ( is_page( 'tentang-kami' ) && get_post_type_archive_link( 'projects' ) ) : ?><a class="studio-text-link" href="<?php echo esc_url( get_post_type_archive_link( 'projects' ) ); ?>">Lihat portofolio <span aria-hidden="true"><i class="ja-arrow ja-arrow-up" aria-hidden="true"></i></span></a><?php endif; ?>
                    <?php if ( is_single() ) : ?><p class="studio-caption"><?php echo esc_html( get_the_date() . ' · ' . get_the_author() ); ?></p><?php endif; ?></div>
                    <?php if ( is_page( 'tentang-kami' ) ) :
                        $work = get_page_by_path( 'masjid-qanaah', OBJECT, 'projects' );
                        if ( $work && 'publish' === $work->post_status && has_post_thumbnail( $work ) ) :
                            $sizes = '(max-width:700px) 92vw, 50vw';
                            $image = get_the_post_thumbnail( $work, 'large', array( 'alt' => get_the_title( $work ), 'sizes' => $sizes ) ); ?>
                            <a class="studio-profile-cover" href="<?php echo esc_url( get_permalink( $work ) ); ?>"><?php echo jinan_picture( $image, get_the_post_thumbnail_url( $work, 'large' ), array(), $sizes ); ?><span><?php echo esc_html( get_the_title( $work ) ); ?> <i class="ja-arrow ja-arrow-up" aria-hidden="true"></i></span></a>
                        <?php endif;
                    endif; ?></header>
                <?php jinan_template_content(); wp_link_pages(); ?>
            </article>
            <?php if ( is_single() ) { get_template_part( 'related-posts' ); echo '<div class="studio-wrap studio-article-search">'; get_search_form(); echo '</div>'; if ( comments_open() || get_comments_number() ) { comments_template(); } } ?>
        <?php endif;
    endwhile;
else :
    $search = is_search();
    $projects = ! $search && ( is_post_type_archive( 'projects' ) || is_tax( array( 'kategori', 'project', 'label' ) ) );
    $project_search = $search && 'projects' === get_query_var( 'post_type' );
    $term = is_tax( 'kategori' ) ? get_queried_object() : false;
    if ( $project_search ) { $term = jinan_project_search_term( get_query_var( 'kategori_proyek' ) ); }
    $search_args = array( 'jinan_project_search' => true, 'jinan_category' => $term );
    $found = number_format_i18n( $GLOBALS['wp_query']->found_posts );
    $title = get_the_archive_title();
    if ( is_home() ) { $title = get_the_title( get_option( 'page_for_posts' ) ) ?: 'Blog'; }
    if ( $search ) { $title = sprintf( $project_search ? 'Pencarian proyek “%s”' : 'Pencarian “%s”', get_search_query( false ) ); }
    if ( is_404() ) { $title = 'Halaman tidak ditemukan'; }
    ?>
    <section class="studio-wrap studio-archive">
        <?php if ( jinan_has_portfolio_masthead() ) : ?>
            <?php get_template_part( 'category-heading' ); ?>
        <?php else : ?>
            <header><h1><?php echo esc_html( wp_strip_all_tags( $title ) ); ?></h1>
                <?php if ( $search || $projects || is_home() ) : ?><p class="studio-inventory"><?php echo esc_html( $found . ( $project_search || $projects ? ' proyek' : ( $search ? ' hasil' : ' artikel' ) ) ); ?></p><?php endif; ?>
            </header>
        <?php endif; ?>
        <?php if ( $projects ) : ?>
            <div class="studio-project-tools">
                <?php jinan_term_nav(); get_search_form( $search_args ); ?>
            </div>
        <?php elseif ( $search ) :
            $query_text = get_search_query( false );
            $all_results = add_query_arg( 's', rawurlencode( $query_text ), home_url( '/' ) );
            $project_results = add_query_arg( 'post_type', 'projects', $all_results );
            ?>
            <div class="studio-project-tools studio-search-tools">
                <nav class="studio-filters" aria-label="Jenis hasil pencarian">
                    <a <?php if ( ! $project_search ) { echo 'aria-current="page"'; } ?> href="<?php echo esc_url( $all_results ); ?>">Semua hasil</a>
                    <a <?php if ( $project_search && ! $term ) { echo 'aria-current="page"'; } ?> href="<?php echo esc_url( $project_results ); ?>">Proyek</a>
                    <?php if ( $term ) : ?><span class="studio-search-term" aria-current="page"><?php echo esc_html( $term->name ); ?></span><?php endif; ?>
                </nav>
                <?php get_search_form( $project_search ? $search_args : array( 'aria_label' => 'Pencarian hasil' ) ); ?>
            </div>
        <?php endif; ?>
        <?php if ( ! $search ) { the_archive_description( '<div class="studio-intro">', '</div>' ); } ?>
        <?php if ( have_posts() ) : ?><div class="studio-grid"><?php while ( have_posts() ) { the_post(); jinan_card( get_the_ID(), 'projects' === get_post_type(), true ); } ?></div>
        <?php the_posts_pagination( array( 'prev_text' => 'Sebelumnya', 'next_text' => 'Berikutnya' ) ); ?>
        <?php else : ?>
            <p><?php echo esc_html( is_404() ? 'Cari halaman atau proyek lain.' : 'Belum ada hasil untuk pilihan ini.' ); ?></p>
            <?php if ( ! $projects && ! $search ) { get_search_form(); } ?>
        <?php endif; ?>
    </section>
<?php endif;
get_footer();
