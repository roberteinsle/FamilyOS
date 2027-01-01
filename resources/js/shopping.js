import { api } from './api';
import { queue } from './offline-queue';
import { fill, report, sync as status } from './sync-status';
import { hideToast, showToast } from './toast';

// The shopping page. It is drawn from the state the server put into the page (data-state, the
// same as GET /api/shopping). Every tap changes that state right away and waits in the offline
// queue until the server has it. A change names the wanted result ("2 of this on the list"),
// so sending one twice does no harm.

const KIND = 'shopping';
const RETRY_FIRST = 5_000;
const RETRY_MAX = 60_000;
/** After the last tap the page asks for the server's state once: shelf of new products, changes of others. */
const SETTLE = 1_500;
/** While the page is visible, so two people in the shop see each other's ticks. */
const POLL = 30_000;
const MAX_OFTEN = 24;
const FEW = 8;
const MAX_FOUND = 10;
const MAX_CHIPS = 8;
/** Shops with a colour people know; all others get one of the neutral tones. */
const KNOWN_SHOPS = ['aldi', 'edeka', 'rewe', 'lidl', 'dm'];
const TONES = 4;

const PLUS = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
const MINUS = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg>';
const CHECK = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>';

let root;
let texts;
let categories;
let products;
let shops;
let view = 'pick';
let editing = null;
let recent = [];
let changes = 0;
let running = null;
let again = false;
let retryTimer = null;
let retryDelay = RETRY_FIRST;
let settleTimer = null;

const $ = (selector) => root.querySelector(selector);
const esc = (text) => String(text).replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);
const same = (a, b) => a.toLocaleLowerCase() === b.toLocaleLowerCase();
const find = (name) => products.find((product) => same(product.name, name));
const onList = (product) => product.quantity !== null && !product.got;
const t = (key, values) => fill(texts[key], values);

/* ---------- State ---------- */

/** What the server does with one change, for the page that shows it before the answer is there. */
function applyChange(change) {
    let product = find(change.name);
    if (change.hidden) {
        products = products.filter((other) => other !== product);
        return;
    }
    if (!product) {
        if (!change.quantity) {
            return;
        }
        product = { name: change.name, category: 'other', shop: null, brand: null, quantity: null, note: null, got: false, times_bought: 0, days_since: null, due: false, starter: false };
        products.push(product);
    }
    for (const field of ['shop', 'brand', 'category']) {
        if (field in change) {
            product[field] = change[field];
        }
    }
    if (change.shop && !shops.some((shop) => same(shop, change.shop))) {
        shops.unshift(change.shop);
    }
    if (change.quantity === 0) {
        Object.assign(product, { quantity: null, note: null, got: false });
    } else if (change.quantity || product.quantity !== null) {
        product.quantity = change.quantity ?? product.quantity;
        product.got = change.got ?? product.got;
        product.note = 'note' in change ? change.note : product.note;
    }
}

function applyFinish() {
    for (const product of products.filter((other) => other.got)) {
        Object.assign(product, { quantity: null, note: null, got: false, times_bought: product.times_bought + 1, days_since: 0, due: false });
    }
}

function applyQueued(entries) {
    const undone = entries.filter((entry) => entry.method === 'DELETE').map((entry) => entry.trip);
    for (const entry of entries) {
        if (entry.method === 'PUT') {
            applyChange(entry.body);
        } else if (entry.method === 'POST' && !undone.includes(entry.trip)) {
            applyFinish();
        }
    }
}

/** Changes that bring these products back to how they are now. */
function snapshot(names) {
    return names.map((name) => {
        const product = find(name);
        return product
            ? { name: product.name, quantity: product.quantity ?? 0, got: product.got, note: product.note, shop: product.shop, brand: product.brand }
            : { name, quantity: 0 };
    });
}

/* ---------- Sending ---------- */

const pending = async () => (await queue.all()).filter((entry) => entry.kind === KIND);

async function send(entries) {
    changes++;
    clearTimeout(settleTimer);
    try {
        for (const entry of entries) {
            await queue.add({ kind: KIND, ...entry });
        }
    } catch {
        // No storage on this device: send right away, without a second try.
        for (const entry of entries) {
            const response = await api(entry.method, entry.url, entry.body).catch(() => null);
            if (!response?.ok) {
                report('changeRejected', { reason: status.text('refused') });
            }
        }
    }
    flush();
}

function commit(list) {
    list.forEach(applyChange);
    draw();
    send(list.map((body) => ({ method: 'PUT', url: '/api/shopping/items', body })));
}

