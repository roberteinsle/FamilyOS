import { forgetRecipeList } from './recipes';
import { api, upload } from './api';
import { queue } from './offline-queue';
import { showToast } from './toast';
import { clearReport, fill, report, sync as status } from './sync-status';

// Progressive enhancement of the task page and the home page card: forms are sent
// to the JSON API, the page changes right away, and without a network the
// change waits in the offline queue. Without JavaScript the forms still work.
// Whatever the server does not take is shown (sync-status.js), never dropped silently.

const list = {
    open: () => document.getElementById('open-tasks'),
    /** Open tasks of the others; only there while no person is chosen. */
    others: () => document.getElementById('others-tasks'),
    done: () => document.getElementById('done-tasks'),
};

/** The card on the home page (modules/tasks/widget.blade.php). */
const homeCard = () => document.querySelector('[data-widget="tasks"]');

/** A new task waits this long for the server's answer before the form closes and the queue takes over. */
const CREATE_TIMEOUT = 10_000;
const RETRY_FIRST = 5_000;
const RETRY_MAX = 60_000;

let running = null;
let again = false;
let needsReload = false;
let retryTimer = null;
let retryDelay = RETRY_FIRST;
let photosSent = 0; // including refused ones
let photosRefused = 0;
let created = 0;
let repeated = false;

/** New tasks whose form is still open: id => function that gets the server's answer. */
const openForms = new Map();

/** Sends queued changes in order. Returns true when the queue is empty. */
export function flush() {
    again = true;
    running ??= drain();
    return running;
}

async function drain() {
    try {
        while (again) {
            again = false;
            for (let entries = await queue.all(); entries.length > 0; entries = await queue.all()) {
                if (!(await sendFirst(entries))) {
                    status.upload(null);
                    return false;
                }
            }
        }
        status.upload(null);
        return true;
    } finally {
        running = null;
    }
}

/** Sends the oldest change. Returns false when the queue has to wait. */
async function sendFirst(entries) {
    const entry = entries[0];
    let response;
    try {
        response = await send(entry, entries);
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
        return false; // Keep the order.
    }

    status.waiting(false);
    clearTimeout(retryTimer);
    retryDelay = RETRY_FIRST;
    await queue.remove(entry.seq);
    if (response.ok) {
        accepted(entry, entries);
    } else {
        await rejected(entry, entries, response);
    }
    navigator.serviceWorker?.controller?.postMessage('refresh');
    return true;
}

function send(entry, entries) {
    if (!entry.file) {
        return api(entry.method, entry.url, entry.body);
    }
    // Photos wait in IndexedDB as Blobs until the device is online.
    const total = photosSent + entries.filter((other) => other.file).length;
    const show = (share) => status.upload({ current: photosSent + 1, total, share });
    show(0);
    return upload(entry.url, entry.file, { id: entry.imageId }, show);
}

function retryLater() {
    clearTimeout(retryTimer);
    retryTimer = setTimeout(sync, retryDelay);
    retryDelay = Math.min(retryDelay * 2, RETRY_MAX);
}

function accepted(entry, entries) {
    if (entry.kind === 'create') {
        created++;
        needsReload = true;
        openForms.get(entry.body.id)?.({ ok: true });
        // With photos the entry stays until they are uploaded, too.
        const item = pendingItem(entry.body.id);
        if (entries.some((other) => other.file && other.taskId === entry.body.id)) {
            showPhotosPending(item);
        } else {
            item?.remove();
        }
        updateEmptyState();
    } else if (entry.kind === 'image') {
        photosSent++;
        needsReload = true;
    } else if (entry.kind === 'image-delete') {
        needsReload = true;
    } else if (entry.repeats && ['complete', 'reopen'].includes(entry.kind)) {
        // The server created the next task or took it back.
        repeated = entry.kind === 'complete';
        if (list.open()) {
            needsReload = true;
        } else if (repeated) {
            showToast(status.text('taskRepeats'));
        }
    }
}

