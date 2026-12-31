// Recipe pages work as plain forms; this only adds comfort: filters apply on
// change and the print button (useless without JavaScript) appears.

export function initRecipes() {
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
