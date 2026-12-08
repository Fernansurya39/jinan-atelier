</main>
<footer class="studio-footer closing">
    <svg class="studio-footer-filters" width="0" height="0" aria-hidden="true" focusable="false">
        <filter id="jinan-footer-remove-paper" color-interpolation-filters="sRGB">
            <!-- Remove the light paper baked into two partner logos while retaining the marks. -->
            <feColorMatrix in="SourceGraphic" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  -.3333 -.3334 -.3333 0 1" />
            <feComponentTransfer result="ink"><feFuncA type="linear" slope="14" intercept="-.36" /></feComponentTransfer>
            <feComposite in="SourceGraphic" in2="ink" operator="in" />
        </filter>
    </svg>
    <div class="wrap studio-footer-wrap"><?php jinan_pattern( 'footer' ); ?>
    <aside class="studio-top" aria-label="Kontak studio"><?php jinan_pattern( 'topbar' ); ?></aside>
</div></footer>
<?php wp_footer(); ?>
</body></html>