function flush() {
    again = true;
    running ??= drain().finally(() => (running = null));
    return running;
}

async function drain() {
    while (again) {
        again = false;
        for (let entries = await pending(); entries.length > 0; entries = await pending()) {
            if (!(await sendOne(entries[0]))) {
                return;
            }
        }
    }
    clearTimeout(settleTimer);
    settleTimer = setTimeout(() => {
        refresh();
        navigator.serviceWorker?.controller?.postMessage('refresh-shopping');
    }, SETTLE);
}

/** Returns false when the queue has to wait. */
async function sendOne(entry) {
    let response;
    try {
        response = await api(entry.method, entry.url, entry.body);
    } catch {
        status.offline(true);
        retryLater();
        return false;
    }
    status.offline(false);
    if (response.status === 401) {
        window.location.href = '/login';
        return false;
    }
    if ([408, 419, 425, 429].includes(response.status) || response.status >= 500) {
        status.waiting(true);
        retryLater();
        return false;
    }
    status.waiting(false);
    clearTimeout(retryTimer);
    retryDelay = RETRY_FIRST;
    await queue.remove(entry.seq);
    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        report('changeRejected', { reason: Object.values(data.errors || {})[0]?.[0] || data.message || status.text('refused') });
    }
    return true;
}

function retryLater() {
    clearTimeout(retryTimer);
    retryTimer = setTimeout(flush, retryDelay);
    retryDelay = Math.min(retryDelay * 2, RETRY_MAX);
}

/** Takes over the server's state, unless somebody changed something in the meantime. */
async function refresh() {
    const before = changes;
    try {
        const response = await api('GET', '/api/shopping');
        if (!response.ok) {
            return;
        }
        const { data } = await response.json();
        if (before !== changes || (await pending()).length > 0) {
            return;
        }
        status.offline(false);
        products = data.products;
        shops = data.shops;
        draw();
    } catch {
        // Offline: the page keeps what it has.
    }
}

/* ---------- Drawing ---------- */

function tag(shop) {
    const key = shop.toLocaleLowerCase();
    const tone = KNOWN_SHOPS.includes(key) ? key : [...key].reduce((sum, char) => sum + char.codePointAt(0), 0) % TONES;
    return `<span class="shop-tag" data-tone="${esc(tone)}">${esc(shop)}</span>`;
}

function tile(product, showDays = false) {
    const name = esc(product.name);
    const on = onList(product);
    const days = !showDays ? '' : product.days_since === 0 ? t('today') : product.days_since === 1 ? t('day') : t('days', { count: product.days_since });
    const small = [product.brand, on && product.note, days].filter(Boolean).join(' · ');
    const label = on ? t('more', { name: product.name, count: product.quantity }) : t('add', { name: product.name });
    return `<li class="shop-tile"${on ? ' data-on' : ''}>
        <button type="button" class="shop-tile-add" data-shop="add" data-name="${name}" aria-label="${esc(label)}"><span class="shop-tile-name">${name}</span>${small ? `<span class="shop-tile-small">${esc(small)}</span>` : ''}</button>
        ${on
            ? `<span class="shop-tile-count" aria-hidden="true">${product.quantity}×</span>
               <button type="button" class="shop-tile-less" data-shop="less" data-name="${name}" aria-label="${esc(t('less', { name: product.name }))}">${MINUS}</button>
               <button type="button" class="shop-tile-shop" data-shop="edit" data-name="${name}" aria-label="${esc(t('editShop', { name: product.name }))}">${product.shop ? tag(product.shop) : `<span class="shop-tag-empty">${esc(texts.shop)}</span>`}</button>`
            : `<span class="shop-tile-plus">${PLUS}</span>${product.shop ? `<span class="shop-tile-shop">${tag(product.shop)}</span>` : ''}`}
    </li>`;
}

const heading = (text, action = '') => `<div class="shop-heading"><h2>${esc(text)}</h2>${action}</div>`;
const tiles = (list, showDays) => `<ul class="shop-tiles">${list.map((product) => tile(product, showDays)).join('')}</ul>`;
const mostBought = (a, b) => b.times_bought - a.times_bought || a.name.localeCompare(b.name);

