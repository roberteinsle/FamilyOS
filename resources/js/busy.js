// Buttons that wait for the server: locked with a small spinner (aria-busy, see app.css), so
// there is visible feedback and a double tap cannot send two emails (a new link makes the
// previous one invalid). Forms with data-busy="Sending…" also change the button's text.

const locked = new Map();

export function lock(button, label = '') {
    if (locked.has(button)) {
        return;
    }
    locked.set(button, label ? button.textContent : null);
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    if (label) {
        button.textContent = label;
    }
}

export function unlock(button) {
    if (!locked.has(button)) {
        return;
    }
    const label = locked.get(button);
    locked.delete(button);
    button.disabled = false;
    button.removeAttribute('aria-busy');
    if (label !== null) {
        button.textContent = label;
    }
}

export function initBusy() {
    // On window: after every handler that sends its form with a script instead.
    window.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'post') {
            return;
        }
        const button = event.submitter ?? form.querySelector('button[type="submit"]');
        // A button with a name is part of what is sent (stars of a recipe); locked, it would be missing.
        if (button && !button.name) {
            lock(button, form.dataset.busy);
        }
    });

    // Back button: the browser may show the page exactly as it was left.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            [...locked.keys()].forEach(unlock);
        }
    });
}
