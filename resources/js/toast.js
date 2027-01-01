// Short confirmations (components/toast.blade.php): disappear by themselves after a few
// seconds, but not while someone points at them or has the focus in them. Errors never
// use this, they stay on the page.
const VISIBLE_FOR = 6_000;

function start(toast) {
    let timer = null;
    const hide = () => toast.remove();
    const run = () => {
        clearTimeout(timer);
        timer = setTimeout(hide, VISIBLE_FOR);
    };
    const pause = () => clearTimeout(timer);

    toast.addEventListener('pointerenter', pause);
    toast.addEventListener('pointerleave', run);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', run);
    toast.querySelector('[data-toast-close]').addEventListener('click', hide);
    run();
}

export function initToasts() {
    document.querySelectorAll('[data-toast]').forEach(start);
}

export function hideToast() {
    document.querySelectorAll('[data-toast]').forEach((toast) => toast.remove());
}

/** Shows a confirmation from a script; the layout holds the template. undo adds the button "Undo". */
export function showToast(text, undo = null) {
    const template = document.getElementById('toast-template');
    if (!template || !text) {
        return;
    }
    const toast = template.content.firstElementChild.cloneNode(true);
    toast.querySelector('[data-toast-text]').textContent = text;
    if (undo) {
        const button = toast.querySelector('[data-toast-undo]');
        button.hidden = false;
        button.addEventListener('click', () => {
            toast.remove();
            undo();
        });
    }
    hideToast();
    document.body.append(toast);
    start(toast);
}
