import { iconMarkup } from './icons';

export function showListDialog(dialog, labels, {
    title, description, items = [], confirm = null, remove = null, sections = [], execute = null,
}) {
    const format = new Intl.NumberFormat(document.documentElement.lang);
    const heading = dialog.querySelector('[data-dialog-title]');
    const body = dialog.querySelector('[data-dialog-body]');
    heading.textContent = title;
    body.replaceChildren();
    const intro = document.createElement('p'); intro.textContent = description; body.append(intro);
    items.forEach((item, index) => {
        if (sections.length) {
            const section = document.createElement('details'); section.className = 'crud-help-section';
            const title = document.createElement('summary'); title.textContent = sections[index];
            const content = document.createElement('p'); content.textContent = item;
            section.append(title, content); section.open = index === 0; body.append(section); return;
        }
        const row = document.createElement('div'); row.className = 'crud-dialog-item';
        const label = document.createElement('span'); label.textContent = item.name ?? item; row.append(label);
        if (remove) {
            const control = document.createElement('button'); control.type = 'button'; control.className = 'crud-icon-button';
            control.setAttribute('aria-label', labels.unselect); control.innerHTML = iconMarkup('x', 18);
            control.onclick = () => {
                remove(item.id);
                row.remove();
                const count = body.querySelectorAll('.crud-dialog-item').length;
                heading.textContent = labels.selected.replace(':count', format.format(count));
                if (count === 0) dialog.close();
            }; row.append(control);
        }
        body.append(row);
    });
    const accept = dialog.querySelector('[data-dialog-confirm]');
    accept.hidden = !confirm; accept.textContent = confirm || '';
    dialog.querySelector('[data-dialog-cancel]').textContent = confirm ? labels.cancel : labels.dismiss;
    dialog.querySelector('[data-dialog-close]').setAttribute('aria-label', labels.dismiss);
    return new Promise(resolve => {
        let accepted = false;
        accept.onclick = () => {
            if (execute) {
                execute(accept, body);
                return;
            }
            accepted = true;
            dialog.close();
        };
        dialog.querySelectorAll('[data-dialog-close],[data-dialog-cancel]').forEach(node => { node.onclick = () => dialog.close(); });
        dialog.addEventListener('close', () => resolve(accepted), {once: true});
        dialog.showModal();
    });
}
