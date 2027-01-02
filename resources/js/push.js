import { api } from './api';
import { lock, unlock } from './busy';

// Card <x-push-card>: the home page only asks to turn notifications on, the
// account page (data-push-settings) always shows the state and the switch.
// Push needs a service worker and the Push API; on iPhone/iPad only in the
// installed app (home screen), so Safari in a tab gets a hint instead.

function publicKey() {
    return document.querySelector('meta[name="vapid-public-key"]')?.content || '';
}

function supported() {
    return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

function isAppleMobile() {
    return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
}

function isInstalled() {
    return window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
}

function keyToBytes(base64url) {
    const padded = (base64url + '='.repeat((4 - (base64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
}

async function currentSubscription() {
    const registration = await navigator.serviceWorker.ready;
    return registration.pushManager.getSubscription();
}

function show(card, state) {
    card.hidden = false;
    card.querySelectorAll('[data-push-state]').forEach((el) => {
        el.hidden = el.dataset.pushState !== state;
    });
}

// The account's last choice on this device ('on' or 'off'). It survives signing
// out (which ends the subscription), so the home page does not ask again after
// every sign-in. Per account: someone else on this device is asked themselves.
function choiceKey(card) {
    return `familyos-push-${card.dataset.pushUser}`;
}

function rememberedChoice(card) {
    try {
        return localStorage.getItem(choiceKey(card));
    } catch {
        return null; // Storage blocked: ask as if nothing was chosen.
    }
}

function rememberChoice(card, choice) {
    try {
        localStorage.setItem(choiceKey(card), choice);
    } catch {
        // Storage blocked: the card asks again after the next sign-in.
    }
}

function save(subscription) {
    return api('POST', '/api/push-subscriptions', { ...subscription.toJSON(), content_encoding: 'aes128gcm' });
}

/** Subscribes this browser and saves it on the server; needs the permission. */
async function register() {
    const registration = await navigator.serviceWorker.ready;
    const subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: keyToBytes(publicKey()),
    });
    return (await save(subscription)).ok;
}

async function subscribe(card) {
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        show(card, permission === 'denied' ? 'denied' : 'off');
        return;
    }
    const saved = await register();
    if (saved) {
        rememberChoice(card, 'on');
    }
    show(card, saved ? 'on' : 'error');
}

async function unsubscribe(card) {
    const subscription = await currentSubscription();
    if (subscription) {
        await api('DELETE', '/api/push-subscriptions', { endpoint: subscription.endpoint });
        await subscription.unsubscribe();
    }
    rememberChoice(card, 'off');
    show(card, 'off');
}

export async function initPush() {
    const card = document.getElementById('push-card');
    if (!card || !publicKey()) {
        return;
    }

    if (!supported()) {
        if (isAppleMobile() && !isInstalled()) {
            show(card, 'install');
        }
        return;
    }

    if (Notification.permission === 'denied') {
        show(card, 'denied');
        return;
    }

    let last = subscribe;
    const run = async (button, action) => {
        last = action;
        lock(button);
        await action(card).catch(() => show(card, 'error'));
        unlock(button);
    };
    const on = (name, action) => card.querySelector(`[data-push-action="${name}"]`)?.addEventListener('click', (event) => run(event.currentTarget, action()));
    on('on', () => subscribe);
    on('off', () => unsubscribe);
    on('retry', () => last);

    const settings = 'pushSettings' in card.dataset;
    const choice = rememberedChoice(card);
    const granted = Notification.permission === 'granted';
    const subscription = await currentSubscription();
    let active = Boolean(subscription) && granted && choice !== 'off';
    if (subscription && choice === 'off') {
        // Left over from another account whose session ended without signing out.
        await subscription.unsubscribe().catch(() => {});
    } else if (active) {
        // Keep the server's copy current (keys can rotate, or the account changed).
        save(subscription).catch(() => {});
        rememberChoice(card, 'on');
    } else if (granted && choice === 'on') {
        // Signed out in between: turn them on again without asking.
        active = await register().catch(() => false);
    }

    if (settings) {
        show(card, active ? 'on' : 'off');
    } else if (!active && choice !== 'off') {
        show(card, 'off'); // Already on or turned off on purpose: the card stays out of the way.
    }
}

/** Sign-out: this browser stops getting the account's notifications. */
export async function forgetPushSubscription() {
    if (!supported()) {
        return;
    }
    const registration = await navigator.serviceWorker.getRegistration();
    const subscription = await registration?.pushManager.getSubscription();
    if (subscription) {
        await api('DELETE', '/api/push-subscriptions', { endpoint: subscription.endpoint }, { keepalive: true }).catch(() => {});
        await subscription.unsubscribe().catch(() => {});
    }
}
