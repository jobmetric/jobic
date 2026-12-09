import { showListDialog } from '../common/list-dialog';
import { sendSettings } from '../admin/settings';
import { loadingButton, pageData } from '../common/page';
import { announce } from '../common/toast';
import { enhanceSelects } from '../common/selects';
import '../common/dialogs';

const publicForm = document.querySelector('[data-comment-submit]');
if (publicForm) {
    let restore;
    publicForm.addEventListener('submit', (event) => {
        if (restore) {
            event.preventDefault();
            return;
        }
        restore = loadingButton(event.submitter ?? publicForm.querySelector('button'));
    });
    window.addEventListener('pageshow', () => {
        restore?.();
        restore = undefined;
    });
}

const queue = document.querySelector('[data-comment-queue]');
if (queue) {
    const { list, detail, moderate, labels, canManage } = pageData().comments;
    const find = (selector) => queue.querySelector(selector);
    const filters = find('[data-comment-filters]');
    const cards = find('[data-comment-cards]');
    const loading = find('[data-table-loading]');
    const empty = find('[data-table-empty]');
    const listError = find('[data-table-error]');
    const dialog = find('[data-crud-dialog]');
    const menu = find('[data-comment-menu]');
    const display = find('[data-comment-display]');
    const displayOptions = [...display.querySelectorAll('input[type="checkbox"]')];
    const displayStorageKey = 'jobic.comments.display';
    const bulkActions = menu.querySelectorAll('[data-comment-bulk]');
    const review = find('[data-comment-review]');
    const selectPage = find('[data-comment-select-page]');
    const filterDialog = find('[data-comment-filter-dialog]');
    const search = find('[data-comment-search]');
    const length = find('[data-comment-length]');
    const pagination = find('[data-comment-pagination]');
    const reader = find('[data-comment-reader]');
    const readerBody = find('[data-comment-reader-body]');
    const readerActions = find('[data-comment-reader-actions]');
    let appliedFilters = new FormData(filters);
    let searchTimer;
    const selected = new Map();
    const format = new Intl.NumberFormat(document.documentElement.lang);
    let items = [];
    let page = 1;
    let pages = 1;
    let request;
    let detailRequest;
    let saving = false;

    enhanceSelects(queue);

    function applyDisplayOptions() {
        const hidden = displayOptions.filter(option => !option.checked).map(option => option.name);
        queue.dataset.commentDisplayHidden = hidden.join(' ');
        return hidden;
    }

    function saveDisplayOptions() {
        const hidden = applyDisplayOptions();
        try {
            localStorage.setItem(displayStorageKey, JSON.stringify(hidden));
        } catch {
            // The controls still work for this document when browser storage is unavailable.
        }
    }

    try {
        const hidden = JSON.parse(localStorage.getItem(displayStorageKey));
        if (Array.isArray(hidden)) {
            displayOptions.forEach(option => { option.checked = !hidden.includes(option.name); });
        }
    } catch {
        // Keep the defaults if stored preferences cannot be read.
    }
    applyDisplayOptions();
    display.addEventListener('change', saveDisplayOptions);
    display.querySelector('[data-comment-display-reset]').addEventListener('click', () => {
        displayOptions.forEach(option => { option.checked = true; });
        saveDisplayOptions();
    });
    display.querySelectorAll('[data-comment-display-close]').forEach(button => {
        button.addEventListener('click', () => display.close());
    });

    function fill(node, item) {
        const avatar = node.querySelector('[data-comment-avatar]');
        if (avatar && item.avatar) {
            const image = new Image();
            image.alt = '';
            image.addEventListener('load', () => avatar.replaceChildren(image), { once: true });
            image.src = item.avatar;
        }
        for (const field of node.querySelectorAll('[data-field]')) {
            const key = field.dataset.field;
            field.textContent = key === 'state' ? labels.states[item.state] : item[key] ?? '';
            if (key === 'date' && item.datetime) field.dateTime = item.datetime;
            if (key === 'state') field.dataset.state = item.state;
            if (key === 'title' && field instanceof HTMLAnchorElement && item.url) field.href = item.url;
        }
    }

    function syncSelection() {
        if (!canManage) return;
        review.hidden = selected.size === 0;
        for (const action of bulkActions) {
            action.hidden = selected.size > 0 && !eligibleSelection(action.dataset.commentBulk).length;
        }
        const checked = items.filter(item => selected.has(item.id)).length;
        selectPage.checked = checked > 0 && checked === items.length;
        selectPage.indeterminate = checked > 0 && checked < items.length;
        selectPage.disabled = items.length === 0;
        cards.querySelectorAll('[data-comment-check]').forEach(box => {
            box.checked = selected.has(Number(box.value));
        });
    }

    function select(item, checked) {
        if (!checked) return selected.delete(item.id);
        if (selected.size < 100 || selected.has(item.id)) return selected.set(item.id, item);
        announce(labels.limit, 'error');
    }

    function render() {
        cards.replaceChildren();
        for (const item of items) {
            if (selected.has(item.id)) selected.set(item.id, item);
            const card = find('[data-comment-template]').content.cloneNode(true);
            fill(card, item);
            card.querySelector('[data-comment-open]').addEventListener('click', () => openComment(item.id));
            const box = card.querySelector('[data-comment-check]');
            if (box) {
                box.value = item.id;
                box.setAttribute('aria-label', labels.select_comment + ': ' + item.author);
                box.addEventListener('change', () => {
                    select(item, box.checked);
                    syncSelection();
                });
            }
            cards.append(card);
        }
        syncSelection();
    }

    async function read(url, signal) {
        const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || labels.failed);
        return result.data;
    }

    function renderPagination() {
        find('[data-comment-page]').textContent = labels.page
            .replace(':page', format.format(items.length ? page : 0))
            .replace(':pages', format.format(items.length ? pages : 0));
        const restoreFocus = pagination.contains(document.activeElement);
        pagination.replaceChildren();
        const add = (label, destination, disabled = false, current = false) => {
            const row = document.createElement('li');
            row.className = 'paginate_button' + (current ? ' active' : '') + (disabled ? ' disabled' : '');
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.disabled = disabled;
            if (current) button.setAttribute('aria-current', 'page');
            button.addEventListener('click', () => {
                if (destination === page) return;
                page = destination;
                refresh();
            });
            row.append(button);
            pagination.append(row);
        };
        add(labels.previous, page - 1, page <= 1);
        if (items.length) {
            const visible = [...new Set([1, page - 1, page, page + 1, pages])]
                .filter(number => number >= 1 && number <= pages).sort((a, b) => a - b);
            visible.forEach((number, index) => {
                if (number - visible[index - 1] > 1) add('?', 0, true);
                add(format.format(number), number, false, number === page);
            });
        }
        add(labels.next, page + 1, page >= pages);
        if (restoreFocus) pagination.querySelector('[aria-current]')?.focus();
    }

    async function refresh() {
        request?.abort();
        const active = request = new AbortController();
        const url = new URL(list);
        for (const [key, value] of appliedFilters) {
            if (value) url.searchParams.set(key, value);
        }
        url.searchParams.set('page', page);
        url.searchParams.set('length', length.value);
        if (search.value.trim()) url.searchParams.set('search', search.value.trim());
        loading.hidden = false;
        empty.hidden = true;
        listError.hidden = true;
        cards.setAttribute('aria-busy', 'true');
        try {
            const result = await read(url, active.signal);
            if (request !== active) return;
            if (page > result.pages) {
                page = result.pages;
                return refresh();
            }
            items = result.items;
            pages = result.pages;
            for (const [key, value] of Object.entries(result.counts)) {
                find('[data-count="' + key + '"]').textContent = format.format(value);
            }
            render();
            renderPagination();
            empty.hidden = items.length !== 0;
        } catch (error) {
            if (active.signal.aborted) return;
            items = [];
            pages = 1;
            render();
            renderPagination();
            find('[data-comment-error]').textContent = error.message || labels.failed;
            listError.hidden = false;
        } finally {
            if (request === active) {
                cards.removeAttribute('aria-busy');
                loading.hidden = true;
            }
        }
    }

    function readerControls(item) {
        if (!canManage) return;
        const buttons = document.createElement('div');
        buttons.className = 'comments-actions';
        for (const [state, label] of Object.entries(labels.actions)) {
            if (state === item.state) continue;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'vuero-button' + (state === 'approved' ? ' is-primary' : '');
            button.textContent = label;
            button.addEventListener('click', () => save([item], state, button, reader, readerBody));
            buttons.append(button);
        }
        readerActions.append(buttons);
    }

    async function save(records, state, button, modal, feedback) {
        if (saving) return;
        saving = true;
        feedback.querySelector('[data-moderation-error]')?.remove();
        const restore = loadingButton(button);
        const body = new FormData();
        body.set('state', state);
        records.forEach((item, index) => {
            body.set('items[' + index + '][id]', item.id);
            body.set('items[' + index + '][version]', item.version);
        });
        try {
            const result = await sendSettings(moderate, body);
            records.forEach(item => selected.delete(item.id));
            modal.close();
            announce(result.message);
            await refresh();
        } catch (error) {
            const message = error.message || labels.failed;
            const errorMessage = document.createElement('p');
            errorMessage.dataset.moderationError = '';
            errorMessage.setAttribute('role', 'alert');
            errorMessage.textContent = message;
            feedback.append(errorMessage);
            announce(message, true);
        } finally {
            restore();
            saving = false;
        }
    }

    async function openComment(id) {
        if (saving || reader.open) return;
        detailRequest?.abort();
        const active = detailRequest = new AbortController();
        readerBody.textContent = labels.loading;
        if (readerActions) {
            readerActions.replaceChildren();
            readerActions.hidden = true;
        }
        reader.showModal();
        try {
            const item = await read(detail.replace('__id__', id), active.signal);
            if (!reader.open || detailRequest !== active) return;
            const body = find('[data-comment-detail-template]').content.cloneNode(true);
            fill(body, item);
            readerBody.replaceChildren(body);
            if (readerActions) {
                readerControls(item);
                readerActions.hidden = false;
            }
        } catch (error) {
            if (!active.signal.aborted) readerBody.textContent = error.message || labels.failed;
        }
    }

    const reloadFirstPage = () => {
        clearTimeout(searchTimer);
        page = 1;
        refresh();
    };
    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(reloadFirstPage, 300);
    });
    length.addEventListener('change', reloadFirstPage);
    find('[data-comment-open-filters]').addEventListener('click', () => {
        for (const field of filters.querySelectorAll('[name]')) {
            field.value = appliedFilters.get(field.name) ?? '';
            if (field.matches('select')) window.jQuery?.(field).trigger('change.select2');
        }
        filterDialog.showModal();
        enhanceSelects(filterDialog);
    });
    find('[data-comment-close-filters]').addEventListener('click', () => filterDialog.close());
    filters.addEventListener('submit', event => {
        event.preventDefault();
        appliedFilters = new FormData(filters);
        filterDialog.close();
        reloadFirstPage();
    });
    filters.addEventListener('reset', () => {
        setTimeout(() => {
            appliedFilters = new FormData(filters);
            filterDialog.close();
            reloadFirstPage();
        }, 0);
    });
    find('[data-comment-reader-close]').addEventListener('click', () => reader.close());
    reader.addEventListener('close', () => { if (!reader.open) detailRequest?.abort(); });
    selectPage?.addEventListener('change', () => {
        items.forEach(item => select(item, selectPage.checked));
        syncSelection();
    });
    function eligibleSelection(state) {
        return [...selected.values()].filter(item => item.state !== state);
    }

    function namedItems(records) {
        return records.map(item => ({ ...item, name: item.author + ' · ' + item.title }));
    }

    review?.addEventListener('click', () => {
        if (saving || dialog.open || !selected.size) return;
        showListDialog(dialog, labels, {
            title: labels.selected.replace(':count', format.format(selected.size)),
            description: labels.selection_hint,
            items: namedItems([...selected.values()]),
            remove: id => {
                selected.delete(id);
                syncSelection();
            },
        });
    });

    menu.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        menu.open = false;
        menu.querySelector('summary').focus();
        if (saving || dialog.open) return;
        if (button.matches('[data-comment-display-open]')) {
            display.showModal();
            return;
        }
        if (button.matches('[data-comment-help]')) {
            showListDialog(dialog, labels, {
                title: labels.help_title,
                description: labels.help_intro,
                items: labels.help_items,
                sections: Object.values(labels.help_sections),
            });
            return;
        }
        const state = button.dataset.commentBulk;
        if (!canManage || !Object.hasOwn(labels.actions, state)) return;
        if (!selected.size) {
            announce(labels.selection_required, true);
            return;
        }
        const items = namedItems(eligibleSelection(state));
        if (!items.length) return;
        const omitted = selected.size - items.length;
        const description = labels.batch_description.replace(':count', format.format(items.length));
        showListDialog(dialog, labels, {
            title: labels.batch_title.replace(':operation', labels.actions[state]),
            description: omitted
                ? description + ' ' + labels.batch_unchanged.replace(':count', format.format(omitted))
                : description,
            items,
            confirm: labels.confirm_operation,
            execute: (accept, body) => save(items, state, accept, dialog, body),
        });
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !menu.open) return;
        menu.open = false;
        menu.querySelector('summary').focus();
    });
    find('[data-comment-retry]').addEventListener('click', refresh);
    refresh();
}
