// A thin bar at the top while the next page is on its way. The installed app has no loading
// sign of its own, so a tap on a slow connection would look as if nothing happened.

/** Fast pages come without the bar. */
const DELAY = 300;
/** The page never came, for example because the browser was stopped. */
const GIVE_UP = 30_000;

let timers = [];

const bar = () => document.getElementById('page-loading');

function stop() {
    timers.forEach(clearTimeout);
    timers = [];
    bar().hidden = true;
}

function start() {
    stop();
    timers = [setTimeout(() => (bar().hidden = false), DELAY), setTimeout(stop, GIVE_UP)];
}

/** Does this click replace the page? Downloads, new tabs and jumps within the page do not. */
function leavesPage(event) {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return false;
    }
    if ((link.target && link.target !== '_self') || 'download' in link.dataset || link.origin !== window.location.origin) {
        return false;
    }
    return !link.hash || link.pathname + link.search !== window.location.pathname + window.location.search;
}

export function initPageLoading() {
    if (!bar()) {
        return;
    }
    // On window: after every handler that stays on the page.
    window.addEventListener('click', (event) => leavesPage(event) && start());
    window.addEventListener('submit', (event) => event.defaultPrevented || start());
    window.addEventListener('pageshow', stop);
}
