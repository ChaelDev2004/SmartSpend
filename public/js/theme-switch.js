(function () {
    'use strict';

    function isDarkTheme() {
        return document.documentElement.classList.contains('dark-mode')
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

    function applyTheme(theme, opts) {
        var dark = theme === 'dark';
        var options = opts || {};

        document.documentElement.classList.toggle('dark-mode', dark);
        document.documentElement.setAttribute('data-theme', theme);
        if (document.body) {
            document.body.classList.toggle('dark-mode', dark);
            document.body.setAttribute('data-theme', theme);
        }

        try {
            localStorage.setItem('ss_theme', theme);
            localStorage.setItem('darkMode', dark ? 'enabled' : 'disabled');
            localStorage.setItem('instructor-theme', theme);
        } catch (e) { /* ignore */ }

        if (!options.skipSync) {
            syncSwitches(!dark);
        }

        window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: theme } }));
    }

    function bootTheme() {
        applyTheme(isDarkTheme() ? 'dark' : 'light', { skipSync: false });
    }

    function bindSwitches() {
        document.querySelectorAll('.js-theme-switch').forEach(function (input) {
            if (input.dataset.themeBound === '1') return;
            input.dataset.themeBound = '1';
            input.addEventListener('change', function () {
                // checked = sun/light, unchecked = moon/dark
                applyTheme(input.checked ? 'light' : 'dark');
            });
        });
    }

    // Expose for legacy onclick handlers
    window.SmartSpendTheme = {
        apply: applyTheme,
        isDark: isDarkTheme,
        toggle: function () {
            applyTheme(isDarkTheme() ? 'light' : 'dark');
        }
    };

    // Keep legacy toggleDarkMode() working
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
