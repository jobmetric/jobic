import { showListDialog } from '../common/list-dialog';
import { pageData } from '../common/page';
import { iconMarkup } from '../common/icons';
import '../../css/crud.css';
import '../../css/crud-fields.css';
export const copy = () => pageData().users;
export function escape(value) {
    const span = document.createElement('span');
    span.textContent = String(value ?? '');
    return span.innerHTML;
}
export function icon(name) {
    return iconMarkup(name, 18);
}
function button(key, type = 'button') {
    const node = document.createElement('button');
    node.type = type;
    node.dataset.crudAction = key;
    node.textContent = copy()[key];
    if (type === 'submit') { node.name = 'intent'; node.value = key; }
    return node;
}
function dropdown(label, items, submit = false) {
    const details = document.createElement('details');
    details.className = 'crud-dropdown';
    const toggle = document.createElement('summary');
    toggle.className = 'vuero-button';
    toggle.setAttribute('aria-label', copy()[label]);
    toggle.innerHTML = `${submit ? '' : escape(copy()[label])}${icon('chevron-down')}`;
    const menu = document.createElement('div');
    menu.className = 'crud-dropdown__menu';
    items.forEach(key => menu.append(button(key, submit ? 'submit' : 'button')));
    details.append(toggle, menu);
    return details;
}
export function toolbar(kind) {
    const root = document.querySelector('[data-crud-toolbar]');
    root.replaceChildren();
    const routes = pageData().userRoutes;
    if (kind === 'list') {
        if (pageData().userAccess?.manage) {
            const add = document.createElement('a');
            add.href = `${routes.index}/create`;
            add.className = 'vuero-button is-primary';
            add.dataset.crudAction = 'create';
            add.innerHTML = `${icon('plus')}${escape(copy().create)}`;
            root.append(add);
        }
        root.append(dropdown('actions', pageData().userAccess?.manage ? pageData().userToolbar.list : ['help']));
        return;
    }
    const form = document.querySelector('[data-user-form]');
    const viewing = form.hasAttribute('data-readonly');
    const discard = !viewing && form.hasAttribute('data-inline-user-edit');
    const cancel = document.createElement(discard ? 'button' : 'a');
    if (discard) cancel.type = 'button';
    else cancel.href = routes.index;
    cancel.className = 'vuero-button crud-cancel';
    cancel.dataset.crudAction = discard ? 'discard-inline' : 'cancel';
    cancel.textContent = viewing ? copy().back_to_users : copy().cancel;
    root.append(cancel);
    if (viewing) {
        if (!form.hasAttribute('data-inline-user-edit') || !pageData().userAccess?.manage) return;
        const edit = document.createElement('button');
        edit.type = 'button';
        edit.className = 'vuero-button is-primary';
        edit.dataset.crudAction = 'edit-inline';
        edit.innerHTML = `${icon('edit')}${escape(copy().edit)}`;
        root.append(edit);
        return;
    }
    const group = document.createElement('div');
    group.className = 'crud-split-save';
    const save = button('save', 'submit');
    save.className = 'vuero-button is-primary';
    group.append(save, dropdown('save_options', pageData().userToolbar.form, true));
    root.append(group);
}
// Native details remain toggleable, and all menus close on outside click or Escape.
document.addEventListener('click', event => {
    document.querySelectorAll('.crud-dropdown[open]').forEach(menu => {
        if (!menu.contains(event.target) || event.target.closest('button,a')) menu.open = false;
    });
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.crud-dropdown[open]').forEach(menu => { menu.open = false; menu.querySelector('summary').focus(); });
});
export function showDialog({ accordion = false, ...options }) {
    return showListDialog(document.querySelector('[data-crud-dialog]'), copy(), {
        ...options,
        sections: accordion ? Object.values(pageData().crudHelp) : [],
    });
}
