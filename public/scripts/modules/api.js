// Requests to the app's JSON endpoints with fetch().
//
// The app answers JSON when asked with "Accept: application/json": data on success, and on failure
// { "error": "...", "message": "..." } with a matching status: 401 signed out, 403 forbidden or an
// expired form, 404 not found or not yours, 422 invalid fields (plus "errors" per field),
// 429 too soon (plus a Retry-After header), 5xx something broke.

import { message } from './messages.js';

/**
 * A request that failed: an error status from the server (with its message), or no answer at all
 * (status 0: offline, server down).
 */
export class RequestError extends Error {
    constructor(status, text, data = {}) {
        super(text);
        this.name = 'RequestError';
        this.status = status;
        this.data = data;
    }
}

/**
 * Sends a request and returns the JSON the server answered with.
 * Throws RequestError for an error status (4xx, 5xx) or when the server can't be reached.
 */
export async function requestJson(url, { method = 'GET', body = null } = {}) {
    let response;

    try {
        response = await fetch(url, {
            method,
            body,
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
    } catch {
        throw new RequestError(0, message('networkError'));
    }

    // An error page from the web server itself (e.g. 413, 502) isn't JSON
    const data = await response.json().catch(() => ({}));

    if (response.ok)
        return data;

    // Signed out in the meantime (session ended, password changed elsewhere): nothing here works any more
    if (response.status === 401)
        window.location.assign('/login');

    throw new RequestError(response.status, data.message || message('serverError'), data);
}