/** "2 oat milk Aldi" → amount, name and shop. */
function parse(input) {
    let quantity = 1;
    let shop = null;
    let name = input
        .trim()
        .replace(/\s+/g, ' ')
        .replace(/^(\d{1,2})\s*[x×]?\s+(?=\S)|\s+(\d{1,2})\s*[x×]?$/i, (match, before, after) => {
            quantity = Math.max(1, Number(before || after));
            return '';
        });
    for (const known of [...shops].sort((a, b) => b.length - a.length)) {
        const lower = name.toLocaleLowerCase();
        const key = known.toLocaleLowerCase();
        if (lower.endsWith(` ${key}`)) {
            name = name.slice(0, -key.length - 1);
        } else if (lower.startsWith(`${key} `)) {
            name = name.slice(key.length + 1);
        } else {
            continue;
        }
        shop = known;
        break;
    }
    name = name.trim();
    return { quantity, shop, name: name.charAt(0).toLocaleUpperCase() + name.slice(1) };
}

function drawSearch(input) {
    const wanted = parse(input);
    const key = wanted.name.toLocaleLowerCase();
    if (!key) {
        return '';
    }
    const lower = (product) => product.name.toLocaleLowerCase();
    const found = products
        .filter((product) => lower(product).includes(key))
        .sort((a, b) => lower(b).startsWith(key) - lower(a).startsWith(key) || mostBought(a, b))
        .slice(0, MAX_FOUND);
    const exact = found.some((product) => lower(product) === key);
    const button = exact && wanted.quantity === 1 && !wanted.shop
        ? ''
        : `<button type="button" class="shop-new" data-shop="new">${PLUS}<span class="min-w-0 break-words">${esc(wanted.name)}</span>${wanted.quantity > 1 ? `<b>${wanted.quantity}×</b>` : ''}${wanted.shop ? tag(wanted.shop) : ''}</button>`;
    return button + (found.length > 0 ? heading(texts.found) + tiles(found) : '');
}

function drawPick() {
    const input = $('#shop-search').value.trim();
    if (input) {
        return drawSearch(input);
    }
    const due = products.filter((product) => product.due).sort(mostBought);
    const often = products.filter((product) => product.times_bought > 0 && !product.due).sort(mostBought).slice(0, MAX_OFTEN);
    const starter = due.length + often.length < FEW ? products.filter((product) => product.starter) : [];
    const shown = new Set([...due, ...often, ...starter]);
    const added = recent.map(find).filter((product) => product && !shown.has(product));
    const open = due.filter((product) => !onList(product));
    const all = open.length > 1 ? `<button type="button" class="btn-link min-h-11" data-shop="all">${esc(t('all', { count: open.length }))}</button>` : '';
    return (added.length > 0 ? heading(texts.recent) + tiles(added) : '')
        + (due.length > 0 ? heading(texts.due, all) + tiles(due, true) : '')
        + (often.length > 0 ? heading(texts.often) + tiles(often) : '')
        + (starter.length > 0 ? heading(texts.starter) + tiles(starter) : '');
}

function row(product) {
    const name = esc(product.name);
    const small = [product.brand, product.note].filter(Boolean).join(' · ');
    return `<li class="shop-row"${product.got ? ' data-got' : ''}>
        <button type="button" class="shop-row-tick" data-shop="tick" data-name="${name}" aria-pressed="${product.got}">
            <span class="shop-row-circle">${CHECK}</span>
            <span class="shop-row-text"><span class="shop-row-name">${name}</span>${product.shop ? tag(product.shop) : ''}${small ? `<span class="shop-row-small">${esc(small)}</span>` : ''}</span>
        </button>
        <button type="button" class="shop-row-count" data-shop="edit" data-name="${name}"${product.quantity > 1 ? ' data-many' : ''} aria-label="${esc(t('edit', { name: product.name, count: product.quantity }))}">${product.quantity}×</button>
    </li>`;
}

/** One card per shop, inside it the shelves in the order of a walk through the shop. */
function drawList() {
    const byName = (a, b) => a.name.localeCompare(b.name);
    const open = products.filter(onList);
    const got = products.filter((product) => product.got).sort(byName);
    if (open.length + got.length === 0) {
        return `<div class="card mt-5 text-center"><h2 class="text-lg font-semibold">${esc(texts.empty)}</h2><p class="mt-1 mb-4 text-muted">${esc(texts.emptyHint)}</p><button type="button" class="btn-primary w-auto" data-shop="view" data-view="pick">${esc(texts.choose)}</button></div>`;
    }
    const groups = [...shops, null]
        .map((shop) => ({ shop, items: open.filter((product) => (shop === null ? !product.shop : product.shop && same(product.shop, shop))) }))
        .filter((group) => group.items.length > 0);
    const cards = groups.map(({ shop, items }) => {
        const shelves = Object.entries(categories)
            .map(([key, label]) => ({ label, items: items.filter((product) => product.category === key).sort(byName) }))
            .filter((shelf) => shelf.items.length > 0);
        const title = groups.length === 1 && shop === null ? '' : heading(shop ?? texts.anyShop, `<span class="text-muted">${items.length}</span>`);
        return `<section>${title}<div class="shop-card">${shelves.map((shelf) => `<h3>${esc(shelf.label)}</h3><ul>${shelf.items.map(row).join('')}</ul>`).join('')}</div></section>`;
    });
    return cards.join('')
        + (open.length > 0 ? `<p class="mt-3 text-sm text-muted">${esc(texts.hint)}</p>` : '')
        + (got.length > 0 ? `${heading(t('cart', { count: got.length }))}<div class="shop-card"><ul>${got.map(row).join('')}</ul></div><button type="button" class="btn-primary mt-4" data-shop="finish">${esc(texts.finish)}</button>` : '');
}

