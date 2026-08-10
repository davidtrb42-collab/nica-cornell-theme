/**
 * nc-shared.js — behaviour shared by all three custom templates.
 * Replaces the nav-toggle and tagline-portal blocks that were previously
 * duplicated inline in front-page.php, page-writing.php and page-press.php.
 *
 * Emits 'nc:navchange' on document whenever the mobile menu opens/closes,
 * so page-specific scripts (e.g. the writing page's controls-bar sealer)
 * can react without owning the toggle.
 */
(function () {
    'use strict';

    var nav    = document.getElementById('nc-nav');
    var toggle = document.getElementById('nc-nav-toggle');

    /* ------------------------------------------------------------------
       Mobile menu toggle
       ------------------------------------------------------------------ */
    function setMenu(open) {
        nav.classList.toggle('is-open', open);
        toggle.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
        document.body.style.overflow = open ? 'hidden' : '';
        document.dispatchEvent(new CustomEvent('nc:navchange', { detail: { open: open } }));
    }

    if (nav && toggle) {
        toggle.addEventListener('click', function () {
            setMenu(!nav.classList.contains('is-open'));
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setMenu(false);
                toggle.focus();
            }
        });

        // Close the menu when an in-page hash link is tapped
        document.querySelectorAll('#nc-nav-links a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function () {
                setMenu(false);
            });
        });
    }

    /* ------------------------------------------------------------------
       Tagline portal — tooltip rendered position:fixed on <body> so it
       escapes overflow clipping. Desktop: hover. Mobile: click to pin.
       ------------------------------------------------------------------ */
    (function () {
        var reveals = document.querySelectorAll('.nc-tagline-reveal');
        if (!reveals.length) { return; }

        var portal = document.createElement('div');
        portal.className = 'nc-tagline-portal';
        document.body.appendChild(portal);

        var activeReveal = null;

        function positionPortal(btn, text) {
            var r = btn.getBoundingClientRect();
            portal.textContent = text;
            portal.style.top = (r.bottom + 8) + 'px';
            portal.style.opacity = '1';
            var left = Math.min(r.left, window.innerWidth - portal.offsetWidth - 16);
            portal.style.left = Math.max(0, left) + 'px';
        }

        function hidePortal() {
            portal.style.opacity = '0';
        }

        reveals.forEach(function (reveal) {
            var btn = reveal.querySelector('.nc-tagline-btn');
            var box = reveal.querySelector('.nc-tagline-box');
            if (!btn || !box) { return; }

            btn.setAttribute('aria-expanded', 'false');

            reveal.addEventListener('mouseenter', function () {
                positionPortal(btn, box.textContent);
            });
            reveal.addEventListener('mouseleave', function () {
                if (activeReveal !== reveal) { hidePortal(); }
            });

            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (activeReveal === reveal) {
                    activeReveal.querySelector('.nc-tagline-btn').setAttribute('aria-expanded', 'false');
                    activeReveal = null;
                    hidePortal();
                } else {
                    if (activeReveal) {
                        activeReveal.querySelector('.nc-tagline-btn').setAttribute('aria-expanded', 'false');
                    }
                    activeReveal = reveal;
                    btn.setAttribute('aria-expanded', 'true');
                    positionPortal(btn, box.textContent);
                }
            });
        });

        document.addEventListener('click', function () {
            if (activeReveal) {
                activeReveal.querySelector('.nc-tagline-btn').setAttribute('aria-expanded', 'false');
                activeReveal = null;
                hidePortal();
            }
        });
    }());

}());
