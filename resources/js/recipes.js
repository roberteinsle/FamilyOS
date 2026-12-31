// Recipe pages work as plain forms; this only adds comfort: filters apply on
// change, the print button (useless without JavaScript) appears and the way back
// leads to the same filter and place in the list.

const LIST_STATE = 'familyos-recipe-list';

function listState() {
    try {
        const state = JSON.parse(sessionStorage.getItem(LIST_STATE));
        return /^(\?|$)/.test(state?.search) ? state : null;
    } catch {
        return null;
    }
}

function rememberList(state) {
    try {
        sessionStorage.setItem(LIST_STATE, JSON.stringify(state));
    } catch {
        // Storage blocked: the way back leads to the full list.
    }
}

/** Called on sign-out. */
export function forgetRecipeList() {
    try {
        sessionStorage.removeItem(LIST_STATE);
    } catch {
        // Storage blocked: nothing was kept.
    }
}

function initWayBack() {
    if (document.querySelector('[data-recipe-list]')) {
        const state = listState();
        if (state?.returning && state.search === location.search) {
            window.scrollTo(0, state.y);
        }
        window.addEventListener('pagehide', () => rememberList({ search: location.search, y: window.scrollY }));
        return;
    }
    document.querySelectorAll('[data-recipes-back]').forEach((link) => {
        const state = listState();
        if (state) {
            link.href += state.search;
            link.addEventListener('click', () => rememberList({ ...state, returning: true }));
        }
    });
}

export function initRecipes() {
    initWayBack();

    const print = document.querySelector('[data-print]');
    if (print) {
        print.hidden = false;
        print.addEventListener('click', () => window.print());
    }

    const filter = document.querySelector('form[data-auto-filter]');
    if (!filter) {
        return;
    }
    const submit = filter.querySelector('[data-filter-submit]');
    submit.hidden = true;
    const actions = filter.querySelector('[data-filter-actions]');
    actions.hidden = !actions.querySelector(':scope > :not([hidden])');
    filter.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => filter.requestSubmit()));
    // The clear button of the search field.
    filter.querySelector('input[type="search"]').addEventListener('search', () => filter.requestSubmit());
}
