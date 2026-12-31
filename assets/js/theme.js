/* ============================================================
   ThirrMjeshtrin — Global Theme Manager (v4)
   Kontrollon Night Mode në të gjitha faqet.
   Sinkronizon: html.dark, body.dark, data-theme, localStorage.
   Lëshon event 'themechange' për komponentët (p.sh. harta).
   ============================================================ */
(function () {
    'use strict';

    var html = document.documentElement;
    var STORAGE_KEY = 'theme';

    function getStored() {
        var v = localStorage.getItem(STORAGE_KEY);
        return (v === 'dark' || v === 'light') ? v : null;
    }

    function getPreferred() {
        var stored = getStored();
        if (stored) return stored;
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }

    function updateToggles(theme) {
        var isDark = theme === 'dark';
        document.querySelectorAll('#themeToggle, .theme-toggle').forEach(function (toggle) {
            var icon = toggle.querySelector('.theme-icon');
            if (icon) icon.textContent = isDark ? '☀️' : '🌙';
            var label = isDark ? 'Kalo në light mode' : 'Kalo në night mode';
            toggle.setAttribute('title', label);
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            var text = toggle.querySelector('.theme-label');
            if (text) text.textContent = isDark ? 'Day mode' : 'Night mode';
        });
    }

    function applyTheme(theme) {
        var isDark = theme === 'dark';

        html.classList.toggle('dark', isDark);
        if (document.body) document.body.classList.toggle('dark', isDark);
        html.setAttribute('data-theme', isDark ? 'dark' : 'light');

        updateToggles(theme);

        try {
            window.dispatchEvent(new CustomEvent('themechange', {
                detail: { theme: theme, isDark: isDark }
            }));
        } catch (e) {
            var evt = document.createEvent('Event');
            evt.initEvent('themechange', true, true);
            evt.detail = { theme: theme, isDark: isDark };
            window.dispatchEvent(evt);
        }
    }

    function setTheme(theme) {
        var next = theme === 'dark' ? 'dark' : 'light';
        localStorage.setItem(STORAGE_KEY, next);
        applyTheme(next);
    }

    function toggleTheme(e) {
        if (e) e.preventDefault();
        var current = html.classList.contains('dark') ? 'dark' : 'light';
        setTheme(current === 'dark' ? 'light' : 'dark');
    }

    function bindToggles() {
        document.querySelectorAll('#themeToggle, .theme-toggle').forEach(function (toggle) {
            if (toggle.dataset.themeBound === '1') return;
            toggle.dataset.themeBound = '1';
            toggle.addEventListener('click', toggleTheme);
        });
    }

    function init() {
        applyTheme(getPreferred());
        bindToggles();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.ThirrTheme = {
        get: function () { return html.classList.contains('dark') ? 'dark' : 'light'; },
        set: setTheme,
        toggle: toggleTheme,
        apply: applyTheme
    };
})();
