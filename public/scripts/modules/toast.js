// Short messages after an action that didn't reload the page (with a reload, the server shows
// them at the top of the page instead). They appear in one live region, so screen readers read them.

import { message } from './messages.js';

const SUCCESS_VISIBLE_MS = 6000;

let region = null;

/**
 * Creates the (empty) live region. It has to exist before a message is put into it,
 * otherwise screen readers may not announce the first one.
 */
export function initToasts() {
    region = document.createElement('div');
    region.className = 'toasts';
    region.setAttribute('aria-live', 'polite');
    document.body.append(region);
}

/**
 * Shows a message. Success messages go away by themselves; errors stay until closed,
 * so there is time to read them.
 *
 * @param {string} text
 * @param {'success'|'error'} type
 */
export function showToast(text, type = 'success') {
    if (!region)
        initToasts();

    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;

    if (type === 'error')
        toast.setAttribute('role', 'alert');

    const textElement = document.createElement('p');
    textElement.className = 'toast__text';
    textElement.textContent = text; // never innerHTML: the text may contain user input

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast__close';
    close.setAttribute('aria-label', message('dismiss'));
    close.innerHTML = '<span class="icon icon--x" aria-hidden="true"></span>';
    close.addEventListener('click', () => toast.remove());

    toast.append(textElement, close);
    region.append(toast);

    if (type === 'success')
        window.setTimeout(() => toast.remove(), SUCCESS_VISIBLE_MS);
}
