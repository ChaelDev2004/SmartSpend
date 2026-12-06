(function () {
    'use strict';

    var reduceMotion = false;
    var animTimer = null;

    try {
        reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) { /* ignore */ }

    function isDarkTheme() {
        return document.documentElement.classList.contains('dark-mode')
            || document.documentElement.classList.contains('dark')
            || document.documentElement.getAttribute('data-theme') === 'dark'
            || localStorage.getItem('ss_theme') === 'dark'
            || localStorage.getItem('darkMode') === 'enabled';
    }

    function syncSwitches(isLight) {
        document.querySelectorAll('.js-theme-switch').forEach(function (input) {
            input.checked = isLight;
        });

        var status = document.getElementById('darkModeStatus');
        if (status) {
            status.textContent = isLight ? 'Off' : 'On';
        }
    }

    function playThemeAnimation(originEl) {
        if (reduceMotion) return;

        var root = document.documentElement;
        root.classList.add('theme-animate', 'theme-switching');

        var x = '50%';
        var y = '12%';
        if (originEl && originEl.getBoundingClientRect) {
            var rect = originEl.getBoundingClientRect();
            x = (rect.left + rect.width / 2) + 'px';
            y = (rect.top + rect.height / 2) + 'px';
        }
        root.style.setProperty('--theme-x', x);
        root.style.setProperty('--theme-y', y);

        var old = document.querySelector('.theme-transition-overlay');
        if (old && old.parentNode) old.parentNode.removeChild(old);

        var overlay = document.createElement('div');
        overlay.className = 'theme-transition-overlay';
        overlay.setAttribute('aria-hidden', 'true');
        document.body.appendChild(overlay);

        if (animTimer) clearTimeout(animTimer);
        animTimer = setTimeout(function () {
            root.classList.remove('theme-switching');
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
            // Keep theme-animate briefly so colors finish morphing, then drop it
            setTimeout(function () {
                root.classList.remove('theme-animate');
            }, 80);
        }, 560);
    }

    function setThemeClasses(theme) {
        var dark = theme === 'dark';
        var root = document.documentElement;

        root.classList.toggle('dark-mode', dark);
        root.classList.toggle('dark', dark);
        root.setAttribute('data-theme', theme);
        if (document.body) {
            document.body.classList.toggle('dark-mode', dark);
            document.body.classList.toggle('dark', dark);
            document.body.setAttribute('data-theme', theme);
        }
    }

    function applyTheme(theme, opts) {
        var dark = theme === 'dark';
        var options = opts || {};
        var current = document.documentElement.getAttribute('data-theme') || (isDarkTheme() ? 'dark' : 'light');
        var changed = current !== theme;

        var run = function () {
            setThemeClasses(theme);

            try {
                localStorage.setItem('ss_theme', theme);
                localStorage.setItem('darkMode', dark ? 'enabled' : 'disabled');
                localStorage.setItem('instructor-theme', theme);
            } catch (e) { /* ignore */ }

            if (!options.skipSync) {
                syncSwitches(!dark);
            }

            if (changed && !options.silent) {
                playThemeAnimation(options.origin || null);
            }

            window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: theme } }));
        };

        if (changed && !options.silent && !reduceMotion && typeof document.startViewTransition === 'function') {
            try {
                document.startViewTransition(run);
                return;
            } catch (e) {
                // Fall through to normal apply
            }
        }

        run();
    }

    function bootTheme() {
        applyTheme(isDarkTheme() ? 'dark' : 'light', { skipSync: false, silent: true });
        // Enable morph transitions after first paint so boot is instant
        requestAnimationFrame(function () {
            document.documentElement.classList.add('theme-animate');
        });
    }

    function bindSwitches() {
        document.querySelectorAll('.js-theme-switch').forEach(function (input) {
            if (input.dataset.themeBound === '1') return;
            input.dataset.themeBound = '1';
            input.addEventListener('change', function () {
                applyTheme(input.checked ? 'light' : 'dark', {
                    origin: input.closest('.theme-switch') || input
                });
            });
        });
    }

    window.SmartSpendTheme = {
        apply: applyTheme,
        isDark: isDarkTheme,
        toggle: function (origin) {
            applyTheme(isDarkTheme() ? 'light' : 'dark', { origin: origin || null });
        }
    };

    window.toggleDarkMode = function () {
        window.SmartSpendTheme.toggle();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            bootTheme();
            bindSwitches();
        });
    } else {
        bootTheme();
        bindSwitches();
    }
})();
