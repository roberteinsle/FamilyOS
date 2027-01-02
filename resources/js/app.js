import './passkeys';
import { initAvatar } from './avatar';
import { initBusy, lock } from './busy';
import { initConfirm } from './confirm';
import { initPageLoading } from './page-loading';
import { initPhotos } from './photos';
import { forgetPushSubscription, initPush } from './push';
import { initRecipes } from './recipes';
import { initShopping } from './shopping';
import { forgetLocalData, initTasks } from './tasks';
import { initToasts } from './toast';

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

initConfirm();
initToasts();
initAvatar();
initBusy();
initPageLoading();
initPhotos();
initTasks();
initRecipes();
initShopping().catch(() => {});
initPush().catch(() => {});

// Sign-out: nothing of the family stays on the device, and it gets no more pushes.
document.querySelectorAll('form[data-logout]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (form.dataset.cleaned) {
            return;
        }
        event.preventDefault();
        lock(form.querySelector('button[type="submit"]'), form.dataset.busy);
        const timeout = new Promise((resolve) => setTimeout(resolve, 1500));
        await Promise.race([Promise.all([forgetPushSubscription(), forgetLocalData()]), timeout]).catch(() => {});
        form.dataset.cleaned = '1';
        form.submit();
    });
});

// Guest landing page (also right after signing out, in the app or the admin area):
// no offline copy or queued change of the previous session stays on the device.
if (document.querySelector('meta[name="familyos-signed-out"]')) {
    forgetLocalData().catch(() => {});
}

// Profile menu: close on a click outside or on Escape (it is a plain <details>).
document.querySelectorAll('details[data-profile-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary')?.focus();
        }
    });
});
