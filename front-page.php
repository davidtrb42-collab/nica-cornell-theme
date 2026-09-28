<?php
/**
 * Front Page Template — Nica Cornell Portfolio
 *
 * Completely custom template. Does not use Astra's header/footer
 * wrappers — builds the full page from scratch while keeping
 * all WordPress hooks (wp_head, wp_footer, admin bar) intact.
 */

// Security: block direct file access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preload" as="image" href="<?php echo esc_url( content_url( 'uploads/2026/02/nica-logo.webp' ) ); ?>" type="image/webp">
    <link rel="preload" as="image" href="<?php echo esc_url( content_url( 'uploads/2025/12/HEROHOME.webp' ) ); ?>" type="image/webp">
    <?php wp_head(); ?>
</head>

<body <?php body_class( 'nc-page' ); ?>>
<?php wp_body_open(); ?>

<a class="nc-skip-link" href="#nc-hero">Skip to content</a>

<nav class="nc-nav" id="nc-nav" role="navigation" aria-label="Main navigation">

    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nc-nav__logo" aria-label="<?php bloginfo( 'name' ); ?> — Home">
        <img src="<?php echo esc_url( content_url( 'uploads/2026/02/nica-logo.webp' ) ); ?>"
             alt="<?php bloginfo( 'name' ); ?>"
             class="nc-nav__logo-img"
             width="120"
             height="44">
    </a>

    <ul class="nc-nav__links" id="nc-nav-links">
        <li><a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>">All Publications</a></li>
        <li><a href="<?php echo esc_url( home_url( '/press/' ) ); ?>">Press</a></li>
        <li><a href="#nc-about">About</a></li>
        <li><a href="#nc-contact">Contact</a></li>
    </ul>

    <button class="nc-nav__toggle"
            id="nc-nav-toggle"
            aria-expanded="false"
            aria-controls="nc-nav-links"
            aria-label="Open navigation menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

</nav>



<section class="nc-hero" id="nc-hero" aria-label="Introduction">

    <div class="nc-hero__content">
        <h1 class="nc-hero__name">Nica Cornell</h1>
        <p class="nc-hero__desc">Writer &middot; Poet &middot; Academic</p>
        <div class="nc-hero__cta">
            <a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>" class="nc-btn--hero-primary">View Writing</a>
            <a href="#nc-contact" class="nc-btn--hero-ghost">Contact</a>
        </div>
    </div>

    <span class="nc-hero__scroll" aria-hidden="true">Scroll</span>

</section>



<section class="nc-section nc-featured-pubs" id="nc-publications" aria-label="Featured Publications">

    <div class="nc-container">

        <h2 class="nc-pubs-heading">Featured Publications</h2>
        <br>
        <div class="nc-featured-grid">

            <?php
            // Publications flagged "Featured on homepage" (ACF true/false field),
            // ordered by Page Attributes → Order. No more hardcoded post IDs.
            $featured_pubs = get_posts( [
                'post_type'      => 'publication',
                'posts_per_page' => 3,
                'post_status'    => 'publish',
                'meta_key'       => 'featured',
                'meta_value'     => '1',
                'orderby'        => 'menu_order title',
                'order'          => 'ASC',
            ] );

            foreach ( $featured_pubs as $pub ) :
                $pub_id      = $pub->ID;
                $pub_title   = esc_html( $pub->post_title );
                $pub_ext_url = esc_url( get_post_meta( $pub_id, 'publication_url', true ) );

                $year_terms  = get_the_terms( $pub_id, 'publication_year' );
                $pub_year    = ( $year_terms && ! is_wp_error( $year_terms ) ) ? esc_html( $year_terms[0]->name ) : '';

                $pub_tagline   = esc_html( get_post_meta( $pub_id, 'tagline', true ) );
                $pub_publisher = esc_html( get_post_meta( $pub_id, 'publisher', true ) );
                $thumb_id      = get_post_thumbnail_id( $pub_id );
            ?>

            <div class="nc-pub-card">
                <div class="nc-carousel-card">

                    <p class="nc-carousel-card__title">
                        <?php if ( $pub_ext_url ) : ?>
                            <a href="<?php echo $pub_ext_url; ?>" target="_blank" rel="noopener noreferrer"><?php echo $pub_title; ?></a>
                        <?php else : ?>
                            <?php echo $pub_title; ?>
                        <?php endif; ?>
                    </p>

                    <?php if ( $pub_year ) : ?>
                       <p class="nc-carousel-card__year"><?php echo $pub_year; ?></p>
                    <?php endif; ?>
                    <?php if ( $pub_publisher ) : ?>
                        <p class="nc-carousel-card__publisher"><?php echo $pub_publisher; ?></p>
                    <?php endif; ?>
                    <br>
                    <div class="nc-carousel-card__img-wrap">
                        <?php if ( $thumb_id ) : ?>
                            <?php echo wp_get_attachment_image( $thumb_id, 'medium', false, [
                                'alt'     => $pub_title,
                                'loading' => 'eager',
                            ] ); ?>
                        <?php else : ?>
                            <div class="nc-carousel-card__img-placeholder" aria-hidden="true"></div>
                        <?php endif; ?>
                    </div>

                    <?php if ( $pub_tagline ) : ?>
                        <div class="nc-tagline-reveal">
                            <button class="nc-tagline-btn" type="button">View tagline</button>
                            <div class="nc-tagline-box" role="tooltip"><?php echo $pub_tagline; ?></div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>



