import { forgetRecipeList } from './recipes';
import { api, upload } from './api';
import { queue } from './offline-queue';

// Progressive enhancement of the task page and the home page card: forms are sent
// to the JSON API, the page changes right away, and without a network the
// change waits in the offline queue. Without JavaScript the forms still work.

const list = {
    open: () => document.getElementById('open-tasks'),
    done: () => document.getElementById('done-tasks'),
};

/** The card on the home page (modules/tasks/widget.blade.php). */
const homeCard = () => document.querySelector('[data-widget="tasks"]');

function send(entry) {
    if (entry.file) {
        // Photos wait in IndexedDB as Blobs until the device is online.
        return upload(entry.url, entry.file, { id: entry.imageId });
    }
    return api(entry.method, entry.url, entry.body);
}

let flushing = false;
let needsReload = false;

/** Sends queued changes in order. Returns true when the queue is empty. */
export async function flush() {
    if (flushing) {
        return false;
    }
    flushing = true;
    let sent = 0;
    try {
        for (const entry of await queue.all()) {
            let response;
            try {
                response = await send(entry);
            } catch {
                setOffline(true);
                return false;
            }

            if (response.status === 401) {
                window.location.href = '/login';
                return false;
            }
            if (response.status === 429 || response.status >= 500 || response.status === 419) {
                return false; // Try again later, keep the order.
            }

            // Done, or it can never succeed (404: deleted meanwhile, 422/403: not allowed): drop it.
            await queue.remove(entry.seq);
            sent++;
            if (response.status === 422 || response.status === 403) {
                const data = await response.json().catch(() => ({}));
                showError(data.message);
            }
            if (entry.kind === 'image' || entry.kind === 'image-delete') {
                needsReload = needsReload || response.ok;
            }
            if (entry.kind === 'create') {
                document.querySelector(`[data-pending-id="${entry.body.id}"]`)?.remove();
                needsReload = needsReload || response.ok;
                updateEmptyState();
            }
        }
        setOffline(false);
        if (sent > 0) {
            navigator.serviceWorker?.controller?.postMessage('refresh');
        }
        return true;
    } finally {
        flushing = false;
    }
}

function setOffline(offline) {
    const notice = document.getElementById('offline-notice');
    if (notice) {
        notice.hidden = !offline;
    }
}

function showError(message) {
    const box = document.getElementById('sync-error');
    if (box && message) {
        box.textContent = message;
        box.hidden = false;
    }
}

/** Shows the numbers of the home page card again after one of its tasks changed. */
function changeCardCounts(item, step) {
    const card = homeCard();
    const counts = {
        open: Math.max(0, Number(card.dataset.open) + step),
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
        empty.hidden = list.open().children.length > 0;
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
    (done ? list.done() : list.open()).prepend(item);
    updateEmptyState();
}

function applyDelete(item) {
    if (!list.open() && item.dataset.done !== '1') {
        changeCardCounts(item, -1);
    }
    item.remove();
    updateEmptyState();
}

function applyCreate(id, title) {
    const template = document.getElementById('pending-task');
    if (!template) {
        return; // Home page card: new tasks appear once the server has them.
    }
    const item = template.content.firstElementChild.cloneNode(true);
    item.dataset.pendingId = id;
    item.querySelector('.task-title').textContent = title;
    list.open().append(item);
    updateEmptyState();
}

/** Re-applies queued changes to a page that may come from the offline cache. */
function applyQueued(entries) {
    for (const entry of entries) {
        const item = entry.taskId ? document.querySelector(`[data-task-id="${entry.taskId}"]`) : null;
        if (entry.kind === 'create') {
            applyCreate(entry.body.id, entry.body.title);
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
    const empty = await flush();
    if (empty && needsReload) {
        // New tasks were confirmed: show them with names and actions from the server.
        window.location.reload();
    }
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
        applyCreate(body.id, body.title);
        form.reset();
        document.getElementById('new-task')?.close();
        updatePhotoCount(form);
        queueCreate(body, files);
    } else if (action === 'toggle') {
        const done = item.dataset.done !== '1';
        applyToggle(item, done);
        enqueue({ kind: done ? 'complete' : 'reopen', taskId: item.dataset.taskId, method: done ? 'PUT' : 'DELETE', url: `/api/tasks/${item.dataset.taskId}/done` });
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
    } else if (action === 'pin') {
        // Pinning changes the order: reload once the server has it.
        const pinned = form.querySelector('input[name="_method"]').value === 'PUT';
        needsReload = true;
        enqueue({ kind: 'pin', taskId: item.dataset.taskId, method: 'PATCH', url: `/api/tasks/${item.dataset.taskId}`, body: { pinned } });
    }
}

/** The task first, then one upload per photo; all of it waits in the queue while offline. */
async function queueCreate(body, files) {
    await queue.add({ kind: 'create', method: 'POST', url: '/api/tasks', body });
    for (const file of files) {
        await queue.add({ kind: 'image', taskId: body.id, method: 'POST', url: `/api/tasks/${body.id}/images`, file, imageId: crypto.randomUUID() });
    }
    const empty = await flush();
    if (empty && needsReload) {
        window.location.reload();
    }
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

/** Search, filter and sort apply right away; the "Apply" button is only needed without JavaScript. */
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
    initNewTaskDialog();
    initFilter();
    if (!('indexedDB' in window)) {
        return; // Browser without IndexedDB: plain forms.
    }

    document.addEventListener('submit', onSubmit);
    window.addEventListener('online', async () => {
        if ((await flush()) && needsReload) {
            window.location.reload();
        }
    });
    window.addEventListener('offline', () => setOffline(true));

    const pending = await queue.all();
    applyQueued(pending);
    if (!navigator.onLine) {
        setOffline(true);
    } else if (pending.length > 0 && (await flush())) {
        window.location.reload();
    }
}

/** Called on sign-out: nothing of the family stays on the device. */
export async function forgetLocalData() {
    forgetRecipeList();
    navigator.serviceWorker?.controller?.postMessage('clear');
    if ('indexedDB' in window) {
        await queue.clear().catch(() => {});
    }
}
