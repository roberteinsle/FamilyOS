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

/**
 * Uploads one file as multipart form data (photos of a task). XMLHttpRequest, because fetch
 * cannot tell how much is already sent; onProgress gets the share from 0 to 1.
 */
export async function upload(url, file, fields = {}, onProgress = () => {}, { retried = false } = {}) {
    const body = new FormData();
    for (const [key, value] of Object.entries(fields)) {
        body.append(key, value);
    }
    body.append('image', file, file.name || 'photo');

    const response = await new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', url);
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-XSRF-TOKEN', xsrfToken());
        request.upload.addEventListener('progress', (event) => event.lengthComputable && onProgress(event.loaded / event.total));
        request.addEventListener('load', () => resolve({
            status: request.status,
            ok: request.status >= 200 && request.status < 300,
            json: async () => JSON.parse(request.responseText),
        }));
        request.addEventListener('error', () => reject(new TypeError('Network error')));
        request.addEventListener('abort', () => reject(new TypeError('Aborted')));
        request.send(body);
    });

    if (response.status === 419 && !retried) {
        await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
        return upload(url, file, fields, onProgress, { retried: true });
    }

    return response;
}