<section class="nc-section nc-all-pubs" aria-label="All Publications">

    <div class="nc-container">

        <div class="nc-all-pubs__head">
            <div>
                <h2 class="nc-pubs-heading">All Publications</h2>
            </div>
            <a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>" class="nc-btn">View All</a>
        </div>

        <div class="nc-slider-viewport">
            <div class="nc-slider-track" id="nc-slider-track">

                <?php
                // Ten most recent publications by publication_year (newest first).
                // Year lives in a taxonomy, so sort in PHP after fetching.
                $all_pubs = get_posts( [
                    'post_type'      => 'publication',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                ] );

                usort( $all_pubs, function ( $a, $b ) {
                    $year = function ( $p ) {
                        $t = get_the_terms( $p->ID, 'publication_year' );
                        return ( $t && ! is_wp_error( $t ) ) ? (int) $t[0]->name : 0;
                    };
                    return $year( $b ) <=> $year( $a );
                } );

                $all_pubs = array_slice( $all_pubs, 0, 10 );

                foreach ( $all_pubs as $pub ) :
                    $pub_id      = $pub->ID;
                    $pub_title   = esc_html( $pub->post_title );
                    $pub_ext_url = esc_url( get_post_meta( $pub_id, 'publication_url', true ) );

                    $year_terms  = get_the_terms( $pub_id, 'publication_year' );
                    $pub_year    = ( $year_terms && ! is_wp_error( $year_terms ) ) ? esc_html( $year_terms[0]->name ) : '';

                    $pub_tagline   = esc_html( get_post_meta( $pub_id, 'tagline', true ) );
                    $pub_publisher = esc_html( get_post_meta( $pub_id, 'publisher', true ) );
                    $thumb_id      = get_post_thumbnail_id( $pub_id );
                ?>

                <div class="nc-pub-card">
                    <div class="nc-carousel-card">

                        <p class="nc-carousel-card__title">
                            <?php if ( $pub_ext_url ) : ?>
                                <a href="<?php echo $pub_ext_url; ?>" target="_blank" rel="noopener noreferrer"><?php echo $pub_title; ?></a>
                            <?php else : ?>
                                <?php echo $pub_title; ?>
                            <?php endif; ?>
                        </p>
                        <?php if ( $pub_year ) : ?>
                            <p class="nc-carousel-card__year"><?php echo $pub_year; ?></p>
                        <?php endif; ?>
                        <?php if ( $pub_publisher ) : ?>
                            <p class="nc-carousel-card__publisher"><?php echo $pub_publisher; ?></p>
                        <?php endif; ?>
                        <br>
                        <div class="nc-carousel-card__img-wrap">
                            <?php if ( $thumb_id ) : ?>
                                <?php echo wp_get_attachment_image( $thumb_id, 'medium', false, [
                                    'alt'     => $pub_title,
                                    'loading' => 'lazy',
                                ] ); ?>
                            <?php else : ?>
                                <div class="nc-carousel-card__img-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                        </div>

                        <?php if ( $pub_tagline ) : ?>
                            <div class="nc-tagline-reveal">
                                <button class="nc-tagline-btn" type="button">View tagline</button>
                                <div class="nc-tagline-box" role="tooltip"><?php echo $pub_tagline; ?></div>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>

                <?php endforeach; ?>

            </div>
        </div>

        <div class="nc-slider-nav">
            <button class="nc-slider-nav__btn" id="nc-slider-prev" aria-label="Previous publications">&#8592;</button>
            <button class="nc-slider-nav__btn" id="nc-slider-next" aria-label="Next publications">&#8594;</button>
        </div>

    </div>

</section>



