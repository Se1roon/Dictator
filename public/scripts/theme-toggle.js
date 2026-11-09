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
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const sync = () => {
                const isDark = root.dataset.theme === 'dark';

                button.setAttribute('aria-pressed', String(isDark));
                button.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
            };

            button.addEventListener('click', () => {
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                save(root.dataset.theme);
                sync();
            });

            sync();
            button.hidden = false; // Only shown when JS can actually toggle.
        });
    });
})();
