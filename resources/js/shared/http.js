/** JSON request with Laravel's CSRF token. Throws an Error whose message can be shown to the user. */
export async function requestJson(url, { method = 'GET', body } = {}) {
    let response;

    try {
        response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new Error('The server could not be reached. Check the connection and try again.');
    }

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        if (response.status === 401 || response.status === 419) {
            throw new Error('Your session has expired. Reload the page and sign in again.');
        }

        throw new Error(Object.values(data.errors ?? {})[0]?.[0] ?? (response.status < 500 && data.message) ?? 'Something went wrong. Try again.');
    }

    return data;
}