/** The server will never take this change: say so and show the server's state again. */
async function rejected(entry, entries, response) {
    const reason = await reasonOf(response);

    if (entry.kind === 'create') {
        const photos = entries.filter((other) => other.file && other.taskId === entry.body.id);
        for (const photo of photos) {
            await queue.remove(photo.seq);
        }
        pendingItem(entry.body.id)?.remove();
        updateEmptyState();
        const form = openForms.get(entry.body.id);
        if (form) {
            form({ reason });
            return;
        }
        report('createRejected', { title: entry.body.title, reason });
        if (photos.length > 0) {
            report('photosAgain');
        }
        saveDraft(entry.body);
        restoreDraft();
        return;
    }
    if (response.status === 404 && (entry.kind === 'delete' || entry.kind === 'image-delete')) {
        return; // Somebody else deleted it first.
    }
    needsReload = true;
    if (entry.kind === 'image') {
        photosSent++;
        photosRefused++;
        report('photoRejected', { name: entry.file.name || '', reason });
    } else {
        report('changeRejected', { reason });
    }
}

async function reasonOf(response) {
    if (response.status === 404) {
        return status.text('gone');
    }
    if (response.status === 413) {
        return status.text('tooLarge');
    }
    const data = await response.json().catch(() => ({}));
    return Object.values(data.errors || {})[0]?.[0] || data.message || status.text('refused');
}

/** Sends the queue and loads the page again when the server knows more than it shows. */
async function sync() {
    const empty = await flush();
    if (empty && needsReload) {
        reloadPage();
    }
    return empty;
}

function reloadPage() {
    const dialog = document.getElementById('new-task');
    if (dialog?.open) {
        // Somebody is typing a new task: wait until the form is closed.
        dialog.addEventListener('close', () => sync(), { once: true });
        return;
    }
    needsReload = false;
    status.keepForNextPage(photosSent > 0 && photosRefused === 0 ? 'photosDone' : created > 0 ? 'taskAdded' : repeated ? 'taskRepeats' : null);
    window.location.reload();
}

const DRAFT = 'familyos-task-draft';

/** A new task the server refused after its form was closed: the text goes back into the form. */
function saveDraft(body) {
    try {
        sessionStorage.setItem(DRAFT, JSON.stringify(body));
    } catch {
        // Storage blocked: the message still says what happened.
    }
}

function restoreDraft() {
    const form = document.querySelector('form[data-task-action="create"]');
    if (!form || form.elements.title.value !== '') {
        return; // Home page card, or somebody is typing: the task page offers it later.
    }
    let body;
    try {
        body = JSON.parse(sessionStorage.getItem(DRAFT));
        sessionStorage.removeItem(DRAFT);
    } catch {
        return;
    }
    if (!body) {
        return;
    }
    form.elements.title.value = body.title;
    form.elements.due_on.value = body.due_on || '';
    setRepeat(form, body.repeat_days);
    form.elements.notes.value = body.notes || '';
    form.elements.pinned.checked = body.pinned;
    form.elements.subtasks_text.value = body.subtasks.map((subtask) => subtask.title).join('\n');
    form.elements.subtasks_text.closest('details').open = body.subtasks.length > 0;
    for (const box of form.querySelectorAll('input[name="assignee_ids[]"]')) {
        box.checked = body.assignee_ids.includes(box.value);
    }
}

/** Shows the numbers of the home page card again after one of its tasks changed. */
function changeCardCounts(item, step) {
    const card = homeCard();
    const counts = {
        // A ticked repeating task is followed by the next one right away.
        open: Math.max(0, Number(card.dataset.open) + ('repeats' in item.dataset ? 0 : step)),
        overdue: Math.max(0, Number(card.dataset.overdue) + (item.dataset.taskOverdue === '1' ? step : 0)),
    };
    for (const [key, count] of Object.entries(counts)) {
        card.dataset[key] = String(count);
        const box = card.querySelector(`[data-count="${key}"]`);
        const label = box.querySelector('[data-count-label]');
        box.querySelector('[data-count-number]').textContent = String(count);
        label.textContent = count === 1 ? label.dataset.one : label.dataset.other;
        box.hidden = count === 0;
    }
    card.querySelector('[data-task-counts]').hidden = counts.open === 0;
    card.querySelector('[data-task-counts-empty]').hidden = counts.open > 0;
}

