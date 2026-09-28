<?php
/**
 * Astra Child — functions.php
 * Nica Cornell Portfolio
 */

// 0. Theme supports
add_action( 'after_setup_theme', function () {
    add_theme_support( 'post-thumbnails' );
} );

// 1. Enqueue our stylesheets and shared JS on the three custom pages.
//    Versions come from filemtime() — no manual bumping needed; every
//    deploy automatically busts caches for changed files only.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! ( is_front_page() || is_page( 'writing' ) || is_page( 'press' ) ) ) {
        return; // non-custom pages (404 etc.) keep Astra's defaults
    }

    $ver = function ( $file ) {
        $path = get_stylesheet_directory() . '/' . $file;
        return file_exists( $path ) ? (string) filemtime( $path ) : null;
    };

    wp_enqueue_style(
        'nc-homepage',
        get_stylesheet_directory_uri() . '/homepage.css',
        [],
        $ver( 'homepage.css' )
    );

    if ( is_page( 'writing' ) ) {
        wp_enqueue_style(
            'nc-writing',
            get_stylesheet_directory_uri() . '/writing.css',
            [ 'nc-homepage' ],
            $ver( 'writing.css' )
        );
    }

    if ( is_page( 'press' ) ) {
        wp_enqueue_style(
            'nc-press',
            get_stylesheet_directory_uri() . '/press.css',
            [ 'nc-homepage' ],
            $ver( 'press.css' )
        );
    }

    // Shared behaviour: nav toggle + tagline portal (was inline in each template)
    wp_enqueue_script(
        'nc-shared',
        get_stylesheet_directory_uri() . '/js/nc-shared.js',
        [],
        $ver( 'js/nc-shared.js' ),
        true
    );
}, 20 );

// 1b. Strip ALL Astra parent CSS/JS on the custom pages — they build the
//     page from scratch and load none of Astra's markup. Matching by src
//     survives Astra renaming its handles across versions.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! ( is_front_page() || is_page( 'writing' ) || is_page( 'press' ) ) ) {
        return;
    }
    global $wp_styles, $wp_scripts;
    foreach ( [ 'style' => $wp_styles, 'script' => $wp_scripts ] as $kind => $assets ) {
        if ( ! $assets ) {
            continue;
        }
        foreach ( (array) $assets->queue as $handle ) {
            $src = isset( $assets->registered[ $handle ] ) ? (string) $assets->registered[ $handle ]->src : '';
            if ( strpos( $src, '/themes/astra/' ) !== false ) {
                'style' === $kind ? wp_dequeue_style( $handle ) : wp_dequeue_script( $handle );
            }
        }
    }
}, 100 );

// 1c. Drop the emoji polyfill (two extra requests, unused).
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// 2. Google Fonts — on front page and writing page, injected early in <head>
add_action( 'wp_head', function () {
    if ( ! is_front_page() && ! is_page( 'writing' ) && ! is_page( 'press' ) ) {
        return;
    }
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:ital,wght@0,300;0,400;0,600;1,300;1,400&display=swap">' . "\n";
}, 2 );

// 3. Register primary nav menu location
register_nav_menus( [
    'primary' => __( 'Primary Navigation', 'astra-child' ),
] );

// 4. On mobile (< 600px) the WP admin bar is not fixed — it scrolls with the
//    page. Our nav has a CSS top offset for it, so once the bar scrolls away a
//    gap opens above the nav. This script tracks the admin bar's live bottom
//    edge and applies it as an inline top value, closing the gap on all pages.
add_action( 'wp_footer', function () {
    if ( ! is_admin_bar_showing() ) {
        return; // no admin bar → no gap to fix
    }
    ?>
    <script>
    (function () {
        'use strict';
        var nav      = document.getElementById('nc-nav');
        var adminBar = document.getElementById('wpadminbar');
        if (!nav || !adminBar) { return; }

        function fixNavTop() {
            if (window.innerWidth < 600) {
                // Admin bar scrolls with page on mobile — track its bottom edge
                nav.style.top = Math.max(0, adminBar.getBoundingClientRect().bottom) + 'px';
            } else {
                // Desktop: CSS rules handle the offset; remove any inline override
                nav.style.removeProperty('top');
            }
        }

        window.addEventListener('scroll', fixNavTop, { passive: true });
        window.addEventListener('resize', fixNavTop, { passive: true });
        fixNavTop();
    }());
    </script>
    <?php
}, 20 );

