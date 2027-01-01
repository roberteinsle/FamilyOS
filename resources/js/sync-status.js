// What happens to changes on their way to the server (components/sync-status.blade.php):
// offline, server trouble, photo upload and changes the server refused. All texts come
// translated from the page.
import { showToast } from './toast';

const KEPT = 'familyos-sync-report';

const box = () => document.getElementById('sync-status');

/** Replaces :name placeholders, as in Laravel's translations. */
export function fill(template, values = {}) {
    return Object.entries(values).reduce((text, [key, value]) => text.replaceAll(`:${key}`, () => value), template || '');
}

let messages = [];

function render() {
    const notice = box()?.querySelector('[data-sync-error]');
    if (!notice) {
        return;
    }
    notice.hidden = messages.length === 0;
    notice.querySelector('[data-notice-text]').replaceChildren(
        ...messages.map((message) => {
            const line = document.createElement('p');
            line.textContent = message;
            return line;
        }),
    );
}

/** Tells about something the server refused; stays until the next page. */
export function report(key, values) {
    const message = fill(sync.text(key), values);
    if (message && !messages.includes(message)) {
        messages.push(message);
        render();
    }
}

/** Called on sign-out. */
export function clearReport() {
    messages = [];
    try {
        sessionStorage.removeItem(KEPT);
    } catch {
        // Storage blocked: nothing was kept.
    }
}

function toggle(selector, visible) {
    const notice = box()?.querySelector(selector);
    if (notice) {
        notice.hidden = !visible;
    }
}

export const sync = {
    text: (key) => box()?.dataset[key] || '',
    offline(on) {
        toggle('#offline-notice', on);
        if (on) {
            toggle('[data-sync-waiting]', false);
        }
    },
    waiting: (on) => toggle('[data-sync-waiting]', on),

    /** { current, total, share } while a photo is on its way, null when none is. */
    upload(progress) {
        toggle('[data-sync-upload]', progress !== null);
        const card = box()?.querySelector('[data-sync-upload]');
        if (!card || progress === null) {
            return;
        }
        const text = fill(sync.text('uploading'), { current: progress.current, total: progress.total });
        const label = card.querySelector('[data-upload-text]');
        if (label.textContent !== text) {
            label.textContent = text; // Screen readers hear each photo once, not every percent.
        }
        const percent = Math.round(progress.share * 100);
        card.querySelector('progress').value = percent;
        card.querySelector('[data-upload-percent]').textContent = `${percent} %`;
    },

    /** The page is about to load again: messages and a short confirmation survive that. */
    keepForNextPage(toast) {
        try {
            sessionStorage.setItem(KEPT, JSON.stringify({ messages, toast }));
        } catch {
            // Storage blocked: the page still shows the server's state.
        }
    },
    showKept() {
        let kept = null;
        try {
            kept = JSON.parse(sessionStorage.getItem(KEPT));
            sessionStorage.removeItem(KEPT);
        } catch {
            // Storage blocked: nothing was kept.
        }
        messages = kept?.messages || [];
        render();
        if (kept?.toast) {
            showToast(sync.text(kept.toast));
        }
    },
};