/** Drawing replaces the buttons: the keyboard focus goes to the one that took the old one's place. */
function keepFocus(content) {
    const { shop, name } = document.activeElement?.closest?.('[data-shop-content] [data-shop]')?.dataset ?? {};
    content();
    if (shop) {
        const buttons = [...root.querySelectorAll('[data-shop-content] [data-shop]')].filter((button) => button.dataset.name === name);
        (buttons.find((button) => button.dataset.shop === shop) ?? buttons[0])?.focus({ preventScroll: true });
    }
}

function draw() {
    const list = view === 'list';
    $('#shop-view-pick').setAttribute('aria-pressed', String(!list));
    $('#shop-view-list').setAttribute('aria-pressed', String(list));
    $('#shop-view-list').textContent = t('list', { count: products.filter(onList).length });
    $('[data-shop-search]').hidden = list;
    $('[data-shop="clear"]').hidden = $('#shop-search').value === '';
    keepFocus(() => ($('[data-shop-content]').innerHTML = list ? drawList() : drawPick()));
    drawSheet();
}

function drawSheet() {
    const product = editing && find(editing);
    if (!product) {
        return;
    }
    $('#shop-sheet-title').textContent = product.name;
    $('#shop-sheet output').textContent = `${product.quantity ?? 0}×`;
    $('[data-shop="fewer"]').disabled = (product.quantity ?? 0) <= 1;
    const chosen = product.shop ?? '';
    const offered = [...new Set([chosen, ...shops])].filter(Boolean).slice(0, MAX_CHIPS);
    // In a fixed order, so the chip somebody just tapped stays where it is.
    offered.sort((a, b) => shops.indexOf(a) - shops.indexOf(b));
    const active = document.activeElement?.closest?.('[data-shop="shop"]')?.dataset.value;
    $('[data-shop-chips]').innerHTML = ['', ...offered]
        .map((shop) => `<button type="button" class="shop-chip" data-shop="shop" data-value="${esc(shop)}" aria-pressed="${same(shop, chosen)}">${same(shop, chosen) ? CHECK : ''}${shop ? esc(shop) : esc(texts.anyShop)}</button>`)
        .join('');
    if (active !== undefined) {
        [...root.querySelectorAll('[data-shop="shop"]')].find((chip) => chip.dataset.value === active)?.focus();
    }
}

/* ---------- Actions ---------- */

function setView(next) {
    view = next;
    history.replaceState(null, '', next === 'list' ? '#list' : window.location.pathname);
    draw();
    window.scrollTo(0, 0);
}

function addNew() {
    const wanted = parse($('#shop-search').value);
    if (!wanted.name) {
        return;
    }
    const known = find(wanted.name);
    const name = known?.name ?? wanted.name;
    const before = snapshot([name]);
    recent = [name, ...recent.filter((other) => !same(other, name))];
    $('#shop-search').value = '';
    commit([{
        name,
        quantity: Math.min(99, (known && onList(known) ? known.quantity : 0) + wanted.quantity),
        got: false,
        ...(wanted.shop ? { shop: wanted.shop } : {}),
    }]);
    showToast(t('added', { name }), () => commit(before));
}

/** Text fields of the sheet count once it closes. */
function saveSheet() {
    const product = editing && find(editing);
    if (product) {
        const other = $('#shop-other').value.trim().replace(/\s+/g, ' ');
        const wanted = {
            shop: other ? (shops.find((shop) => same(shop, other)) ?? other) : product.shop,
            brand: $('#shop-brand').value.trim().replace(/\s+/g, ' ') || null,
            category: $('#shop-category').value,
        };
        const changed = Object.entries(wanted).filter(([field, value]) => value !== product[field]);
        if (changed.length > 0) {
            commit([{ name: product.name, ...Object.fromEntries(changed) }]);
        }
    }
    editing = null;
}

