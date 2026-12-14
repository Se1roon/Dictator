// Server page: keeps the status badge, the last check and the current response time up to date.
// Every 30 seconds it asks GET /servers/{id}/status, which answers JSON:
//   { "status": "down", "statusLabel": "Down",
//     "lastCheck": { "at": "...", "summary": "Last check 12s ago · HTTP 500", "failed": true, "responseText": "HTTP 500" },
//     "ongoingIncidentId": 42 }
// When the server went up or down since the page was loaded, the rest of the page (incident banner,
// charts) is out of date: a notice offers to reload it.

import { requestJson } from './api.js';
import { message } from './messages.js';

const REFRESH_MS = 30_000;

export function initServerStatus() {
    const header = document.querySelector('[data-server-status]');

    if (!header)
        return;

    const url = header.dataset.serverStatus;
    const loaded = { status: header.dataset.status, incident: header.dataset.incident };
    let timer = null;
    let stopped = false;

    const refresh = async () => {
        timer = null;

        if (!document.hidden) {
            try {
                show(await requestJson(url));
            } catch (error) {
                // Deleted in another tab, or no access any more: nothing left to watch.
                // Offline or a server error: try again next time.
                if (error.status === 403 || error.status === 404) {
                    stopped = true;
                    return;
                }
            }
        }

        schedule();
    };

    const schedule = () => {
        if (timer === null && !stopped)
            timer = window.setTimeout(refresh, REFRESH_MS);
    };

    const show = (data) => {
        const badge = header.querySelector('[data-server-badge] .badge');
        badge.className = `badge badge--${data.status}`;
        badge.textContent = data.statusLabel;

        const failed = data.lastCheck.at !== null && data.lastCheck.failed;

        const lastCheck = document.querySelector('[data-server-last-check]');
        if (lastCheck) {
            lastCheck.textContent = data.lastCheck.summary;
            lastCheck.classList.toggle('text-down', failed);
            lastCheck.classList.toggle('text-up', data.lastCheck.at !== null && !failed);
        }

        const response = document.querySelector('[data-server-response]');
        if (response) {
            response.textContent = data.lastCheck.responseText;
            response.classList.toggle('text-down', failed);
            response.classList.toggle('stat__value--text', failed);
        }

        if (data.status !== loaded.status || String(data.ongoingIncidentId ?? '') !== loaded.incident)
            showChangedNotice(header);
    };

    // Back to the tab after a while: refresh right away instead of waiting for the timer
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && timer !== null) {
            window.clearTimeout(timer);
            refresh();
        }
    });

    schedule();
}

/**
 * "The status of this server has changed. [Reload]" under the heading, once.
 */
function showChangedNotice(header) {
    if (document.getElementById('status-changed'))
        return;

    const notice = document.createElement('div');
    notice.className = 'status-notice';
    notice.id = 'status-changed';
    notice.setAttribute('role', 'status');

    const text = document.createElement('p');
    text.className = 'status-notice__text';
    text.textContent = message('statusChanged');

    const reload = document.createElement('button');
    reload.type = 'button';
    reload.className = 'button button--secondary button--small';
    reload.textContent = message('reload');
    reload.addEventListener('click', () => window.location.reload());

    notice.append(text, reload);
    header.after(notice);
}
