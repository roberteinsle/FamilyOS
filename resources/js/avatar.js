// Profile picture page: shows the chosen photo in the circle before it is
// saved. The crop matches the server (ImageSanitizer): square, a third from the top.

export function initAvatar() {
    const form = document.querySelector('form[data-avatar-form]');
    const preview = form?.querySelector('[data-avatar-preview]');
    const input = form?.querySelector('input[type="file"]');
    if (!preview || !input) {
        return;
    }

    const original = [...preview.childNodes];
    let url = null;

    input.addEventListener('change', () => {
        if (url) {
            URL.revokeObjectURL(url);
            url = null;
        }
        const file = input.files[0];
        if (!file) {
            preview.replaceChildren(...original);
            return;
        }
        url = URL.createObjectURL(file);
        const image = new Image();
        image.alt = '';
        image.className = 'avatar-img';
        image.addEventListener('error', () => preview.replaceChildren(...original));
        image.src = url;
        preview.replaceChildren(image);
    });
}
