const TOKEN_KEY = 'exersaize.auth.token';
const USER_KEY = 'exersaize.auth.user';

export class AuthError extends Error {
    constructor(message, { status = 0, errors = {} } = {}) {
        super(message);

        this.name = 'AuthError';
        this.status = status;
        this.errors = errors;
    }
}

function apiBase() {
    return (document.documentElement.dataset.authApiBase || '/api').replace(/\/$/, '');
}

function normalizeErrors(errors) {
    if (!errors || typeof errors !== 'object') {
        return {};
    }

    return Object.fromEntries(
        Object.entries(errors)
            .filter(([, messages]) => Array.isArray(messages) && messages.length > 0)
            .map(([field, messages]) => [field, String(messages[0])]),
    );
}

async function readJson(response) {
    try {
        return await response.json();
    } catch {
        return null;
    }
}

async function request(path, { method = 'POST', body, token } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let response;

    try {
        response = await fetch(`${apiBase()}${path}`, {
            method,
            headers,
            body: body === undefined ? undefined : JSON.stringify(body),
            credentials: 'same-origin',
        });
    } catch {
        throw new AuthError('We could not reach the server. Check your connection and try again.');
    }

    const payload = await readJson(response);

    if (!response.ok) {
        throw new AuthError(payload?.message || 'Something went wrong. Please try again.', {
            status: response.status,
            errors: normalizeErrors(payload?.errors),
        });
    }

    return payload;
}

// The API issues a non-expiring token, so "Remember me" controls browser storage lifetime.
function storageFor(remember) {
    return remember ? window.localStorage : window.sessionStorage;
}

function clearStoredSession() {
    [window.localStorage, window.sessionStorage].forEach((storage) => {
        try {
            storage.removeItem(TOKEN_KEY);
            storage.removeItem(USER_KEY);
        } catch {
            // Storage can be unavailable in private browsing contexts.
        }
    });
}

function storeSession(payload, remember) {
    if (!payload?.token || !payload?.user) {
        throw new AuthError('The server returned an unexpected response. Please try again.');
    }

    const storage = storageFor(remember);

    clearStoredSession();

    try {
        storage.setItem(TOKEN_KEY, payload.token);
        storage.setItem(USER_KEY, JSON.stringify(payload.user));
    } catch {
        // Keep the successful response usable even when storage is unavailable.
    }
}

function readStoredValue(key) {
    for (const storage of [window.sessionStorage, window.localStorage]) {
        try {
            const value = storage.getItem(key);

            if (value !== null) {
                return value;
            }
        } catch {
            // Ignore inaccessible storage.
        }
    }

    return null;
}

export function getToken() {
    return readStoredValue(TOKEN_KEY);
}

export function getUser() {
    const storedUser = readStoredValue(USER_KEY);

    if (!storedUser) {
        return null;
    }

    try {
        return JSON.parse(storedUser);
    } catch {
        return null;
    }
}

export function isAuthenticated() {
    return getToken() !== null;
}

export async function login({ email, password, remember = false, deviceName = 'web' }) {
    const payload = await request('/login', {
        body: {
            email,
            password,
            device_name: deviceName,
        },
    });

    storeSession(payload, remember);

    return payload.user;
}

export async function register({ name, email, password, remember = false, deviceName = 'web' }) {
    const payload = await request('/register', {
        body: {
            name,
            email,
            password,
            device_name: deviceName,
        },
    });

    storeSession(payload, remember);

    return payload.user;
}

export async function logout() {
    const token = getToken();

    clearStoredSession();

    if (!token) {
        return;
    }

    try {
        await request('/logout', { token });
    } catch {
        // The local session is already cleared even if the token was invalid.
    }
}
