/**
 * The ONLY place the frontend talks HTTP. Every *Api.js module goes through
 * this wrapper, so headers, CSRF, base URL and error handling live in one place.
 */

const BASE_URL = '/api';

export class ApiError extends Error {
    /**
     * @param {string} message
     * @param {number} status
     * @param {Record<string, string[]>} errors Field validation errors (422).
     * @param {object} payload The full JSON error body.
     */
    constructor(message, status, errors = {}, payload = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
        this.payload = payload;
    }
}

let unauthorizedHandler = null;

/**
 * Called whenever the server answers 401 (e.g. the session expired).
 * Registered once in app.js.
 */
export function onUnauthorized(handler) {
    unauthorizedHandler = handler;
}

/**
 * Laravel sets an XSRF-TOKEN cookie on every response; echoing it back in a
 * header proves the request came from this app (CSRF protection).
 */
function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

async function request(method, path, body = undefined) {
    const token = xsrfToken();
    // FormData (file uploads) sets its own multipart Content-Type.
    const isForm = body instanceof FormData;

    const response = await fetch(`${BASE_URL}${path}`, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token && { 'X-XSRF-TOKEN': token }),
            ...(body !== undefined && !isForm && { 'Content-Type': 'application/json' }),
        },
        body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    });

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        if (response.status === 401) {
            unauthorizedHandler?.();
        }

        throw new ApiError(
            payload.message ?? `Request failed with status ${response.status}`,
            response.status,
            payload.errors ?? {},
            payload,
        );
    }

    return payload;
}

export const httpClient = {
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body),
    put: (path, body) => request('PUT', path, body),
    delete: (path) => request('DELETE', path),
    /** POST a FormData body (multipart), e.g. a file upload. */
    upload: (path, formData) => request('POST', path, formData),
};
