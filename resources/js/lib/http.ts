/** CSRF token from Laravel XSRF-TOKEN cookie (for same-origin JSON fetches). */
export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match?.[1] ? decodeURIComponent(match[1]) : '';
}

/**
 * Error HTTP JSON: mensaje (primer error Laravel) + mapa `errors` del 422.
 * `postJson` / `putJson` / `patchJson` / `deleteJson` siguen lanzando Error
 * con el mismo mensaje; el caller puede leer `errors` si es instancia de esta clase.
 */
export class HttpJsonError extends Error {
    readonly status: number;

    readonly errors: Record<string, string[]>;

    constructor(message: string, status: number, errors: Record<string, string[]> = {}) {
        super(message);
        this.name = 'HttpJsonError';
        this.status = status;
        this.errors = errors;
    }
}

export function isHttpJsonError(error: unknown): error is HttpJsonError {
    return error instanceof HttpJsonError;
}

/**
 * GET JSON same-origin (p. ej. vista rápida de listados).
 */
export async function getJson<TResponse = unknown>(
    url: string,
    init?: { signal?: AbortSignal },
): Promise<TResponse> {
    const response = await fetch(url, {
        method: 'GET',
        credentials: 'same-origin',
        signal: init?.signal,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    return (await response.json()) as TResponse;
}

async function writeJson<TResponse = unknown>(
    method: 'POST' | 'PATCH' | 'PUT',
    url: string,
    body: Record<string, unknown>,
): Promise<TResponse> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(body),
    });

    if (!response.ok) {
        let message = `HTTP ${response.status}`;
        let errors: Record<string, string[]> = {};
        try {
            const payload = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[]>;
            };
            errors = payload.errors ?? {};
            const firstError = payload.errors
                ? Object.values(payload.errors).flat()[0]
                : undefined;
            message = firstError ?? payload.message ?? message;
        } catch {
            // keep status message
        }

        throw new HttpJsonError(message, response.status, errors);
    }

    return (await response.json()) as TResponse;
}

/** POST JSON same-origin (p. ej. quick-create). */
export async function postJson<TResponse = unknown>(
    url: string,
    body: Record<string, unknown>,
): Promise<TResponse> {
    return writeJson<TResponse>('POST', url, body);
}

/**
 * PATCH JSON same-origin (tabla Acciones async; excepción R-FE-03 junto al ajax Tabulator).
 */
export async function patchJson<TResponse = unknown>(
    url: string,
    body: Record<string, unknown>,
): Promise<TResponse> {
    return writeJson<TResponse>('PATCH', url, body);
}

/** PUT JSON same-origin (acciones de tabla / sync parcial). */
export async function putJson<TResponse = unknown>(
    url: string,
    body: Record<string, unknown>,
): Promise<TResponse> {
    return writeJson<TResponse>('PUT', url, body);
}

/** DELETE JSON same-origin (p. ej. presets; admite 204 sin body). */
export async function deleteJson(url: string): Promise<void> {
    const response = await fetch(url, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
    });

    if (!response.ok) {
        let message = `HTTP ${response.status}`;
        let errors: Record<string, string[]> = {};
        try {
            const payload = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[]>;
            };
            errors = payload.errors ?? {};
            const firstError = payload.errors
                ? Object.values(payload.errors).flat()[0]
                : undefined;
            message = firstError ?? payload.message ?? message;
        } catch {
            // keep status message
        }

        throw new HttpJsonError(message, response.status, errors);
    }
}
