// Forms marked data-fetch are sent with fetch() instead of loading a new page.
//
// The server answers the same form address in JSON when asked to (see api.js): a message to show,
// plus data for the page, which page modules get from the form's "fetch-form:success" event
// (e.g. alerts-switch.js flips the switch). Field errors (422) are shown under the fields.
// While the request runs the form is marked busy and its button says what is happening ("Sending…").
//
// Without JavaScript the same forms post normally and the server redirects back with a flash message.

import { requestJson } from './api.js';
import { showToast } from './toast.js';
import { clearFieldError, showFieldError } from './validation.js';

const idleLabels = new WeakMap();

export function initFetchForms() {
    document.querySelectorAll('form[data-fetch]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) // stopped by validation.js
                return;

            event.preventDefault();
            send(form, event.submitter ?? null);
        });
    });
}

async function send(form, submitter) {
    if (form.getAttribute('aria-busy') === 'true')
        return; // a double click: the first request is still running

    // Read the fields before marking the form busy; the clicked button's name/value is included
    const body = new FormData(form, submitter && submitter.form === form ? submitter : null);
    setBusy(form, submitter, true);

    try {
        const data = await requestJson(form.action, { method: 'POST', body });

        for (const field of form.elements)
            clearFieldError(field);

        if (data.message)
            showToast(data.message);

        form.dispatchEvent(new CustomEvent('fetch-form:success', { detail: data }));
    } catch (error) {
        if (error.status === 422 && error.data.errors)
            showServerErrors(form, error.data.errors);

        showToast(error.message, 'error');
        form.dispatchEvent(new CustomEvent('fetch-form:error', { detail: error }));
    } finally {
        setBusy(form, submitter, false);
    }
}

/**
 * Field errors from a 422 answer: { "recipient": "Enter a valid email address." }
 */
function showServerErrors(form, errors) {
    let first = null;

    for (const [name, text] of Object.entries(errors)) {
        const field = form.elements.namedItem(name);

        if (field instanceof HTMLElement) {
            showFieldError(field, text);
            first ??= field;
        }
    }

    first?.focus();
}

/**
 * Marks the form busy. The button isn't disabled (that would drop keyboard focus); repeated
 * submits are ignored instead (see send()). Its text changes to data-busy-label while busy.
 */
function setBusy(form, submitter, busy) {
    form.setAttribute('aria-busy', String(busy));

    if (!submitter)
        return;

    submitter.classList.toggle('is-busy', busy);
    submitter.setAttribute('aria-disabled', String(busy));

    const label = [...submitter.childNodes].reverse()
        .find((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '');

    if (!label || !submitter.dataset.busyLabel)
        return;

    if (busy) {
        idleLabels.set(submitter, label.textContent);
        label.textContent = ` ${submitter.dataset.busyLabel} `;
    } else if (idleLabels.has(submitter)) {
        label.textContent = idleLabels.get(submitter);
    }
}
