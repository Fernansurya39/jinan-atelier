<?php
defined( 'ABSPATH' ) || exit;

function jinan_testimonial_stories( $ids ) {
    // Transcriptions of the five published review cards. Match the original attachment,
    // so reordering the shortcode cannot assign a quote to the wrong portrait.
    $cards = array(
        'testimoni1' => array( 'Gus Afif', 'Pondok Pesantren Amanatul Ummah', 'Pelayanannya sangat memuaskan! Respon cepat, harga terjangkau, dan hasil gambar yang luar biasa mulai dari panorama yang ciamik hingga struktur dan RAB yang lengkap dan detail.' ),
        'testimoni2' => array( 'Habib Ahmad Baagil', "Pondok Pesantren Darullughah Wadda’wah (DALWA)", 'Setelah didesain oleh Jinan Atelier, bangunan pondok dan perpustakaan jadi kelihatan jauh lebih bagus dan tertata. Banyak orang yang bilang hasilnya keren dan berkesan Islami.' ),
        'testimoni3' => array( 'Gus Lukman', 'Pondok Pesantren Al-Falah Al-Makky', 'Komunikasi serta usaha yang bagus. Dan tentunya cepat serta tepat' ),
        'testimoni4' => array( 'Gus Hammam Farosdak', 'Pondok Pesantren Ribath Tahfidz Quran Al-Jaliliyah 2 Asy-Syuhada', 'Konsep desainnya simple dan modern, persis seperti yang saya inginkan. Harganya sangat terjangkau dan komunikasinya pun lancar' ),
        'testimoni5' => array( 'Ustadz Achmad Syarif Fathoni', 'Pondok Pesantren Tahfidz Riyadlul Quran', 'Gambar 3D-nya sangat menarik. Komunikasinya juga bagus dan mudah dipahami. Tim memberikan solusi yang tepat dan RAB-nya dibuat dengan sangat detail.' ),
    );
    $stories = array();
    foreach ( $ids as $id ) {
        $path = get_post_meta( $id, '_wp_attached_file', true );
        if ( ! preg_match( '~^2025/05/(testimoni[1-5])\.webp$~', (string) $path, $match ) ) { return ''; }
        $stories[ $id ] = $cards[ $match[1] ];
    }
    $count = count( $stories );
    $track_id = wp_unique_id( 'ulasan-' );
    ob_start(); ?>
    <div class="review-stories" data-jinan-gallery>
        <div id="<?php echo esc_attr( $track_id ); ?>" class="review-track" role="region" aria-label="Cerita klien" tabindex="0" data-lenis-prevent-horizontal>
        <?php foreach ( $stories as $id => list( $name, $institution, $quote ) ) : ?>
            <figure class="review-story">
                <a class="review-portrait" data-photo href="<?php echo esc_url( wp_get_attachment_image_url( $id, 'full' ) ); ?>" data-thumb="<?php echo esc_url( wp_get_attachment_image_url( $id, 'thumbnail' ) ); ?>" aria-label="<?php echo esc_attr( 'Lihat kartu testimoni asli dari ' . $name ); ?>">
                    <?php echo wp_get_attachment_image( $id, 'medium_large', false, array( 'alt' => 'Testimoni ' . $name, 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width:600px) 180px, 420px' ) ); ?>
                    <span aria-hidden="true">⤢</span>
                </a>
                <blockquote><p><?php echo esc_html( wp_get_attachment_caption( $id ) ?: $quote ); ?></p></blockquote>
                <figcaption><strong><?php echo esc_html( $name ); ?></strong><span><?php echo esc_html( $institution ); ?></span></figcaption>
            </figure>
        <?php endforeach; ?>
        </div>
        <?php if ( $count > 1 ) : ?>
        <div class="review-controls" hidden>
            <span class="review-position" role="status" aria-atomic="true">1 / <?php echo esc_html( $count ); ?></span>
            <span class="review-rule" aria-hidden="true"></span>
            <button type="button" data-step="-1" aria-controls="<?php echo esc_attr( $track_id ); ?>" aria-label="Ulasan sebelumnya"><i class="ja-arrow ja-arrow-left" aria-hidden="true"></i></button>
            <button type="button" data-step="1" aria-controls="<?php echo esc_attr( $track_id ); ?>" aria-label="Ulasan berikutnya"><i class="ja-arrow ja-arrow-right" aria-hidden="true"></i></button>
        </div>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

function jinan_testimonial_films( $html ) {
    $films = array(
        'd3ykQPAV5Wo' => array( 'Pesantren Asy Syuhada', 'Bangkalan' ),
        'pJMcu_LEKqE' => array( 'Pesantren Riyadlul Qur’an', 'Sumenep' ),
    );
    return preg_replace_callback( '~<a\b[^>]*class="studio-video-link"[^>]*>.*?</a>~s', static function ( $match ) use ( $films ) {
        $tag = new WP_HTML_Tag_Processor( $match[0] );
        $tag->next_tag( 'a' );
        $url = (string) $tag->get_attribute( 'href' );
        foreach ( $films as $video_id => list( $name, $place ) ) {
            if ( ! str_contains( $url, $video_id ) ) { continue; }
            $tag->set_attribute( 'aria-label', 'Putar video testimoni ' . $name . ', ' . $place );
            return preg_replace( '~>[^<]*</a>$~', '><span class="review-play" aria-hidden="true"></span><span class="review-film-caption"><small>' . esc_html( $place ) . '</small><strong>' . esc_html( $name ) . '</strong></span></a>', $tag->get_updated_html(), 1 );
        }
        return $match[0];
    }, $html );
}
