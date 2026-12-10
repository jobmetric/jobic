import { pageData } from '../common/page';
import { enhanceSelects } from '../common/selects';
import { announce } from '../common/toast';
import { copy } from './shared';

export function bindHandoffPicker(apply) {
    const picker = document.querySelector('[data-handoff-picker]');
    if (!picker) return;
    const card = document.querySelector('[data-handoff-card]');
    const open = card.querySelector('[data-handoff-open]');
    const dialog = document.querySelector('[data-profile-action-dialog="handoff"]');
    const form = dialog.querySelector('form');
    const { data, url } = pageData().userHandoff;
    const labels = copy();
    const find = (selector) => picker.querySelector(selector);
    const search = find('[data-handoff-search]');
    const type = find('[data-handoff-filter]');
    const items = find('[data-handoff-items]');
    const empty = find('[data-picker-empty]');
    const retry = find('[data-picker-retry]');
    const loading = find('[data-table-loading]');
    const review = find('[data-picker-review]');
    const number = new Intl.NumberFormat(document.documentElement.lang);
    const selected = new Map();
    let active;
    let timer;
    let page = 1;
    let pages = 1;

    function showSelection() {
        find('[data-handoff-count]').textContent = labels.handoff_selected.replace(':count', number.format(selected.size));
        review.disabled = !selected.size;
        items.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = selected.has(Number(input.value)); });
    }

    function render(records) {
        items.replaceChildren();
        let group;
        let groupType;
        for (const record of records) {
            if (groupType !== record.type) {
                groupType = record.type;
                group = document.createElement('section');
                const heading = document.createElement('h3');
                heading.textContent = record.type_label;
                group.append(heading);
                items.append(group);
            }
            const label = document.createElement('label');
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.value = record.id;
            box.addEventListener('change', () => {
                if (!box.checked) selected.delete(record.id);
                else if (selected.size < 100) selected.set(record.id, record);
                else announce(labels.handoff_limit, true);
                showSelection();
            });
            const description = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = record.title;
            const reason = document.createElement('small');
            reason.className = 'user-handoff-picker__reason';
            reason.textContent = record.responsibility;
            description.append(title, reason);
            if (record.excerpt) {
                const excerpt = document.createElement('span');
                excerpt.className = 'user-handoff-picker__excerpt';
                excerpt.textContent = record.excerpt;
                description.append(excerpt);
            }
            label.append(box, description);
            group.append(label);
        }
        showSelection();
    }

    async function load(requested = 1) {
        active?.abort();
        const request = active = new AbortController();
        const endpoint = new URL(data, window.location.href);
        endpoint.search = new URLSearchParams({ page: requested, search: search.value.trim(), type: type.value });
        empty.hidden = retry.hidden = true;
        loading.hidden = false;
        items.inert = true;
        picker.querySelectorAll('[data-picker-page]').forEach(button => { button.disabled = true; });
        try {
            const response = await fetch(endpoint, { signal: request.signal, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message);
            if (active !== request) return;
            if (requested > result.data.pages) {
                load(result.data.pages);
                return;
            }
            ({ page, pages } = result.data);
            render(result.data.items);
            empty.hidden = result.data.items.length > 0;
        } catch (error) {
            if (request.signal.aborted) return;
            items.replaceChildren();
            retry.hidden = false;
            announce(error.message || labels.failed, true);
        } finally {
            if (active === request) {
                items.inert = false;
                loading.hidden = true;
                find('[data-picker-page="-1"]').disabled = !retry.hidden || page <= 1;
                find('[data-picker-page="1"]').disabled = !retry.hidden || page >= pages;
                find('[data-picker-page-label]').textContent = labels.page.replace(':page', number.format(page)).replace(':pages', number.format(pages));
            }
        }
    }

    function openPicker() {
        if (!picker.open) picker.showModal();
        enhanceSelects(picker);
        showSelection();
        load(page);
    }

    open.addEventListener('click', openPicker);
    find('[data-picker-close]').addEventListener('click', () => picker.close());
    picker.addEventListener('close', () => {
        if (picker.open) return;
        clearTimeout(timer);
        active?.abort();
    });
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(), 250);
    });
    type.addEventListener('change', () => { clearTimeout(timer); load(); });
    retry.addEventListener('click', () => load(page));
    picker.querySelectorAll('[data-picker-page]').forEach(button => button.addEventListener('click', () => load(page + Number(button.dataset.pickerPage))));

    review.addEventListener('click', () => {
        if (!selected.size) return;
        dialog.querySelector('[data-handoff-confirm]').textContent = labels.handoff_selected.replace(':count', number.format(selected.size));
        const groups = new Map();
        for (const record of selected.values()) {
            if (!groups.has(record.type)) groups.set(record.type, []);
            groups.get(record.type).push(record);
        }
        dialog.querySelector('[data-handoff-review]').replaceChildren(...[...groups.values()].map(records => {
            const group = document.createElement('section');
            const header = document.createElement('header');
            const heading = document.createElement('h3');
            heading.textContent = records[0].type_label;
            const count = document.createElement('span');
            count.textContent = number.format(records.length);
            header.append(heading, count);
            const list = document.createElement('ul');
            for (const record of records) {
                const item = document.createElement('li');
                item.textContent = record.title;
                list.append(item);
            }
            group.append(header, list);
            return group;
        }));
        picker.close();
        dialog.showModal();
        enhanceSelects(dialog);
    });
    dialog.querySelector('[data-profile-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-handoff-back]').addEventListener('click', () => { dialog.close(); openPicker(); });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const values = new FormData(form);
        selected.forEach((value, id) => values.append('post_ids[]', id));
        apply(url, values, event.submitter, result => {
            for (const id of result.data.post_ids) {
                const record = selected.get(id);
                selected.delete(id);
                const typeCount = [...card.querySelectorAll('[data-handoff-type]')].find(item => item.dataset.handoffType === record?.type);
                if (!typeCount) continue;
                const remaining = Number(typeCount.dataset.count) - 1;
                typeCount.dataset.count = remaining;
                typeCount.querySelector('strong').textContent = number.format(remaining);
                typeCount.hidden = remaining === 0;
            }
            form.reset();
            window.jQuery?.(form.elements.recipient).trigger('change.select2');
            const remaining = [...card.querySelectorAll('[data-handoff-type]')].reduce((total, item) => total + Number(item.dataset.count), 0);
            card.querySelector('[data-handoff-total]').textContent = number.format(remaining);
            if (remaining > 0) {
                openPicker();
            } else {
                open.hidden = true;
                card.querySelector('[data-handoff-overview]').hidden = true;
                card.querySelector('[data-handoff-empty]').hidden = Boolean(card.querySelector('[data-handoff-restricted]'));
            }
        }, form);
    });
}
