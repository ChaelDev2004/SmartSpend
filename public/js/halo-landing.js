(function () {
    'use strict';

    function initNavScroll() {
        var nav = document.getElementById('navbar');
        if (!nav) return;

        var onScroll = function () {
            nav.classList.toggle('is-scrolled', window.scrollY > 24);
        };

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    function initMobileMenu() {
        var toggle = document.getElementById('menuToggle');
        var panel = document.getElementById('mobilePanel');
        if (!toggle || !panel) return;

        var close = function () {
            panel.classList.remove('is-open');
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };

        var open = function () {
            panel.hidden = false;
            panel.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
        };

        toggle.addEventListener('click', function () {
            if (panel.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });

        panel.querySelectorAll('[data-close-menu]').forEach(function (link) {
            link.addEventListener('click', close);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') close();
        });
    }

    function initSmoothAnchors() {
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (e) {
                var href = this.getAttribute('href');
                if (!href || href === '#') return;
                var target = document.querySelector(href);
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    function initDownloadPrompts() {
        var bar = document.getElementById('dlBar');
        var modal = document.getElementById('dlModal');
        if (!bar || !modal) return;

        var BAR_KEY = 'smartspend.dlbar.dismissed';
        var MODAL_KEY = 'smartspend.dlmodal.seen';

        function remember(key) {
            try { localStorage.setItem(key, '1'); } catch (e) { /* ignore */ }
        }

        function seen(key) {
            try { return localStorage.getItem(key) === '1'; } catch (e) { return false; }
        }

        function showBar() {
            bar.classList.add('is-open');
            document.body.classList.add('has-dl-bar');
        }

        function hideBar() {
            bar.classList.remove('is-open');
            document.body.classList.remove('has-dl-bar');
        }

        function closeModal() {
            modal.classList.remove('is-open');
            remember(MODAL_KEY);
            if (!seen(BAR_KEY)) showBar();
        }

        var barClose = document.getElementById('dlBarClose');
        if (barClose) {
            barClose.addEventListener('click', function () {
                hideBar();
                remember(BAR_KEY);
            });
        }

        var later = document.getElementById('dlModalLater');
        if (later) later.addEventListener('click', closeModal);

        document.querySelectorAll('[data-dl]').forEach(function (link) {
            link.addEventListener('click', function () {
                remember(MODAL_KEY);
                remember(BAR_KEY);
                modal.classList.remove('is-open');
                hideBar();
            });
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
        });

        window.setTimeout(function () {
            if (!seen(MODAL_KEY)) {
                modal.classList.add('is-open');
            } else if (!seen(BAR_KEY)) {
                showBar();
            }
        }, 1500);
    }

    document.addEventListener('DOMContentLoaded', function () {
        initNavScroll();
        initMobileMenu();
        initSmoothAnchors();
        initDownloadPrompts();
    });
})();