<section class="nc-section nc-about" id="nc-about" aria-label="About the author">

    <div class="nc-container">
        <div class="nc-about__grid">

            
            <div class="nc-about__image-wrap">
                <img src="<?php echo esc_url( content_url( 'uploads/2026/03/nica-avatarHQ.webp' ) ); ?>"
                     alt="Nica Cornell"
                     class="nc-about__img"
                     width="800"
                     height="800"
                     loading="lazy">
            </div>

            
            <div class="nc-about__text">

                <h2 class="nc-about__name">Nica Cornell</h2>
                <br>
                <div class="nc-about__bio">
                    <p>Nica Cornell is a South African writer, poet, and academic whose work spans fashion studies, disability, and African intellectual history. Her debut memoir <em>Sickness in Style</em> (Lived Places Publishing, 2025) explores the relationship between dress, illness, and identity from South Africa to the United Kingdom.</p>
                    <p>Her debut poetry anthology <em>a sky is falling</em> (Mwanaka Media and Publishing) was published in 2023. Her poems have also appeared in a range of publications including 20.35 Africa and Best New African Poets, along with being translated into Spanish and Tamil.</p>
                    <p>Her academic writing has been published in the International Journal of Fashion Studies, the South African Foreign Policy Review, and across several edited collections on African intellectual history.</p>
                </div>

                <a href="#nc-contact" class="nc-btn--primary">
                    Get in Touch
                </a>

            </div>

        </div>
    </div>

</section>



<section class="nc-section nc-contact" id="nc-contact" aria-label="Contact">

    <div class="nc-container">
        <div class="nc-contact__grid">

            
            <div class="nc-contact__intro">
                <h2 class="nc-contact__heading">Get in Touch</h2>
            </div>

            
            <div class="nc-contact__form">
                <?php echo do_shortcode('[contact-form-7 id="d03532c" title="Contact Me"]'); ?>
            </div>

        </div>
    </div>

</section>



<footer class="nc-footer" role="contentinfo">
    <div class="nc-container">

        <p class="nc-footer__copy">
            &copy; <?php echo esc_html( date( 'Y' ) ); ?> Nica Cornell
        </p>

        <ul class="nc-footer__links" aria-label="Footer navigation">
            <li><a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>">All Publications</a></li>
            <li><a href="<?php echo esc_url( home_url( '/press/' ) ); ?>">Press</a></li>
            <li><a href="#nc-about">About</a></li>
            <li><a href="#nc-contact">Contact</a></li>
            <li><a href="mailto:nica@nicacornell.com">nica@nicacornell.com</a></li>
        </ul>

    </div>
</footer>


<?php wp_footer(); ?>

<script>
(function () {
    'use strict';

    /* ------------------------------------------------------------------
       Sticky nav: transparent → solid on scroll
       ------------------------------------------------------------------ */
    var nav       = document.getElementById('nc-nav');
    var THRESHOLD = 80; // px before nav solidifies

    function updateNav() {
        nav.classList.toggle('is-scrolled', window.scrollY > THRESHOLD);
    }

    window.addEventListener('scroll', updateNav, { passive: true });
    updateNav(); // run on load in case page is already scrolled

    /* Mobile menu toggle + tagline portal now live in js/nc-shared.js */

    /* ------------------------------------------------------------------
       Publications slider — prev / next buttons
       ------------------------------------------------------------------ */
    var track   = document.getElementById('nc-slider-track');
    var btnPrev = document.getElementById('nc-slider-prev');
    var btnNext = document.getElementById('nc-slider-next');

    if (track && btnPrev && btnNext) {

        function getScrollStep() {
            var card = track.querySelector('.nc-pub-card');
            if (!card) { return 320; }
            var gap = parseFloat(getComputedStyle(track).columnGap) || 32;
            return card.offsetWidth + gap;
        }

        btnPrev.addEventListener('click', function () {
            track.scrollBy({ left: -getScrollStep(), behavior: 'smooth' });
        });

        btnNext.addEventListener('click', function () {
            track.scrollBy({ left: getScrollStep(), behavior: 'smooth' });
        });
    }

    /* ------------------------------------------------------------------
       Contact form: on a successful send the fields are hidden by CSS (via
       the `sent` class CF7 puts on the <form>). Move focus to the
       confirmation so keyboard/screen-reader users aren't dropped on <body>
       when the submit button disappears under them.

       CF7 leaves the visual message aria-hidden (assistive tech gets it from
       its separate role="status" region) — un-hide it before focusing, since
       focusing an aria-hidden node is itself an a11y failure.

       `sent` fires twice (CF7 briefly passes through `resetting` after a
       send); focusing on both is harmless and the second one sticks.
       ------------------------------------------------------------------ */
    document.addEventListener('wpcf7statuschanged', function (e) {
        if (!e.detail || e.detail.status !== 'sent') { return; }
        var out = e.target.querySelector('.wpcf7-response-output');
        if (!out) { return; }
        out.removeAttribute('aria-hidden');
        out.setAttribute('tabindex', '-1');
        requestAnimationFrame(function () { out.focus(); });
    });

}());
</script>

</body>
</html>
