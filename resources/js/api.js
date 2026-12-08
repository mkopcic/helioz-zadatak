/**
 * Thin wrapper around fetch for the people API (same origin, JSON only).
 */

export class ApiError extends Error {
    /**
     * @param {string} message  Human-readable message.
     * @param {number|null} status  HTTP status, or null when the server could not be reached.
     * @param {Record<string, string[]>} errors  Laravel validation errors (422), keyed by field.
     */
    constructor(message, status = null, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

async function request(path, { method = 'GET', body, signal } = {}) {
    let response;

    try {
        response = await fetch(`/api/people${path}`, {
            method,
            signal,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch (error) {
        if (error.name === 'AbortError') {
            throw error;
        }

        throw new ApiError('Could not reach the server. Check your connection and try again.');
    }

    if (response.status === 204) {
        return null;
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) {
        const messages = {
            404: 'This person no longer exists.',
            429: 'Too many requests. Wait a minute and try again.',
        };
        const message = messages[response.status]
            ?? data?.message
            ?? `The server responded with an error (${response.status}).`;

        throw new ApiError(message, response.status, data?.errors ?? {});
    }

    return data.data;
}

export const listPeople = (signal) => request('', { signal });
export const createPerson = (person) => request('', { method: 'POST', body: person });
export const updatePerson = (id, person) => request(`/${id}`, { method: 'PUT', body: person });
export const deletePerson = (id) => request(`/${id}`, { method: 'DELETE' });