// 5. Register the 'publisher' ACF field on the publication post type (local field group,
//    no JSON file needed). Falls back silently if ACF is not active.
add_action( 'acf/init', function () {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }
    acf_add_local_field_group( [
        'key'    => 'group_nc_publication_extra',
        'title'  => 'Publication Extra',
        'fields' => [
            [
                'key'          => 'field_nc_publisher',
                'label'        => 'Publisher',
                'name'         => 'publisher',
                'type'         => 'text',
                'required'     => 0,
                'instructions' => 'Journal, magazine, or press that published this piece.',
            ],
            [
                'key'          => 'field_nc_featured',
                'label'        => 'Featured on homepage',
                'name'         => 'featured',
                'type'         => 'true_false',
                'ui'           => 1,
                'required'     => 0,
                'instructions' => 'Show this publication in the homepage Featured section (ordered by Page Attributes → Order).',
            ],
        ],
        'location' => [
            [ [ 'param' => 'post_type', 'operator' => '==', 'value' => 'publication' ] ],
        ],
        'menu_order'            => 10,
        'position'              => 'normal',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'instruction_placement' => 'label',
    ] );
} );

// 6. Cloudflare Turnstile for Contact Form 7
//    Client: loads turnstile script on front page (where the form lives).
//    Server: verifies the token before CF7 sends mail; marks as spam if invalid.

// Load Turnstile in explicit render mode — we call turnstile.render() manually
// from JS so we control exactly when it initialises relative to CF7.
add_action( 'wp_head', function () {
    if ( is_front_page() ) {
        echo '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>' . "\n";
    }
}, 5 );

// Inject a pre-created hidden input + a mount point into the CF7 form.
// We own the hidden input — Turnstile's callback writes into it, so the
// token is guaranteed to be in the DOM when CF7 builds its FormData.
// The mount point is a <span>, not a <div>: CF7 wraps the submit in a <p>,
// and a <div> inside a <p> makes the HTML parser auto-close the paragraph,
// leaving the widget, submit and spinner as stray direct children of the
// form (which is why they used to survive the `sent` state).
add_filter( 'wpcf7_form_elements', function ( $elements ) {
    $widget  = '<input type="hidden" name="cf-turnstile-response" id="nc-ts-token" value="">';
    $widget .= '<span id="nc-ts-widget"></span>';
    $result  = preg_replace( '/(<(?:input[^>]+type=["\']submit["\'][^>]*|button[^>]+type=["\']submit["\'][^>]*)>)/i', $widget . '$1', $elements, 1 );
    return $result !== null ? $result : $elements;
} );

// Explicitly render the Turnstile widget after the page loads.
add_action( 'wp_footer', function () {
    if ( ! is_front_page() ) {
        return;
    }
    ?>
    <script>
    (function () {
        'use strict';

        function mountTurnstile() {
            var container = document.getElementById('nc-ts-widget');
            var tokenInput = document.getElementById('nc-ts-token');
            if (!container || !tokenInput || typeof turnstile === 'undefined') { return; }

            var widgetId = turnstile.render(container, {
                sitekey: '0x4AAAAAACq4qpE9syPB_1JX',
                callback: function (token) {
                    tokenInput.value = token;
                },
                'error-callback': function () {
                    tokenInput.value = '';
                },
                'expired-callback': function () {
                    tokenInput.value = '';
                    turnstile.reset(widgetId);
                }
            });
        }

        // Turnstile loads async — poll until the API is ready.
        var attempts = 0;
        var poll = setInterval(function () {
            if (typeof turnstile !== 'undefined') {
                clearInterval(poll);
                mountTurnstile();
            } else if (++attempts > 40) { // give up after ~4s
                clearInterval(poll);
            }
        }, 100);
    }());
    </script>
    <?php
}, 30 );

add_filter( 'wpcf7_spam', function ( $spam ) {
    if ( $spam ) {
        return $spam; // already caught by another check
    }

    $token  = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
    $secret = defined( 'NC_TURNSTILE_SECRET' ) ? NC_TURNSTILE_SECRET : '';

    if ( empty( $token ) ) {
        return true;
    }

    if ( empty( $secret ) ) {
        return false; // misconfigured — fail open rather than block everyone
    }

    $response = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'body' => [
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
        ],
    ] );

    if ( is_wp_error( $response ) ) {
        return false; // network error → fail open, don't block legitimate users
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    return empty( $body['success'] ); // true = spam if verification failed
} );

// 7. Force our custom templates to win against Elementor's template_include hook.
//    Elementor overrides template selection at priority 12; we run at 999.
add_filter( 'template_include', function ( $template ) {
    if ( is_front_page() ) {
        $ours = get_stylesheet_directory() . '/front-page.php';
        if ( file_exists( $ours ) ) {
            return $ours;
        }
    }
    if ( is_page( 'writing' ) ) {
        $ours = get_stylesheet_directory() . '/page-writing.php';
        if ( file_exists( $ours ) ) {
            return $ours;
        }
    }
    if ( is_page( 'press' ) ) {
        $ours = get_stylesheet_directory() . '/page-press.php';
        if ( file_exists( $ours ) ) {
            return $ours;
        }
    }
    return $template;
}, 999 );
