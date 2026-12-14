// Small enhancements for signed-in pages. Everything also works without JavaScript:
// dialog links are real links (/servers/new, /servers/{id}/edit) that render the dialog open.

(() => {
    const showModal = (dialog) => {
        if (dialog.open)
            dialog.close(); // opened by the server as a plain element; reopen it as a modal
        dialog.showModal();
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Links that open a dialog in place instead of loading its page. One listener on the document,
        // so links inside auto-refreshed parts of the page keep working after they are replaced.
        document.addEventListener('click', (event) => {
            const link = event.target.closest('[data-dialog-open]');
            const dialog = link && document.getElementById(link.dataset.dialogOpen);

            if (!dialog)
                return;

            event.preventDefault();
            showModal(dialog);
        });

        document.querySelectorAll('dialog.modal').forEach((dialog) => {
            // Rendered open (e.g. after a failed submit): make it a real modal
            if (dialog.open)
                showModal(dialog);

            // Cancel / × close the dialog instead of navigating
            dialog.querySelectorAll('[data-dialog-close]').forEach((control) => {
                control.addEventListener('click', (event) => {
                    event.preventDefault();
                    dialog.close();
                });
            });

            // Clicking the dark backdrop closes it too
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog)
                    dialog.close();
            });

            // After closing, show the page's own address (e.g. /servers/new -> /)
            dialog.addEventListener('close', () => {
                const closeUrl = dialog.dataset.closeUrl;

                if (closeUrl && window.location.pathname !== closeUrl)
                    history.replaceState(null, '', closeUrl);
            });
        });

        // Ask before destructive actions, e.g. deleting a server
        document.querySelectorAll('[data-confirm]').forEach((control) => {
            control.addEventListener('click', (event) => {
                if (!window.confirm(control.dataset.confirm))
                    event.preventDefault();
            });
        });

        // Filter forms apply as soon as a dropdown changes or Enter is pressed in the search box;
        // their Filter button is only needed without JavaScript
        document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
            const controls = document.querySelectorAll(`[form="${form.id}"]`);

            controls.forEach((control) => {
                if (control.matches('[data-autosubmit-button]')) {
                    control.hidden = true;
                } else if (control.tagName === 'SELECT' || control.type === 'date') {
                    control.addEventListener('change', () => form.requestSubmit());
                } else if (control.type === 'search') {
                    control.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            form.requestSubmit();
                        }
                    });
                    control.addEventListener('search', () => form.requestSubmit()); // the "clear" × in the box
                }
            });
        });

        // Response-time chart: show the nearest point's time and value under the pointer
        document.querySelectorAll('[data-chart]').forEach((chart) => {
            const plot = chart.querySelector('[data-chart-plot]');
            const cursor = chart.querySelector('[data-chart-cursor]');
            const dot = chart.querySelector('[data-chart-dot]');
            const tooltip = chart.querySelector('[data-chart-tooltip]');
            const points = JSON.parse(chart.querySelector('[data-chart-points]').textContent);

            if (!plot || points.length === 0)
                return;

            const show = (event) => {
                const box = plot.getBoundingClientRect();
                const pointer = ((event.clientX - box.left) / box.width) * 100;

                let nearest = points[0];
                points.forEach((point) => {
                    if (Math.abs(point.left - pointer) < Math.abs(nearest.left - pointer))
                        nearest = point;
                });

                cursor.style.left = `${nearest.left}%`;
                dot.style.left = `${nearest.left}%`;
                dot.style.top = `${nearest.top}%`;
                tooltip.querySelector('[data-chart-tooltip-time]').textContent = nearest.label;
                tooltip.querySelector('[data-chart-tooltip-value]').textContent = `${nearest.value} ms`;

                // Keep the tooltip inside the chart: right of the point, or left of it near the right edge
                const onRight = nearest.left < 70;
                tooltip.style.left = onRight ? `calc(${nearest.left}% + 12px)` : '';
                tooltip.style.right = onRight ? '' : `calc(${100 - nearest.left}% + 12px)`;

                cursor.hidden = false;
                dot.hidden = false;
                tooltip.hidden = false;
            };

            const hide = () => {
                cursor.hidden = true;
                dot.hidden = true;
                tooltip.hidden = true;
            };

            plot.addEventListener('pointermove', show);
            plot.addEventListener('pointerdown', show); // touch: tap to see a value
            plot.addEventListener('pointerleave', hide);
        });

        // Overview: every 60 seconds, fetch the page again and replace only the parts marked data-live
        // (stats, table rows, banners...). The search box, an open dialog and the scroll position stay.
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

        // The endpoint placeholder follows the chosen protocol
        document.querySelectorAll('[data-protocol-select]').forEach((select) => {
            const input = document.getElementById(select.dataset.protocolSelect);

            if (!input)
                return;

            const sync = () => {
                input.placeholder = select.value === 'tcp'
                    ? 'db.example.com:5432'
                    : `${select.value}://api.example.com/health`;
            };

            select.addEventListener('change', sync);
            sync();
        });

        // Profile picture: say at once that a file is too large or not a picture, before uploading it.
        // Only a convenience; the server checks the file itself (AvatarProcessor).
        document.querySelectorAll('input[type="file"][data-max-bytes]').forEach((input) => {
            const allowed = input.accept.split(',').map((extension) => extension.trim().toLowerCase());

            input.addEventListener('change', () => {
                const file = input.files[0];
                let problem = '';

                if (file && !allowed.some((extension) => file.name.toLowerCase().endsWith(extension)))
                    problem = input.dataset.labelType;
                else if (file && file.size > Number(input.dataset.maxBytes))
                    problem = input.dataset.labelTooLarge;

                input.setCustomValidity(problem);
                if (problem)
                    input.reportValidity();
            });
        });
    });
})();
