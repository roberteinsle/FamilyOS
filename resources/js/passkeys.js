import { Passkeys, UserCancelledError, PasskeyExistsError, UnexpectedResponseError } from '@laravel/passkeys';
import { lock, unlock } from './busy';

// Progressive enhancement: elements with data-passkey-* are wired up here.
// Without WebAuthn support they stay hidden and the magic link remains.

const CONFIRM_ROUTES = { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' };

function showError(scope, error) {
    const box = scope.querySelector('[data-passkey-error]');
    if (!box) return;

    let key = 'generic';
    if (error instanceof UserCancelledError) key = 'cancelled';
    if (error instanceof PasskeyExistsError) key = 'exists';

    box.textContent = box.dataset[key] ?? box.dataset.generic ?? '';
    box.hidden = box.textContent === '';
}

function go(url, fallback) {
    window.location.href = url || fallback || window.location.href;
}

async function run(button, scope, action) {
    const box = scope.querySelector('[data-passkey-error]');
    if (box) box.hidden = true;
    lock(button);
    try {
        await action(); // Ends with the next page: the button stays locked until it is there.
    } catch (error) {
        if (error instanceof UnexpectedResponseError && error.redirected) {
            go(error.url);
            return;
        }
        unlock(button);
        showError(scope, error);
    }
}

function init() {
    if (!Passkeys.isSupported()) return;

    document.querySelectorAll('[data-passkey-supported]').forEach((el) => (el.hidden = false));

    // Sign in (guest)
    document.querySelectorAll('[data-passkey-login]').forEach((button) => {
        const scope = button.closest('[data-passkey-scope]') ?? document;
        button.addEventListener('click', () =>
            run(button, scope, async () => {
                const response = await Passkeys.verify({ remember: true });
                go(response.redirect);
            }),
        );
    });

    // Offer saved passkeys in the email field's autofill dropdown.
    if (document.querySelector('input[autocomplete~="webauthn"]')) {
        Passkeys.autofill({ remember: true })
            .then((response) => response && go(response.redirect))
            .catch(() => {});
    }

    // Confirm identity (signed in)
    document.querySelectorAll('[data-passkey-confirm]').forEach((button) => {
        const scope = button.closest('[data-passkey-scope]') ?? document;
        button.addEventListener('click', () =>
            run(button, scope, async () => {
                const response = await Passkeys.verify({ routes: CONFIRM_ROUTES });
                go(response.redirect);
            }),
        );
    });

    // Register a new passkey (signed in)
    document.querySelectorAll('[data-passkey-register]').forEach((button) => {
        const scope = button.closest('[data-passkey-scope]') ?? document;
        const nameInput = scope.querySelector('[data-passkey-name]');
        button.addEventListener('click', () =>
            run(button, scope, async () => {
                const name = (nameInput?.value || nameInput?.placeholder || 'Passkey').slice(0, 100);
                await Passkeys.register({ name });
                go(button.dataset.next);
            }),
        );
    });
}

document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();
