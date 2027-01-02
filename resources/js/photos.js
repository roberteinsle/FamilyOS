// Photos in a .photo-frame fade in once they are there; until then the frame shows a calm
// tone. Photos that are already loaded, and pages without JavaScript, show them right away.

export function initPhotos() {
    for (const photo of document.querySelectorAll('.photo-frame img')) {
        if (photo.complete) {
            continue;
        }
        photo.dataset.loading = '';
        const show = () => delete photo.dataset.loading;
        photo.addEventListener('load', show, { once: true });
        photo.addEventListener('error', show, { once: true }); // Shows the alternative text.
    }
}
