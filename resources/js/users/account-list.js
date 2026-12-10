import { loadingButton, pageData } from '../common/page';
import { enhanceSelects } from '../common/selects';
import { iconMarkup } from '../common/icons';
import { showListDialog } from '../common/list-dialog';
import '../common/dialogs';
import '../../css/crud.css';

export function initializeAccountList(onReady) {
    const $ = window.jQuery;
    const config = pageData().accountList;
    const { data, labels, help, helpTitle } = config;
    const root = document.querySelector('[data-account-list]');
    const find = (selector) => root.querySelector(selector);
    const filter = document.querySelector('[data-filter-dialog]');
    const form = filter.querySelector('form');
    const tableElement = find('table');
    const footer = find('[data-table-footer]');
    const empty = find('[data-table-empty]');
    const error = find('[data-table-error]');
    const loading = find('[data-table-loading]');
    const card = find('[data-table-card]');
    const number = new Intl.NumberFormat(document.documentElement.lang);
    let active;
    let timer;
    let restoreFilter;
    let applied = new FormData(form);

    const columns = config.columns.map(key => ({
        data: key,
        defaultContent: '?',
        render: (value, type, row) => $.fn.dataTable.render.text().display(
            key === 'event' && row.operation ? value + ' ? ' + row.operation : value ?? '?'
        ),
    }));
    if (config.manage) {
        columns.unshift({
            data: null, defaultContent: '',
            createdCell(cell, value, row) {
                if (!['pending', 'expired'].includes(row.state)) return;
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.dataset.invitationSelect = row.id;
                input.setAttribute('aria-label', labels.select_row + ' ' + row.email);
                cell.replaceChildren(input);
            },
        });
        columns.push({
            data: null, defaultContent: '',
            createdCell(cell, value, row) {
                if (!['pending', 'expired'].includes(row.state)) return;
                const actions = document.createElement('div');
                actions.className = 'crud-row-actions';
                const menu = document.createElement('details');
                menu.className = 'crud-dropdown';
                const toggle = document.createElement('summary');
                toggle.className = 'crud-icon-button';
                toggle.setAttribute('aria-label', labels.more);
                toggle.innerHTML = iconMarkup('more-horizontal', 18);
                const choices = document.createElement('div');
                choices.className = 'crud-dropdown__menu';
                for (const action of ['resend', 'cancel_invitation']) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.invitationAction = action;
                    button.dataset.invitationId = row.id;
                    button.textContent = labels[action];
                    choices.append(button);
                }
                menu.append(toggle, choices);
                actions.append(menu);
                cell.replaceChildren(actions);
            },
        });
    }

    const table = $(tableElement).DataTable({
        serverSide: true, processing: false, searching: false, ordering: false,
        pageLength: 10, lengthMenu: [10, 25, 50, 100],
        dom: 'rt<"crud-table-footer"lip>',
        language: {
            ...pageData().language?.datatable,
            emptyTable: '', zeroRecords: '', info: '', infoEmpty: '',
            lengthMenu: labels.length + ' _MENU_',
            paginate: { previous: labels.previous, next: labels.next },
        },
        columns,
        ajax: async (request, callback) => {
            active?.abort();
            const controller = active = new AbortController();
            loading.hidden = false;
            empty.hidden = error.hidden = true;
            card.setAttribute('aria-busy', 'true');
            try {
                const url = new URL(data);
                for (const key of ['draw', 'start', 'length']) url.searchParams.set(key, request[key]);
                url.searchParams.set('search', find('[data-search]').value);
                for (const [key, value] of applied) if (value) url.searchParams.set(key, value);
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.ok) throw new Error();
                if (active !== controller) return;
                callback(result.data);
                root.querySelectorAll('[data-activity-stat]').forEach((stat, index) => {
                    stat.textContent = number.format(result.data.stats[index]);
                });
                empty.hidden = result.data.recordsFiltered !== 0;
            } catch {
                if (controller.signal.aborted) return;
                callback({ draw: request.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                error.hidden = false;
            } finally {
                if (active === controller) {
                    loading.hidden = true;
                    card.removeAttribute('aria-busy');
                    restoreFilter?.();
                    restoreFilter = null;
                }
            }
        },
        drawCallback() {
            const api = this.api();
            const info = api.page.info();
            const controls = api.table().container().querySelector('.crud-table-footer');
            if (controls) footer.append(controls);
            footer.querySelector('.dataTables_info').textContent = labels.page
                .replace(':page', number.format(info.pages ? info.page + 1 : 0)).replace(':pages', number.format(info.pages));
            enhanceSelects(footer);
        },
    });

    const reload = () => { clearTimeout(timer); table.ajax.reload(); };
    find('[data-search]').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(reload, 300);
    });
    find('[data-retry]').addEventListener('click', reload);
    find('[data-open-filters]').addEventListener('click', () => {
        for (const select of form.querySelectorAll('select')) $(select).val(applied.get(select.name)).trigger('change.select2');
        filter.showModal();
        enhanceSelects(filter);
    });
    filter.querySelector('[data-close-filters]').addEventListener('click', () => filter.close());
    form.addEventListener('submit', event => {
        event.preventDefault();
        applied = new FormData(form);
        restoreFilter ??= loadingButton(event.submitter);
        filter.close();
        reload();
    });
    form.addEventListener('reset', () => setTimeout(() => {
        applied = new FormData(form);
        filter.close();
        reload();
    }, 0));
    document.addEventListener('click', event => {
        root.querySelectorAll('.crud-dropdown[open]').forEach(menu => {
            if (!menu.contains(event.target) || event.target.closest('button')) menu.open = false;
        });
    });
    find('[data-activity-help]').addEventListener('click', event => {
        event.target.closest('details').open = false;
        showListDialog(document.querySelector('[data-crud-dialog]'), labels, { title: helpTitle, description: help });
    });
    onReady?.({ root, reload, table, config });
}
