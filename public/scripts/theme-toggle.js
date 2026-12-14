// Light/dark theme switching.

(() => {
    const STORAGE_KEY = 'dictator-theme';
    const root = document.documentElement;

    const readSaved = () => {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch {
            return null;
        }
    };

    const save = (theme) => {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            // Storage blocked (e.g. private mode) - theme just won't persist.
        }
    };

    const saved = readSaved();
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    root.dataset.theme = saved === 'light' || saved === 'dark'
        ? saved
        : (prefersDark ? 'dark' : 'light');

    document.addEventListener('DOMContentLoaded', () => {
        // A page can have several toggles (e.g. desktop top bar and mobile header); keep them all in sync.
        const buttons = document.querySelectorAll('[data-theme-toggle]');

        const syncAll = () => {
            const isDark = root.dataset.theme === 'dark';

            // Labels come from the page (data-label-*), so they are in the page's language
            buttons.forEach((button) => {
                button.setAttribute('aria-pressed', String(isDark));
                button.setAttribute('aria-label', isDark
                    ? (button.dataset.labelLight || 'Switch to light theme')
                    : (button.dataset.labelDark || 'Switch to dark theme'));
            });
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                save(root.dataset.theme);
                syncAll();
            });

            button.hidden = false; // Only shown when JS can actually toggle.
        });

        syncAll();
    });
})();
