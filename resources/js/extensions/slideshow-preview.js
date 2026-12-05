import { sendSettings } from '../admin/settings';

const sizes = { desktop: [920, 510], mobile: [390, 570] };

export function bindSlideshowPreview(form, getData) {
    const dialog = form.querySelector('[data-slideshow-preview]');
    if (!dialog) return;

    const opener = form.querySelector('[data-slideshow-preview-open]');
    const devices = [...dialog.querySelectorAll('[data-preview-device]')];
    const frame = dialog.querySelector('iframe');
    const frameArea = dialog.querySelector('[data-preview-frame-area]');
    const deviceFrame = dialog.querySelector('[data-preview-frame]');
    const viewport = dialog.querySelector('[data-preview-viewport]');
    const loading = dialog.querySelector('[data-preview-loading]');
    const errorStatus = dialog.querySelector('[data-preview-error]');
    const header = dialog.querySelector('header');
    const body = dialog.querySelector('.crud-dialog-body');
    const deviceList = dialog.querySelector('.slideshow-preview-dialog__devices');
    const layout = dialog.querySelector('[data-preview-layout]');
    const savedLayout = form.querySelector('[data-plugin-fields] select[name="layout"]');
    const layoutField = layout?.closest('.crud-field');
    let activeDevice = devices[0];
    let pending = false;
    let requestId = 0;
    let measuredHeight;

    const fitFrame = () => {
        if (!dialog.open || deviceFrame.hidden) return;
        const [width, defaultHeight] = sizes[frame.dataset.previewDevice];
        const height = measuredHeight ?? defaultHeight;
        const layout = getComputedStyle(body);
        const limit = parseFloat(getComputedStyle(dialog).maxHeight);
        const available = limit - header.offsetHeight - deviceList.offsetHeight - (layoutField?.offsetHeight || 0) - errorStatus.offsetHeight
            - parseFloat(layout.paddingTop) - parseFloat(layout.paddingBottom) - parseFloat(layout.rowGap) * 2 - 4;
        const scale = Math.min(1, frameArea.clientWidth / width, Math.max(1, available) / height);
        deviceFrame.style.setProperty('--preview-width', `${width}px`);
        deviceFrame.style.setProperty('--preview-height', `${height}px`);
        deviceFrame.style.setProperty('--preview-scale', String(scale));
    };
    new ResizeObserver(fitFrame).observe(frameArea);
    window.addEventListener('resize', fitFrame);
    window.addEventListener('message', event => {
        const { data } = event;
        if (event.source !== frame.contentWindow || data?.type !== 'jobic:slideshow-preview:size'
            || data.device !== frame.dataset.previewDevice || !Number.isFinite(data.height) || data.height < 1) return;

        if (layout) return;
        measuredHeight = data.height;
        fitFrame();
    });

    const setBusy = busy => {
        pending = busy;
        loading.hidden = !busy;
        viewport.setAttribute('aria-busy', String(busy));
        devices.forEach(control => { control.disabled = busy; });
    };

    const show = async button => {
        if (pending && !layout) return;
        const request = ++requestId;
        activeDevice = button;
        setBusy(true);
        const device = button.dataset.previewDevice;
        const data = getData();
        data.set('device', device);
        errorStatus.textContent = '';
        try {
            const result = await sendSettings(dialog.dataset.previewUrl, data);
            if (!dialog.open || request !== requestId) return;
            frame.dataset.previewDevice = device;
            measuredHeight = undefined;
            frame.srcdoc = result.data.html;
            deviceFrame.hidden = false;
            frame.hidden = false;
            fitFrame();
            devices.forEach(control => control.setAttribute('aria-pressed', String(button === control)));
        } catch (error) {
            if (dialog.open && request === requestId) errorStatus.textContent = error.message;
        } finally {
            if (request === requestId) setBusy(false);
        }
    };

    opener.addEventListener('click', () => {
        dialog.showModal();
        if (layout && savedLayout) {
            layout.replaceChildren(...[...savedLayout.options].filter(option => option.value).map(option => option.cloneNode(true)));
            layout.value = savedLayout.value || 'grid';
            window.jQuery?.(layout).trigger('change.select2');
        }
        show(devices[0]);
    });
    layout?.addEventListener('change', () => {
        if (!savedLayout || !layout.value || layout.value === savedLayout.value) return;
        savedLayout.value = layout.value;
        savedLayout.dispatchEvent(new Event('change', { bubbles: true }));
        window.jQuery?.(savedLayout).trigger('change.select2');
        show(activeDevice);
    });
    devices.forEach(button => button.addEventListener('click', () => show(button)));
    dialog.querySelector('[data-slideshow-preview-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        requestId += 1;
        setBusy(false);
        deviceFrame.hidden = true;
        frame.hidden = true;
        frame.removeAttribute('srcdoc');
        devices.forEach(button => button.setAttribute('aria-pressed', 'false'));
        opener.focus();
    });
}
