(function () {
    'use strict';

    var storageKey = 'clinicWebsiteTheme';

    function readTheme() {
        try {
            return window.localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light';
        } catch (error) {
            return 'light';
        }
    }

    function applyTheme(theme) {
        var selected = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', selected);

        var toggle = document.getElementById('cw-theme-toggle');
        if (toggle) {
            toggle.checked = selected === 'dark';
            toggle.setAttribute('aria-checked', selected === 'dark' ? 'true' : 'false');
        }
    }

    // Apply the saved theme before the page is painted.
    applyTheme(readTheme());

    function initializeToggle() {
        var toggle = document.getElementById('cw-theme-toggle');
        if (!toggle) {
            return;
        }

        // Sync the switch UI with the theme applied before page rendering.
        applyTheme(readTheme());

        toggle.addEventListener('change', function () {
            var selected = toggle.checked ? 'dark' : 'light';
            applyTheme(selected);

            try {
                window.localStorage.setItem(storageKey, selected);
            } catch (error) {
                // Theme still works for the current page if storage is unavailable.
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeToggle);
    } else {
        initializeToggle();
    }
})();