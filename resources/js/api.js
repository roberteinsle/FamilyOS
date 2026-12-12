// Same-origin calls to the JSON API with the session cookie (Sanctum).

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export async function api(method, url, body = undefined, { keepalive = false, retried = false } = {}) {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        keepalive,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: body ? JSON.stringify(body) : undefined,
    });

    if (response.status === 419 && !retried) {
        // Session token rotated (e.g. page came from the offline cache): fetch a fresh one.
        await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
        return api(method, url, body, { keepalive, retried: true });
    }

    return response;
}

/** Uploads one file as multipart form data (photos of a task). */
export async function upload(url, file, fields = {}, { retried = false } = {}) {
    const body = new FormData();
    for (const [key, value] of Object.entries(fields)) {
        body.append(key, value);
    }
    body.append('image', file, file.name || 'photo');

    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body,
    });

    if (response.status === 419 && !retried) {
        await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
        return upload(url, file, fields, { retried: true });
    }

    return response;
}