function updateEmptyState() {
    if (!list.open()) {
        return; // Home page card: see changeCardCounts().
    }
    const empty = document.getElementById('no-open-tasks');
    if (empty) {
        empty.hidden = list.open().children.length + (list.others()?.children.length ?? 0) > 0;
    }
    const count = document.querySelector('[data-done-count]');
    if (count && list.done()) {
        count.textContent = String(list.done().children.length);
    }
}

/** Flips a subtask's check box and its form. */
function applySubtaskToggle(item, done) {
    item.dataset.done = done ? '1' : '0';
    const form = item.querySelector('[data-task-action="subtask-toggle"]');
    const button = form.querySelector('button');
    form.querySelector('input[name="_method"]').value = done ? 'DELETE' : 'PUT';
    button.setAttribute('aria-pressed', done ? 'true' : 'false');
    button.setAttribute('aria-label', done ? button.dataset.labelDone : button.dataset.labelOpen);
}

/** Flips a task's form and moves it between "to do" and "done"; on the home page card it stays in place. */
function applyToggle(item, done) {
    const changed = item.dataset.done !== (done ? '1' : '0');
    item.dataset.done = done ? '1' : '0';
    const form = item.querySelector('[data-task-action="toggle"]');
    const button = form.querySelector('button');
    const methodField = form.querySelector('input[name="_method"]');
    methodField.value = done ? 'DELETE' : 'PUT';
    button.setAttribute('aria-pressed', done ? 'true' : 'false');
    button.setAttribute('aria-label', done ? button.dataset.labelDone : button.dataset.labelOpen);
    if (!list.open()) {
        if (changed) {
            changeCardCounts(item, done ? -1 : 1);
        }
        return;
    }
    (done ? list.done() : openListFor('others' in item.dataset)).prepend(item);
    updateEmptyState();
}

const openListFor = (others) => (others && list.others()) || list.open();

function applyDelete(item) {
    if (!list.open() && item.dataset.done !== '1') {
        changeCardCounts(item, -1);
    }
    item.remove();
    updateEmptyState();
}

function applyCreate({ id, title, assignee_ids: assignees = [] }) {
    const template = document.getElementById('pending-task');
    if (!template) {
        return; // Home page card: new tasks appear once the server has them.
    }
    const item = template.content.firstElementChild.cloneNode(true);
    item.dataset.pendingId = id;
    item.querySelector('.task-title').textContent = title;
    const me = document.querySelector('[data-me]')?.dataset.me;
    openListFor(assignees.length > 0 && !assignees.includes(me)).append(item);
    updateEmptyState();
}

const pendingItem = (id) => document.querySelector(`[data-pending-id="${id}"]`);

function showPhotosPending(item) {
    const text = item?.querySelector('[data-pending-text]');
    if (text) {
        text.textContent = text.dataset.photos;
    }
}

/** Re-applies queued changes to a page that may come from the offline cache. */
function applyQueued(entries) {
    for (const entry of entries) {
        const item = entry.taskId ? document.querySelector(`[data-task-id="${entry.taskId}"]`) : null;
        if (entry.kind === 'create') {
            applyCreate(entry.body);
        } else if (item && entry.kind === 'complete') {
            applyToggle(item, true);
        } else if (item && entry.kind === 'reopen') {
            applyToggle(item, false);
        } else if (item && entry.kind === 'delete') {
            applyDelete(item);
        } else if (entry.kind === 'subtask-complete' || entry.kind === 'subtask-reopen') {
            const subtask = document.querySelector(`[data-subtask-id="${entry.subtaskId}"]`);
            if (subtask) {
                applySubtaskToggle(subtask, entry.kind === 'subtask-complete');
            }
        }
    }
}