const actions = {
    view: ({ view: next }) => setView(next),
    clear() {
        $('#shop-search').value = '';
        draw();
        $('#shop-search').focus();
    },
    new: addNew,
    add({ name }) {
        const product = find(name);
        hideToast();
        if ($('#shop-search').value && !recent.includes(name)) {
            recent.unshift(name);
        }
        commit([{ name, quantity: onList(product) ? Math.min(99, product.quantity + 1) : 1, got: false }]);
    },
    less({ name }) {
        hideToast();
        commit([{ name, quantity: find(name).quantity - 1 }]);
    },
    all() {
        const names = products.filter((product) => product.due && !onList(product)).map((product) => product.name);
        const before = snapshot(names);
        commit(names.map((name) => ({ name, quantity: 1, got: false })));
        showToast(t('addedMany', { count: names.length }), () => commit(before));
    },
    tick({ name }) {
        const got = !find(name).got;
        hideToast();
        commit([{ name, got }]);
        if (got) {
            showToast(t('got', { name }), () => commit([{ name, got: false }]));
        }
    },
    finish() {
        const trip = crypto.randomUUID();
        const before = structuredClone(products);
        applyFinish();
        recent = [];
        draw();
        send([{ method: 'POST', url: '/api/shopping/trips', trip, body: { id: trip } }]);
        showToast(texts.bought, () => {
            products = before;
            draw();
            send([{ method: 'DELETE', url: `/api/shopping/trips/${trip}`, trip }]);
        });
    },
    edit({ name }) {
        const product = find(name);
        hideToast();
        editing = name;
        $('#shop-other').value = '';
        $('#shop-brand').value = product.brand ?? '';
        $('#shop-category').value = product.category;
        drawSheet();
        $('#shop-sheet').showModal();
    },
    fewer: () => commit([{ name: editing, quantity: Math.max(1, find(editing).quantity - 1) }]),
    more: () => commit([{ name: editing, quantity: Math.min(99, (find(editing).quantity ?? 0) + 1) }]),
    shop({ value }) {
        $('#shop-other').value = '';
        commit([{ name: editing, shop: value || null }]);
    },
    remove() {
        const before = snapshot([editing]);
        const name = editing;
        $('#shop-other').value = '';
        saveSheet();
        $('#shop-sheet').close();
        commit([{ name, quantity: 0 }]);
        showToast(t('removed', { name }), () => commit(before));
    },
    hide() {
        const product = find(editing);
        const before = snapshot([editing]);
        editing = null;
        $('#shop-sheet').close();
        commit([{ name: product.name, hidden: true }]);
        showToast(t('hidden', { name: product.name }), () => {
            products.push(product);
            product.quantity = null;
            commit([{ ...before[0], hidden: false }]);
        });
    },
    close: () => $('#shop-sheet').close(),
};

export async function initShopping() {
    root = document.getElementById('shopping');
    if (!root) {
        return;
    }
    texts = JSON.parse(root.dataset.texts);
    categories = JSON.parse(root.dataset.categories);
    ({ products, shops } = JSON.parse(root.dataset.state));
    view = window.location.hash === '#list' ? 'list' : 'pick';

    const entries = await pending().catch(() => []);
    applyQueued(entries);
    draw();
    root.hidden = false;

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-shop]');
        if (button) {
            actions[button.dataset.shop](button.dataset);
        } else if (event.target === $('#shop-sheet')) {
            $('#shop-sheet').close(); // Beside the sheet; nothing typed gets lost, see saveSheet().
        }
    });
    $('#shop-sheet').addEventListener('close', saveSheet);
    $('#shop-sheet').addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input')) {
            event.preventDefault();
            $('#shop-sheet').close();
        }
    });
    $('#shop-search').addEventListener('input', draw);
    $('#shop-search').addEventListener('focus', (event) => event.target.select());
    $('[data-shop-search]').addEventListener('submit', (event) => {
        event.preventDefault();
        addNew();
    });
    window.addEventListener('hashchange', () => setView(window.location.hash === '#list' ? 'list' : 'pick'));
    window.addEventListener('online', flush);
    window.addEventListener('offline', () => status.offline(true));
    $('[data-sync-retry]')?.addEventListener('click', flush);
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && flush());
    setInterval(() => document.visibilityState === 'visible' && navigator.onLine && refresh(), POLL);

    if (!navigator.onLine) {
        status.offline(true);
    }
    // Also fetches the current state: the page may come from the offline copy.
    flush();
}
