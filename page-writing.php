<?php
/**
 * Writing Page Template — Nica Cornell Portfolio
 *
 * Serves /writing/ — a filterable, sortable grid of all publications.
 * Fully custom template; does not use Astra's header/footer wrappers.
 * Mirrors the visual language of front-page.php.
 */

// Security: block direct file access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Query all publication_type taxonomy terms for the filter tabs
$filter_terms = get_terms( [
    'taxonomy'   => 'publication_type',
    'hide_empty' => true,
    'orderby'    => 'name',
    'order'      => 'ASC',
] );

// Query every published publication, alphabetical by title
$all_pubs = get_posts( [
    'post_type'      => 'publication',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preload" as="image" href="<?php echo esc_url( content_url( 'uploads/2026/02/nica-logo.webp' ) ); ?>" type="image/webp">
    <?php wp_head(); ?>
</head>

<body <?php body_class( 'nc-page nc-writing-page' ); ?>>
<?php wp_body_open(); ?>

<a class="nc-skip-link" href="#nc-writing-main">Skip to content</a>



<nav class="nc-nav is-scrolled" id="nc-nav" role="navigation" aria-label="Main navigation">

    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nc-nav__logo" aria-label="<?php bloginfo( 'name' ); ?> — Home">
        <img src="<?php echo esc_url( content_url( 'uploads/2026/02/nica-logo.webp' ) ); ?>"
             alt="<?php bloginfo( 'name' ); ?>"
             class="nc-nav__logo-img"
             width="120"
             height="44">
    </a>

    <ul class="nc-nav__links" id="nc-nav-links">
        <li><a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>" aria-current="page">All Publications</a></li>
        <li><a href="<?php echo esc_url( home_url( '/press/' ) ); ?>">Press</a></li>
        <li><a href="<?php echo esc_url( home_url( '/#nc-about' ) ); ?>">About</a></li>
        <li><a href="<?php echo esc_url( home_url( '/#nc-contact' ) ); ?>">Contact</a></li>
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



<header class="nc-writing-header" aria-label="Writing page header">
    <div class="nc-container">
        <h1 class="nc-writing-title">All Publications</h1>
    </div>
</header>



<div class="nc-writing-controls" id="nc-writing-controls">
    <div class="nc-container">

        <div class="nc-writing-controls__inner">


            <div class="nc-search-wrap" role="search">
                <label class="nc-sort-label" for="nc-search-input">Search</label>
                <input class="nc-search-input"
                       id="nc-search-input"
                       type="search"
                       placeholder="Title, publisher, year…"
                       autocomplete="off"
                       spellcheck="false"
                       aria-controls="nc-writing-grid"
                       aria-describedby="nc-search-status">
            </div>


            <div class="nc-sort-wrap">
                <label class="nc-sort-label" for="nc-filter-select">Type</label>
                <select class="nc-sort-select" id="nc-filter-select" aria-label="Filter publications by type">
                    <option value="all">All</option>
                    <?php if ( ! is_wp_error( $filter_terms ) && $filter_terms ) : ?>
                        <?php foreach ( $filter_terms as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->name ); ?>">
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            
            <div class="nc-sort-wrap">
                <label class="nc-sort-label" for="nc-sort-select">Sort</label>
                <select class="nc-sort-select" id="nc-sort-select" aria-label="Sort publications">
                    <option value="title-asc">Name A–Z</option>
                    <option value="title-desc">Name Z–A</option>
                    <option value="year-desc">Year newest</option>
                    <option value="year-asc">Year oldest</option>
                </select>
            </div>

        </div>

    </div>
</div>



<main class="nc-writing-main" id="nc-writing-main">
    <div class="nc-container">

        <div class="nc-writing-grid" id="nc-writing-grid">

            <?php foreach ( $all_pubs as $pub ) :
                $pub_id      = $pub->ID;
                $pub_title   = $pub->post_title;
                $pub_ext_url = esc_url( get_post_meta( $pub_id, 'publication_url', true ) );

                $year_terms = get_the_terms( $pub_id, 'publication_year' );
                $pub_year   = ( $year_terms && ! is_wp_error( $year_terms ) )
                              ? $year_terms[0]->name
                              : '';

                $section_terms = get_the_terms( $pub_id, 'publication_type' );
                $pub_type      = '';
                if ( $section_terms && ! is_wp_error( $section_terms ) ) {
                    $pub_type = implode( '|', wp_list_pluck( $section_terms, 'name' ) );
                }

                $pub_tagline   = esc_html( get_post_meta( $pub_id, 'tagline', true ) );
                $pub_publisher = esc_html( get_post_meta( $pub_id, 'publisher', true ) );
                $type_names    = ( $section_terms && ! is_wp_error( $section_terms ) )
                                 ? array_map( 'strtolower', wp_list_pluck( $section_terms, 'name' ) )
                                 : [];
                $show_publisher = $pub_publisher && ! in_array( strtolower( $pub_publisher ), $type_names );
                $thumb_id      = get_post_thumbnail_id( $pub_id );

                // Everything the search box matches against, in one string
                $pub_search = implode( ' ', array_filter( [
                    $pub_title,
                    str_replace( '|', ' ', $pub_type ),
                    $pub_year,
                    get_post_meta( $pub_id, 'publisher', true ),
                    get_post_meta( $pub_id, 'tagline', true ),
                ] ) );
            ?>

            <article class="nc-wcard"
                     data-title="<?php echo esc_attr( strtolower( $pub_title ) ); ?>"
                     data-year="<?php echo esc_attr( $pub_year ); ?>"
                     data-type="<?php echo esc_attr( $pub_type ); ?>"
                     data-search="<?php echo esc_attr( wp_strip_all_tags( $pub_search ) ); ?>">

                
                <p class="nc-wcard__title">
                    <?php if ( $pub_ext_url ) : ?>
                        <a href="<?php echo $pub_ext_url; ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo esc_html( $pub_title ); ?>
                        </a>
                    <?php else : ?>
                        <?php echo esc_html( $pub_title ); ?>
                    <?php endif; ?>
                </p>
                <br>
                
                <p class="nc-wcard__meta">
                    <?php if ( $pub_type ) : ?>
                        <span class="nc-wcard__type">
                            <?php echo esc_html( str_replace( '|', ' · ', $pub_type ) ); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ( $pub_type && $pub_year ) : ?>
                        <span class="nc-wcard__sep" aria-hidden="true"> | </span>
                    <?php endif; ?>
                    <?php if ( $pub_year ) : ?>
                        <span class="nc-wcard__year"><?php echo esc_html( $pub_year ); ?></span>
                    <?php endif; ?>
                </p>
                <?php if ( $show_publisher ) : ?>
                    <p class="nc-wcard__publisher"><?php echo $pub_publisher; ?></p>
                <?php else : ?>
                    <br>
                <?php endif; ?>
                
                <div class="nc-wcard__img-wrap">
                    <?php if ( $thumb_id ) : ?>
                        <?php echo wp_get_attachment_image( $thumb_id, 'medium', false, [
                            'alt'     => esc_attr( $pub_title ),
                            'loading' => 'lazy',
                        ] ); ?>
                    <?php else : ?>
                        <div class="nc-wcard__img-placeholder" aria-hidden="true"></div>
                    <?php endif; ?>
                </div>

                
                <?php if ( $pub_tagline ) : ?>
                    <div class="nc-tagline-reveal">
                        <button class="nc-tagline-btn" type="button">View tagline</button>
                        <div class="nc-tagline-box" role="tooltip"><?php echo $pub_tagline; ?></div>
                    </div>
                <?php endif; ?>

            </article>

            <?php endforeach; ?>

        </div>

        <p class="nc-writing-empty" id="nc-writing-empty" hidden>
            No publications found for this filter.
        </p>

        <p class="nc-visually-hidden" id="nc-search-status" aria-live="polite"></p>

    </div>
</main>



<footer class="nc-footer" role="contentinfo">
    <div class="nc-container">

        <p class="nc-footer__copy">
            &copy; <?php echo esc_html( date( 'Y' ) ); ?> Nica Cornell
        </p>

        <ul class="nc-footer__links" aria-label="Footer navigation">
            <li><a href="<?php echo esc_url( home_url( '/writing/' ) ); ?>">All Publications</a></li>
            <li><a href="<?php echo esc_url( home_url( '/press/' ) ); ?>">Press</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#nc-about' ) ); ?>">About</a></li>
            <li><a href="<?php echo esc_url( home_url( '/#nc-contact' ) ); ?>">Contact</a></li>
            <li><a href="mailto:nica@nicacornell.com">nica@nicacornell.com</a></li>
        </ul>

    </div>
</footer>


<?php wp_footer(); ?>

<script>
(function () {
    'use strict';

    /* ------------------------------------------------------------------
       Sticky nav — threshold 10px so it's effectively solid from load
       (no hero beneath the nav on this page)
       ------------------------------------------------------------------ */
    var nav      = document.getElementById('nc-nav');
    var controls = document.getElementById('nc-writing-controls');
    var THRESHOLD = 10;

    function updateNav() {
        nav.classList.toggle('is-scrolled', window.scrollY > THRESHOLD);
    }

    /* Seal the gap between the fixed nav and the sticky controls bar by
       measuring the nav's actual rendered height and applying it as the
       controls' top offset. Runs on load and on resize to stay accurate. */
    function sealControlsTop() {
        if (controls) {
            controls.style.top = nav.getBoundingClientRect().bottom + 'px';
        }
    }

    window.addEventListener('scroll', function () {
        updateNav();
        // On mobile the admin bar scrolls away, changing the nav's top position.
        // Re-seal the controls bar so it stays flush with the nav on every frame.
        if (window.innerWidth < 600) { sealControlsTop(); }
    }, { passive: true });
    window.addEventListener('resize', sealControlsTop, { passive: true });
    updateNav();
    sealControlsTop();

    /* Mobile menu toggle + tagline portal now live in js/nc-shared.js.
       Re-seal the controls bar whenever the shared nav opens/closes. */
    document.addEventListener('nc:navchange', sealControlsTop);

    /* ------------------------------------------------------------------
       Filter + sort engine
       ------------------------------------------------------------------ */
    var grid    = document.getElementById('nc-writing-grid');
    var emptyEl = document.getElementById('nc-writing-empty');
    var sortSelect = document.getElementById('nc-sort-select');

    var searchInput = document.getElementById('nc-search-input');
    var statusEl    = document.getElementById('nc-search-status');

    var activeFilter = 'all';
    var activeSort   = 'title-asc';
    var activeTerms  = [];   // normalised search words; all must match

    /* Lower-case and strip accents so "Jose" finds "José" */
    function normalise(str) {
        str = (str || '').toLowerCase();
        return str.normalize ? str.normalize('NFD').replace(/[̀-ͯ]/g, '') : str;
    }

    // Cache all card elements once, with their searchable text
    var cards = Array.from(grid.querySelectorAll('.nc-wcard'));
    cards.forEach(function (card) {
        card._ncSearch = normalise(card.dataset.search || card.dataset.title || '');
    });

    function render() {
        // Determine which cards match the active filter and search
        var visible = [];
        cards.forEach(function (card) {
            var typeAttr = card.dataset.type || '';
            var types    = typeAttr ? typeAttr.split('|') : [];
            var matches  = activeFilter === 'all' || types.indexOf(activeFilter) !== -1;
            if (matches && activeTerms.length) {
                matches = activeTerms.every(function (term) {
                    return card._ncSearch.indexOf(term) !== -1;
                });
            }
            card.hidden  = !matches;
            if (matches) { visible.push(card); }
        });

        // Sort the visible subset
        visible.sort(function (a, b) {
            switch (activeSort) {
                case 'title-desc':
                    return (b.dataset.title || '').localeCompare(a.dataset.title || '');
                case 'year-desc':
                    var yd_a = a.dataset.year ? parseInt(a.dataset.year, 10) : -Infinity;
                    var yd_b = b.dataset.year ? parseInt(b.dataset.year, 10) : -Infinity;
                    return yd_b - yd_a;
                case 'year-asc':
                    var ya_a = a.dataset.year ? parseInt(a.dataset.year, 10) : Infinity;
                    var ya_b = b.dataset.year ? parseInt(b.dataset.year, 10) : Infinity;
                    return ya_a - ya_b;
                default: // title-asc
                    return (a.dataset.title || '').localeCompare(b.dataset.title || '');
            }
        });

        // Re-append in sorted order (hidden cards stay in DOM but invisible)
        visible.forEach(function (card) { grid.appendChild(card); });

        // Show empty state when nothing matches
        emptyEl.textContent = activeTerms.length
            ? 'No publications match your search.'
            : 'No publications found for this filter.';
        emptyEl.hidden = visible.length > 0;

        // Announce the result count to screen readers while searching
        if (statusEl) {
            statusEl.textContent = activeTerms.length
                ? visible.length + (visible.length === 1 ? ' publication' : ' publications') + ' found'
                : '';
        }
    }

    // Search box — filters as you type
    if (searchInput) {
        var searchTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                activeTerms = normalise(searchInput.value).split(/\s+/).filter(Boolean);
                render();
            }, 150);
        });

        // Escape clears the search straight away
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && searchInput.value) {
                searchInput.value = '';
                activeTerms = [];
                render();
            }
        });
    }

    // Filter select change
    var filterSelect = document.getElementById('nc-filter-select');
    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            activeFilter = filterSelect.value;
            render();
        });
    }

    // Sort select change
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            activeSort = sortSelect.value;
            render();
        });
    }

}());
</script>

</body>
</html>
