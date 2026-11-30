/**
 * The ONLY place the frontend talks HTTP. Every *Api.js module goes through
 * this wrapper, so headers, base URL and error handling live in one place.
 */

const BASE_URL = '/api';

export class ApiError extends Error {
    /**
     * @param {string} message
     * @param {number} status
     * @param {Record<string, string[]>} errors Field validation errors (422).
     */
    constructor(message, status, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

async function request(method, path, body = undefined) {
    const response = await fetch(`${BASE_URL}${path}`, {
        method,
        headers: {
            Accept: 'application/json',
            ...(body !== undefined && { 'Content-Type': 'application/json' }),
        },
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    if (response.status === 204) {
        return null;
    }

    const payload = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new ApiError(
            payload.message ?? `Request failed with status ${response.status}`,
            response.status,
            payload.errors ?? {},
        );
    }

    return payload;
}

export const httpClient = {
    get: (path) => request('GET', path),
    post: (path, body) => request('POST', path, body),
    put: (path, body) => request('PUT', path, body),
    delete: (path) => request('DELETE', path),
};
