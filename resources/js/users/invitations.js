import { initializeAccountList } from './account-list';
import { sendSettings } from '../admin/settings';
import { loadingButton, pageData } from '../common/page';
import { enhanceSelects } from '../common/selects';
import { showListDialog } from '../common/list-dialog';
import { announce } from '../common/toast';
import '../../css/crud-fields.css';

function bindInvitationForm(form) {
    const { index, failed } = pageData().invitationForm;
    const buttons = [...form.querySelectorAll('button[type="submit"]')];
    const menu = form.querySelector('details');
    let pending = false;
    enhanceSelects(form);
    document.addEventListener('click', event => { if (!menu.contains(event.target)) menu.open = false; });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending) return;
        pending = true;
        const intent = event.submitter?.value;
        const values = new FormData(form);
        menu.open = false;
        const restore = buttons.map(loadingButton);
        for (const field of form.querySelectorAll('[data-error-for]')) field.textContent = '';
        for (const field of form.querySelectorAll('[aria-invalid]')) {
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }
        try {
            const result = await sendSettings(form.action, values);
            announce(result.message);
            if (intent === 'close') {
                window.location.assign(index);
                return;
            }
            form.reset();
            window.jQuery(form).find('select').trigger('change.select2');
            form.elements.email.focus();
        } catch (error) {
            for (const name of ['email', 'role_id']) {
                if (!error.errors?.[name]) continue;
                const feedback = form.querySelector('[data-error-for="' + name + '"]');
                if (!feedback) continue;
                feedback.textContent = error.errors[name][0];
                form.elements[name].setAttribute('aria-invalid', 'true');
                if (feedback.id) form.elements[name].setAttribute('aria-describedby', feedback.id);
            }
            form.querySelector('[aria-invalid="true"]')?.focus();
            announce(error.message || failed, true);
        } finally {
            restore.forEach(reset => reset());
            pending = false;
        }
    });
}

function initialize() {
    const form = document.querySelector('[data-invitation-form]');
    if (form) {
        bindInvitationForm(form);
        return;
    }
    initializeAccountList(({ root, reload, table, config }) => {
        if (!config.manage) return;
        const { labels, store, bulkCancel } = config;
        const dialog = document.querySelector('[data-crud-dialog]');
        const selection = new Map();
        const selectAll = root.querySelector('[data-select-all]');
        const review = root.querySelector('[data-show-selected]');
        let pending = false;

        const checks = () => [...root.querySelectorAll('[data-invitation-select]')];
        function synchronize() {
            const boxes = checks();
            boxes.forEach(box => { box.checked = selection.has(Number(box.dataset.invitationSelect)); });
            selectAll.checked = boxes.length > 0 && boxes.every(box => box.checked);
            selectAll.indeterminate = !selectAll.checked && boxes.some(box => box.checked);
            selectAll.disabled = !boxes.length;
            review.hidden = !selection.size;
            review.textContent = labels.selected.replace(':count', selection.size);
        }

        function choose(box, checked) {
            const row = table.row(box.closest('tr')).data();
            if (!checked) selection.delete(row.id);
            else if (selection.size < 100 || selection.has(row.id)) selection.set(row.id, { id: row.id, name: row.email });
            else announce(labels.selection_limit, true);
        }

        table.on('draw', synchronize);
        selectAll.addEventListener('change', () => {
            checks().forEach(box => choose(box, selectAll.checked));
            synchronize();
        });
        root.addEventListener('change', event => {
            if (!event.target.matches('[data-invitation-select]')) return;
            choose(event.target, event.target.checked);
            synchronize();
        });
        review.addEventListener('click', () => {
            showListDialog(dialog, labels, {
                title: review.textContent,
                description: labels.selection_hint,
                items: [...selection.values()],
                remove: id => { selection.delete(id); synchronize(); },
            });
        });
        root.querySelector('[data-cancel-invitations]').addEventListener('click', () => {
            if (pending) return;
            if (!selection.size) {
                announce(labels.selection_required, true);
                return;
            }
            const items = [...selection.values()];
            showListDialog(dialog, labels, {
                title: labels.bulk_cancel,
                description: labels.cancel_hint,
                items,
                confirm: labels.confirm_operation,
                execute: async accept => {
                    if (pending) return;
                    pending = true;
                    const restore = loadingButton(accept);
                    const payload = new FormData();
                    items.forEach(item => payload.append('ids[]', item.id));
                    try {
                        const result = await sendSettings(bulkCancel, payload);
                        items.forEach(item => selection.delete(item.id));
                        synchronize();
                        dialog.close();
                        announce(result.message);
                        reload();
                    } catch (error) {
                        announce(error.message || labels.failed, true);
                    } finally {
                        restore();
                        pending = false;
                    }
                },
            });
        });
        root.addEventListener('click', async event => {
            const button = event.target.closest('[data-invitation-action]');
            if (!button || pending) return;
            const row = table.row(button.closest('tr')).data();
            if (!row) return;
            const resend = button.dataset.invitationAction === 'resend';
            await showListDialog(dialog, labels, {
                title: labels[button.dataset.invitationAction],
                description: resend ? labels.resend_hint : labels.cancel_hint,
                items: [row.email],
                confirm: labels.confirm_operation,
                execute: async (accept) => {
                    if (pending) return;
                    pending = true;
                    const restore = loadingButton(accept);
                    const payload = new FormData();
                    if (!resend) payload.set('_method', 'DELETE');
                    try {
                        const result = await sendSettings(store + '/' + row.id + (resend ? '/resend' : ''), payload);
                        if (!resend) selection.delete(row.id);
                        synchronize();
                        dialog.close();
                        announce(result.message);
                        reload();
                    } catch (error) {
                        announce(error.message || labels.failed, true);
                    } finally {
                        restore();
                        pending = false;
                    }
                },
            });
        });
    });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
else initialize();
