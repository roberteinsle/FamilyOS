// Asks before a form deletes something: forms with data-confirm-title,
// data-confirm-text and data-confirm-action share the dialog of the layout.
// Runs in the capture phase, so no other submit handler sees the form
// before the user agreed.

export function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return; // No <dialog> support: forms submit directly.
    }

    let pending = null;
    let accepted = null;
    const acceptButton = dialog.querySelector('[data-confirm-accept]');

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (!form.dataset.confirmTitle) {
                return;
            }
            if (form === accepted) {
                accepted = null;
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();

            pending = form;
            dialog.querySelector('#confirm-title').textContent = form.dataset.confirmTitle;
            dialog.querySelector('#confirm-text').textContent = form.dataset.confirmText;
            acceptButton.textContent = form.dataset.confirmAction;
            dialog.showModal();
        },
        true,
    );

    dialog.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', () => dialog.close()));

    acceptButton.addEventListener('click', () => {
        const form = pending;
        dialog.close();
        if (form) {
            accepted = form;
            form.requestSubmit();
        }
    });

    // Also after Escape: nothing stays pending. The browser moves the focus back.
    dialog.addEventListener('close', () => (pending = null));
}
