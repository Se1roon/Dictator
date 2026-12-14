// Overview: every 60 seconds, fetch the page again and replace only the parts marked data-live
// (stats, table rows, banners...). The search box, an open dialog and the scroll position stay.

export function initLiveRefresh() {
    const liveParts = document.querySelectorAll('[data-live]');

    if (liveParts.length > 0) {
        const REFRESH_MS = 60_000;
        let timer = null;

        const refresh = async () => {
            timer = null;

            if (document.hidden || document.querySelector('dialog[open]')) {
                schedule();
                return;
            }

            try {
                const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });

                if (!response.ok || new URL(response.url).pathname === '/login')
                    return; // signed out or an error: stop refreshing, the next click will show why

                const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');

                document.querySelectorAll('[data-live]').forEach((part) => {
                    const replacement = fresh.querySelector(`[data-live="${part.dataset.live}"]`);

                    if (replacement)
                        part.innerHTML = replacement.innerHTML;
                });
            } catch {
                // Offline for a moment: try again next time
            }

            schedule();
        };

        const schedule = () => {
            if (timer === null)
                timer = window.setTimeout(refresh, REFRESH_MS);
        };

        // Coming back to the tab after a while: refresh right away
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && timer !== null) {
                window.clearTimeout(timer);
                timer = null;
                refresh();
            }
        });

        schedule();
    }
}
