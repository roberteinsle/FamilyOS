// Forms with data-busy="Sending…" lock their button while the request runs:
// visible feedback, and a double tap cannot send two emails (a new link
// makes the previous one invalid).

export function initBusy() {
    const locked = new Map();

    document.addEventListener('submit', (event) => {
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        if (event.defaultPrevented || !form.dataset.busy || !button) {
            return;
        }
        locked.set(button, button.textContent);
        button.disabled = true;
        button.textContent = form.dataset.busy;
    });

    // Back button: the browser may show the page exactly as it was left.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }
        locked.forEach((label, button) => {
            button.textContent = label;
            button.disabled = false;
        });
        locked.clear();
    });
}
