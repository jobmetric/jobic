import '../../css/file-manager.css';
import PanelFileManager from '../media/file-manager';
import { iconMarkup } from '../common/icons';
import { announce } from '../common/toast';

const form = document.querySelector('[data-seo-form]');
const dialog = document.querySelector('[data-seo-media-manager]');

if (form && dialog) {
    const manager = new PanelFileManager(dialog.querySelector('[data-file-manager]'), {
        browseUrl: dialog.dataset.browseUrl,
        uploadUrl: dialog.dataset.uploadUrl,
        folderStoreUrl: dialog.dataset.folderUrl,
        itemsUrl: dialog.dataset.itemsUrl,
        pasteUrl: `${dialog.dataset.itemsUrl}/paste`,
        compressUrl: `${dialog.dataset.itemsUrl}/compress`,
        uploadGroups: { image: { extensions: ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'] } },
    });
    const input = form.querySelector('[data-seo-image]');
    const selection = form.querySelector('[data-seo-selection]');
    const fileName = form.querySelector('[data-seo-file-name]');
    const removeButton = form.querySelector('[data-seo-remove-image]');
    const removeValue = form.querySelector('[data-seo-remove-value]');
    const previews = [form.querySelector('[data-seo-uploader-preview]'), form.querySelector('[data-seo-preview-image]')];
    const initial = {
        id: input.value,
        name: fileName.textContent,
        previews: previews.map(preview => preview.cloneNode(true)),
    };
    const toast = document.querySelector('[data-ui-toast]');
    const toastParent = toast?.parentNode;
    const toastNext = toast?.nextSibling;

    manager.toast = (message, type) => announce(message, type === 'error');
    manager.bind();
    manager.setView(manager.view);
    manager.applyDetailsLayout();
    manager.updateUploadCount();

    const renderImage = (src) => previews.forEach(preview => {
        preview.replaceChildren(src
            ? Object.assign(document.createElement('img'), { src, alt: '' })
            : Object.assign(document.createElement('span'), { innerHTML: iconMarkup('upload', 28) }));
    });
    const setSelection = (item) => {
        input.value = item ? String(item.id) : '';
        removeValue.value = '0';
        removeButton.classList.remove('is-active');
        removeButton.querySelector('span').textContent = removeButton.dataset.removeLabel;
        removeButton.disabled = !item && !initial.id;
        selection.hidden = !item;
        if (item) {
            fileName.textContent = item.name || '';
            renderImage(item.thumbnail_url || item.src || item.url);
        } else renderImage(null);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const restoreInitial = () => {
        input.value = initial.id;
        fileName.textContent = initial.name;
        previews.forEach((preview, index) => preview.replaceChildren(...[...initial.previews[index].childNodes].map(node => node.cloneNode(true))));
        selection.hidden = !initial.id;
    };
    const open = () => {
        dialog.showModal();
        if (toast) dialog.append(toast);
        manager.openPicker({
            multiple: false,
            max: 1,
            groups: ['image'],
            selected: [],
            onConfirm(items) {
                if (items[0]) setSelection(items[0]);
            },
        });
    };

    form.querySelector('[data-seo-image-open]').addEventListener('click', open);
    removeButton.addEventListener('click', () => {
        if (input.value && input.value !== initial.id) {
            restoreInitial();
            removeValue.value = '0';
            removeButton.disabled = !initial.id;
            return;
        }
        const removing = removeValue.value !== '1';
        removeValue.value = removing ? '1' : '0';
        removeButton.classList.toggle('is-active', removing);
        removeButton.querySelector('span').textContent = removing ? removeButton.dataset.restoreLabel : removeButton.dataset.removeLabel;
        if (removing) {
            selection.hidden = true;
            renderImage(null);
        } else restoreInitial();
    });
    dialog.querySelectorAll('[data-file-picker-close]').forEach(button => button.addEventListener('click', () => manager.cancelPicker()));
    dialog.addEventListener('close', () => {
        if (toast && toastParent) toastParent.insertBefore(toast, toastNext?.parentNode === toastParent ? toastNext : null);
    });
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        manager.cancelPicker();
    });
    window.addEventListener('cms:presentation-refreshed', async () => {
        manager.updateDirectionLabels();
        if (dialog.open) await manager.load();
    });
}
