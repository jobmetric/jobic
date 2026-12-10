import { loadingButton, pageData } from '../common/page';
import { sendSettings } from '../admin/settings';
import { announce } from '../common/toast';
import { copy, showDialog } from './shared';
import '../../css/user-sessions.css';

export function bindSessions(form) {
    const root = form.querySelector('[data-user-sessions]');
    if (!root) return;
    const { url, enableUrl, labels } = pageData().userSessions;
    const table = root.querySelector('[data-sessions-table]');
    const scroll = root.querySelector('[data-sessions-scroll]');
    const body = table.querySelector('tbody');
    const empty = table.querySelector('[data-table-empty]');
    const busy = table.querySelector('[data-table-loading]');
    const all = root.querySelector('[data-sessions-revoke-all]');
    const enable = root.querySelector('[data-sessions-enable]');
    const status = root.querySelector('[data-sessions-status]');
    const notice = root.querySelector('[data-sessions-notice]');
    let pending = false;
    let loaded = false;

    function showNotice(message = '') {
        status.textContent = message;
        notice.hidden = !message;
    }

    async function load() {
        if (pending) return;
        pending = true;
        busy.hidden = false;
        table.hidden = false;
        showNotice();
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message);
            const { supported, items } = result.data;
            table.hidden = !supported;
            if (enable) enable.hidden = supported;
            if (!supported) showNotice(result.message);
            body.replaceChildren(...items.map(item => {
                const row = document.createElement('tr');
                row.insertCell().textContent = item.device || '—';
                const address = document.createElement('bdi');
                address.dir = 'ltr';
                address.textContent = item.address || '—';
                row.insertCell().append(address);
                row.insertCell().textContent = item.date || '—';
                if (all) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'vuero-button';
                    button.textContent = labels.sessions_revoke;
                    button.addEventListener('click', () => revoke(button, item));
                    row.insertCell().append(button);
                }
                return row;
            }));
            empty.hidden = items.length > 0;
            scroll.hidden = items.length === 0;
            if (all) all.hidden = items.length === 0;
            loaded = true;
        } catch (error) {
            showNotice(error.message || copy().failed);
            table.hidden = true;
            if (all) all.hidden = true;
            if (enable) enable.hidden = true;
        } finally {
            pending = false;
            busy.hidden = true;
        }
    }

    async function revoke(button, item) {
        if (pending) return;
        const title = item ? labels.sessions_revoke : labels.sessions_revoke_all;
        const confirmed = await showDialog({
            title, description: labels.sessions_confirm,
            items: item ? [item.device || item.date] : [],
            confirm: copy().confirm_operation,
        });
        if (!confirmed || pending) return;
        pending = true;
        const restore = loadingButton(button);
        const values = new FormData();
        values.set('_method', 'DELETE');
        values.set('scope', item ? 'one' : 'all');
        if (item) values.set('reference', item.reference);
        try {
            const result = await sendSettings(url, values);
            announce(result.message);
        } catch (error) {
            announce(error.message || copy().failed, true);
        } finally {
            restore();
            pending = false;
        }
        await load();
    }

    root.querySelector('[data-sessions-refresh]').addEventListener('click', load);
    all?.addEventListener('click', () => revoke(all));
    enable?.addEventListener('click', () => {
        if (pending || !enableUrl) return;
        const warning = labels.storage;
        showDialog({
            title: warning.title,
            description: warning.intro,
            items: warning.effects,
            confirm: warning.confirm,
            execute: async button => {
                if (pending) return;
                pending = true;
                const restore = loadingButton(button);
                const values = new FormData();
                values.set('confirmed', '1');
                try {
                    const result = await sendSettings(enableUrl, values);
                    button.closest('dialog').close();
                    showNotice(result.message);
                    enable.hidden = true;
                    announce(result.message);
                } catch (error) {
                    announce(error.message || copy().failed, true);
                } finally {
                    restore();
                    pending = false;
                }
            },
        });
    });
    return () => { if (!loaded) load(); };
}
