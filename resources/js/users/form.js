import { toolbar, copy, showDialog } from './shared';
import { loadingButton, pageData } from '../common/page';
import { sendSettings } from '../admin/settings';
import { announce } from '../common/toast';
import { guardUnsaved } from '../common/unsaved';
import { bindHistory } from './history';
import { bindSessions } from './sessions';
import { bindProfileActions } from './profile-actions';
import '../../css/user-profile.css';
import '../../css/roles.css';
toolbar('form');
const form = document.querySelector('[data-user-form]');
form.noValidate = true;
const historyPanel = bindHistory(form);
const loadSessions = bindSessions(form);
if (form.hasAttribute('data-readonly')) bindProfileActions();
const guard = guardUnsaved(form, () => showDialog({title: copy().unsaved_title, description: copy().unsaved_body, confirm: copy().leave}));
const inline = form.hasAttribute('data-inline-user-edit');
const editFields = [...form.querySelectorAll('[data-inline-user-fields]')];
const editPassword = form.querySelector('[data-edit-user-password]');
const profileToolbar = form.querySelector('[data-crud-toolbar]');

function clearErrors() {
    form.querySelectorAll('[data-error-for]').forEach(node => { node.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach(node => {
        node.removeAttribute('aria-invalid');
        node.removeAttribute('aria-describedby');
    });
}

function clearPasswords() {
    form.querySelectorAll('[name=password],[name=password_confirmation]').forEach(field => {
        field.value = '';
        field.type = 'password';
        field.dispatchEvent(new Event('input', { bubbles: true }));
    });
    form.querySelectorAll('[data-password-toggle]').forEach(button => button.setAttribute('aria-pressed', 'false'));
}

function setInlineEditing(editing, tab) {
    form.toggleAttribute('data-readonly', !editing);
    for (const fields of editFields) {
        fields.disabled = !editing;
        fields.hidden = !editing;
    }
    form.querySelector('[data-profile-summary]').hidden = editing;
    form.querySelector('[data-inline-edit-hint]').hidden = !editing;
    editPassword.hidden = editing;
    form.querySelector('[data-user-password-description]').textContent = copy()[editing ? 'password_change_hint' : 'password_inline_hint'];
    profileToolbar.closest('header').querySelector('h1').textContent = copy()[editing ? 'edit_title' : 'view_title'];
    guard.saved(guard.snapshot());
    toolbar('form');
    if (tab !== undefined) form.querySelector('[data-user-tab="' + tab + '"]').click();
}

function updateProfileSummary(data) {
    form.querySelector('[data-summary-name]').textContent = data.name;
    form.querySelector('[data-summary-email]').textContent = data.email;
    const status = form.querySelector('[data-summary-status]');
    status.textContent = copy()[data.status ? 'active' : 'inactive'];
    status.classList.toggle('is-active', data.status);
    const roles = form.querySelector('[data-summary-roles]');
    roles.replaceChildren();
    const roleOptions = [...form.querySelector('#user-roles').selectedOptions];
    for (const role of roleOptions) {
        const label = document.createElement('span');
        label.className = 'crud-status';
        label.textContent = role.textContent.trim();
        roles.append(label);
    }
    if (!roleOptions.length) roles.textContent = copy().no_roles_assigned;
}

function saveInlineDefaults(data) {
    const name = form.elements.namedItem('name');
    const email = form.elements.namedItem('email');
    const status = form.querySelector('#user-status');
    name.defaultValue = name.value = data.name;
    email.defaultValue = email.value = data.email;
    status.defaultChecked = status.checked = data.status;
    for (const role of form.querySelector('#user-roles').options) role.defaultSelected = role.selected;
    form.querySelector('[name=_version]').defaultValue = data.version;
}

async function refreshProfilePanels(url) {
    try {
        const response = await fetch(url, { headers: { Accept: 'text/html' } });
        if (!response.ok) return;
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
        for (const selector of ['[data-user-profile-activity]', '#user-panel-3']) {
            const current = form.querySelector(selector);
            const replacement = fresh.querySelector(selector);
            if (current && replacement) current.replaceChildren(...replacement.childNodes);
        }
    } catch {
        // The saved fields and record version are already current.
    }
}
document.querySelectorAll('[data-user-tab]').forEach(tab => tab.addEventListener('click', () => {
    document.querySelectorAll('[data-user-tab]').forEach(item => item.setAttribute('aria-selected', String(item === tab)));
    document.querySelectorAll('[data-user-panel]').forEach(panel => { panel.hidden = panel.dataset.userPanel !== tab.dataset.userTab; });
    if (tab.dataset.userTab === '1') loadSessions?.();
}));
if (window.location.hash === '#user-panel-1') {
    form.querySelector('[data-user-tab="1"]')?.click();
}
if (inline) {
    profileToolbar.addEventListener('click', async event => {
        const action = event.target.closest('[data-crud-action]')?.dataset.crudAction;
        if (form.dataset.saving) return;
        if (action === 'edit-inline') setInlineEditing(true, 0);
        if (action !== 'discard-inline') return;
        if (guard.dirty() && !await showDialog({title: copy().unsaved_title, description: copy().unsaved_body, confirm: copy().leave})) return;
        form.reset();
        clearPasswords();
        window.jQuery?.(form.querySelector('#user-roles')).trigger('change.select2');
        clearErrors();
        setInlineEditing(false);
    });
    editPassword.addEventListener('click', () => {
        if (form.dataset.saving) return;
        setInlineEditing(true, 1);
        form.querySelector('#user-password').focus();
    });
    const address = new URL(window.location.href);
    if (address.searchParams.get('edit') === '1') {
        setInlineEditing(true, address.hash === '#user-panel-1' ? 1 : 0);
        address.searchParams.delete('edit');
        history.replaceState(history.state, '', address);
    }
}
form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (form.dataset.saving || form.hasAttribute('data-readonly')) return;
    const intent = event.submitter?.value || 'save';
    const data = new FormData(form);
    clearErrors();
    const buttons = [...form.querySelectorAll('button[type=submit]')];
    form.querySelectorAll('.crud-dropdown').forEach(menu => { menu.open = false; });
    form.querySelector('.crud-split-save')?.setAttribute('inert', '');
    editFields.forEach(fields => { fields.inert = true; });
    const restore = buttons.map(loadingButton);
    form.dataset.saving = 'true'; form.setAttribute('aria-busy', 'true');
    try {
        const result = await sendSettings(form.action, data);
        let version = form.querySelector('[name=_version]');
        if (!version) { version = document.createElement('input'); version.type = 'hidden'; version.name = '_version'; form.append(version); }
        version.value = result.data.version;
        form.action = result.data.save_url;
        if (!form.querySelector('[name=_method]')) { const method = document.createElement('input'); method.type = 'hidden'; method.name = '_method'; method.value = 'PUT'; form.append(method); }
        if (!inline) {
            history.replaceState({}, '', result.data.view_url);
            form.querySelector('h1').textContent = copy().edit_title;
        }
        clearPasswords();
        if (inline) {
            saveInlineDefaults(result.data);
            updateProfileSummary(result.data);
            setInlineEditing(false);
            if (intent === 'save') await refreshProfilePanels(result.data.view_url);
        } else {
            guard.saved(guard.snapshot());
        }
        historyPanel.refresh();
        announce(result.message);
        if (intent !== 'save') guard.leave();
        if (intent === 'close') location.assign(pageData().userRoutes.index);
        else if (intent === 'new') location.assign(`${pageData().userRoutes.index}/create`);
    } catch (error) {
        Object.entries(error.errors || {}).forEach(([name, messages]) => {
            const field = form.elements.namedItem(name);
            const message = form.querySelector(`[data-error-for="${CSS.escape(name)}"]`);
            if (field && message) { message.textContent = [].concat(messages).join(' '); field.setAttribute('aria-invalid', 'true'); field.setAttribute('aria-describedby', message.id); }
        });
        const errors = Object.keys(error.errors || {});
        if (errors.length) document.querySelector('[data-user-tab="' + (errors.some(name => ['password', 'password_confirmation'].includes(name)) ? '1' : '0') + '"]')?.click();
        form.querySelector('[aria-invalid=true]')?.focus();
        announce(error.status ? error.message : copy().failed, true);
    } finally { restore.forEach(fn => fn()); editFields.forEach(fields => { fields.inert = false; }); form.querySelector('.crud-split-save')?.removeAttribute('inert'); delete form.dataset.saving; form.removeAttribute('aria-busy'); }
});
// Shared AJAX locale changes preserve the form and refresh page-local actions.
window.addEventListener('cms:presentation-refreshed', () => toolbar('form'));