async function enqueue(entry) {
    await queue.add(entry);
    await sync();
}

function onSubmit(event) {
    const form = event.target.closest('form[data-task-action]');
    if (!form) {
        return;
    }
    event.preventDefault();

    const action = form.dataset.taskAction;
    const item = form.closest('[data-task-id]');

    if (action === 'create') {
        const data = new FormData(form);
        const body = {
            id: crypto.randomUUID(),
            title: String(data.get('title') || '').trim(),
            assignee_ids: data.getAll('assignee_ids[]').map(String),
            due_on: data.get('due_on') || null,
            repeat_days: repeatDays(data),
            notes: String(data.get('notes') || '').trim() || null,
            pinned: data.get('pinned') === '1',
            subtasks: String(data.get('subtasks_text') || '')
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter(Boolean)
                .map((title) => ({ id: crypto.randomUUID(), title })),
        };
        if (!body.title) {
            return;
        }
        const files = data.getAll('images[]').filter((file) => file instanceof File && file.size > 0);
        createTask(form, body, files);
    } else if (action === 'toggle') {
        const done = item.dataset.done !== '1';
        applyToggle(item, done);
        enqueue({ kind: done ? 'complete' : 'reopen', taskId: item.dataset.taskId, method: done ? 'PUT' : 'DELETE', url: `/api/tasks/${item.dataset.taskId}/done`, repeats: 'repeats' in item.dataset });
    } else if (action === 'delete') {
        applyDelete(item);
        enqueue({ kind: 'delete', taskId: item.dataset.taskId, method: 'DELETE', url: `/api/tasks/${item.dataset.taskId}` });
    } else if (action === 'image-delete') {
        form.closest('li')?.remove();
        enqueue({ kind: 'image-delete', taskId: item.dataset.taskId, method: 'DELETE', url: form.getAttribute('action').replace(/^.*\/tasks\//, '/api/tasks/') });
    } else if (action === 'subtask-toggle') {
        const subtask = form.closest('[data-subtask-id]');
        const done = subtask.dataset.done !== '1';
        applySubtaskToggle(subtask, done);
        enqueue({
            kind: done ? 'subtask-complete' : 'subtask-reopen',
            taskId: item.dataset.taskId,
            subtaskId: subtask.dataset.subtaskId,
            method: done ? 'PUT' : 'DELETE',
            url: `/api/tasks/${item.dataset.taskId}/subtasks/${subtask.dataset.subtaskId}/done`,
        });
    } else if (action === 'repeat') {
        needsReload = true;
        enqueue({ kind: 'repeat', taskId: item.dataset.taskId, method: 'PATCH', url: `/api/tasks/${item.dataset.taskId}`, body: { repeat_days: repeatDays(new FormData(form)) } });
    } else if (action === 'pin') {
        // Pinning changes the order: reload once the server has it.
        const pinned = form.querySelector('input[name="_method"]').value === 'PUT';
        needsReload = true;
        enqueue({ kind: 'pin', taskId: item.dataset.taskId, method: 'PATCH', url: `/api/tasks/${item.dataset.taskId}`, body: { pinned } });
    }
}

/** The chosen number of days between two dates, null for a task that does not repeat. */
function repeatDays(data) {
    const choice = data.get('repeat');
    return Number(choice === 'custom' ? data.get('repeat_custom') : choice) || null;
}

function setRepeat(form, days) {
    const choices = [...form.querySelectorAll('input[name="repeat"]')];
    const match = choices.find((choice) => choice.value === String(days || ''));
    (match || choices.find((choice) => choice.value === 'custom')).checked = true;
    form.elements.repeat_custom.value = match ? '' : days;
    updateRepeatField(form.querySelector('[data-repeat-field]'));
}

/** The own number of days is required when it is chosen, and never blocks the form when it is not. */
function updateRepeatField(field) {
    const input = field.querySelector('input[name="repeat_custom"]');
    const custom = field.querySelector('input[value="custom"]').checked;
    input.required = custom;
    input.disabled = !custom;
}

function initRepeatFields() {
    for (const field of document.querySelectorAll('[data-repeat-field]')) {
        updateRepeatField(field);
        field.addEventListener('change', () => updateRepeatField(field));
        // The values are back to their defaults only after the event.
        field.closest('form').addEventListener('reset', () => setTimeout(() => updateRepeatField(field)));
    }
}

function showFormError(form, message) {
    const box = form.querySelector('[data-form-error]');
    box.querySelector('[data-notice-text]').textContent = message;
    box.hidden = message === '';
    if (message !== '') {
        box.scrollIntoView({ block: 'nearest' });
    }
}

/** The task first, then one upload per photo. Returns false when the device cannot store them. */
async function queueCreate(body, files) {
    const added = [];
    try {
        added.push(await queue.add({ kind: 'create', method: 'POST', url: '/api/tasks', body }));
        for (const file of files) {
            added.push(await queue.add({ kind: 'image', taskId: body.id, method: 'POST', url: `/api/tasks/${body.id}/images`, file, imageId: crypto.randomUUID() }));
        }
        return true;
    } catch {
        for (const seq of added) {
            await queue.remove(seq).catch(() => {});
        }
        return false;
    }
}

/**
 * The form stays open until the server took the task, so nothing typed gets lost when it
 * refuses. Without an answer (offline, server trouble) the task waits in the queue.
 */
async function createTask(form, body, files) {
    const button = form.querySelector('button[type="submit"]');
    if (button.disabled) {
        return;
    }
    showFormError(form, '');
    const tooLarge = files.find((file) => file.size > Number(form.dataset.maxPhotoBytes));
    if (tooLarge) {
        showFormError(form, fill(form.dataset.photoTooLarge, { name: tooLarge.name }));
        return;
    }

    const label = button.textContent;
    button.disabled = true;
    button.textContent = form.dataset.saving;

    const answer = new Promise((resolve) => openForms.set(body.id, resolve));
    let result = { reason: form.dataset.notStored };
    if (await queueCreate(body, files)) {
        const waiting = new Promise((resolve) => setTimeout(() => resolve({ waiting: true }), CREATE_TIMEOUT));
        const sent = flush().then((empty) => (empty ? answer : { waiting: true }));
        result = await Promise.race([answer, sent, waiting]);
    }
    openForms.delete(body.id);
    button.disabled = false;
    button.textContent = label;

    if (result.reason) {
        showFormError(form, result.reason);
        return;
    }
    if (result.waiting || files.length > 0) {
        applyCreate(body);
    }
    if (result.ok && files.length > 0) {
        showPhotosPending(pendingItem(body.id));
    }
    form.reset();
    updatePhotoCount(form);
    document.getElementById('new-task')?.close();
    sync();
}

function updatePhotoCount(form) {
    const label = form.querySelector('[data-photo-count]');
    if (!label) {
        return;
    }
    const count = [...form.querySelectorAll('[data-photo-input]')].reduce((sum, input) => sum + input.files.length, 0);
    label.textContent = count > 0 ? (label.dataset.template || '').replace(':count', count) : '';
}

/** Date of today plus some days on this device, as Y-m-d. */
function localDate(offsetDays) {
    const date = new Date();
    date.setDate(date.getDate() + offsetDays);
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** Quick picks "Today"/"Tomorrow" and "All" members; they only exist with JavaScript. */
function initFormHelpers() {
    const form = document.querySelector('form[data-task-action="create"]');
    if (!form) {
        return;
    }
    for (const button of form.querySelectorAll('[data-due-offset]')) {
        button.hidden = false;
        button.addEventListener('click', () => {
            form.querySelector('input[name="due_on"]').value = localDate(Number(button.dataset.dueOffset));
        });
    }
    for (const input of form.querySelectorAll('[data-photo-input]')) {
        input.addEventListener('change', () => updatePhotoCount(form));
    }
    const all = form.querySelector('[data-assign-all]');
    if (all) {
        all.hidden = false;
        all.addEventListener('click', () => {
            const boxes = [...form.querySelectorAll('input[name="assignee_ids[]"]')];
            const select = boxes.some((box) => !box.checked);
            boxes.forEach((box) => (box.checked = select));
        });
    }
}

/** The "+" next to the title opens the task form as a modal sheet. */
function initNewTaskDialog() {
    const dialog = document.getElementById('new-task');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return; // No <dialog> support: the link opens the form inline.
    }
    const open = () => {
        if (!dialog.open) {
            dialog.showModal();
        }
        dialog.querySelector('input[name="title"]')?.focus();
    };
    document.querySelector('[data-open-new-task]')?.addEventListener('click', (event) => {
        event.preventDefault();
        open();
    });
    dialog.querySelector('[data-close-new-task]')?.addEventListener('click', (event) => {
        event.preventDefault();
        dialog.close();
    });
    // Opened by the server (after "+" without JavaScript or a failed submit): show it as a sheet.
    if (dialog.hasAttribute('open')) {
        dialog.close();
        open();
        const url = new URL(window.location.href);
        if (url.searchParams.has('new')) {
            url.searchParams.delete('new');
            url.hash = '';
            history.replaceState(null, '', url);
        }
    }
}

/** The chosen person is visible in the row, even when the row is wider than the phone. */
function initPersonBar() {
    const bar = document.querySelector('[data-person-bar]');
    const current = bar?.querySelector('[aria-current]');
    if (current) {
        bar.scrollLeft = current.offsetLeft - (bar.clientWidth - current.offsetWidth) / 2;
    }
}

/** Search and sort apply right away; the "Apply" button is only needed without JavaScript. */
function initFilter() {
    const form = document.querySelector('form[data-task-filter]');
    if (!form) {
        return;
    }
    const submit = form.querySelector('[data-filter-submit]');
    if (submit) {
        submit.hidden = true;
        const actions = form.querySelector('[data-filter-actions]');
        if (actions && actions.querySelectorAll(':scope > :not([hidden])').length === 0) {
            actions.hidden = true;
        }
    }
    for (const select of form.querySelectorAll('select')) {
        select.addEventListener('change', () => form.requestSubmit());
    }
    // The clear button of the search field.
    form.querySelector('input[type="search"]')?.addEventListener('search', () => form.requestSubmit());
}

export async function initTasks() {
    if (!list.open() && !homeCard()) {
        return; // Neither the task page nor the home page card.
    }
    initFormHelpers();
    initRepeatFields();
    initNewTaskDialog();
    initFilter();
    initPersonBar();
    status.showKept();
    restoreDraft();
    if (!('indexedDB' in window)) {
        return; // Browser without IndexedDB: plain forms.
    }

    document.addEventListener('submit', onSubmit);
    window.addEventListener('online', sync);
    window.addEventListener('offline', () => status.offline(true));
    document.querySelector('[data-sync-retry]')?.addEventListener('click', sync);

    const pending = await queue.all();
    applyQueued(pending);
    if (!navigator.onLine) {
        status.offline(true);
    } else if (pending.length > 0) {
        needsReload = true;
        await sync();
    }
}

/** Called on sign-out: nothing of the family stays on the device. */
export async function forgetLocalData() {
    forgetRecipeList();
    clearReport();
    try {
        sessionStorage.removeItem(DRAFT);
    } catch {
        // Storage blocked: nothing was kept.
    }
    navigator.serviceWorker?.controller?.postMessage('clear');
    if ('indexedDB' in window) {
        await queue.clear().catch(() => {});
    }
}
