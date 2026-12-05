import '../../css/icon-picker.css';

const catalogs = new Map();
const pickers = new WeakMap();
const pageSize = 96;
const svgNS = 'http://www.w3.org/2000/svg';

function glyph(picker, name, size, color = '') {
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', size);
    svg.setAttribute('height', size);
    svg.setAttribute('aria-hidden', 'true');
    if (color) svg.style.color = color;
    const use = document.createElementNS(svgNS, 'use');
    use.setAttribute('href', `${picker.dataset.iconSprite}#${name}`);
    svg.append(use);
    return svg;
}

const labelFor = name => name.replace(/^(lucide-|tabler-filled-)/, '');

function updateDraft(picker, state) {
    const { dialog, selected, color } = state;
    dialog.querySelector('[data-icon-picker-draft]').replaceChildren(glyph(picker, selected || 'search', 28, color));
    dialog.querySelector('[data-icon-picker-apply]').disabled = !selected;
    dialog.querySelector('[data-icon-picker-reset-color]').disabled = !color;
    dialog.querySelectorAll('[data-icon-picker-option]').forEach(button => {
        button.setAttribute('aria-pressed', String(button.dataset.iconPickerOption === selected));
    });
}

function applySelection(picker, state, name, color = '') {
    const value = name && color ? `${name}:${color}` : name;
    if (state.input.value !== value) {
        state.input.value = value;
        picker.querySelector('[data-icon-picker-symbol]').replaceChildren(glyph(picker, name || 'search', 20, color));
        picker.querySelector('[data-icon-picker-label]').textContent = labelFor(name) || state.dialog.querySelector('h2').textContent.trim();
        state.input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    state.dialog.close();
}

function render(picker, state) {
    const { dialog, catalog, category, limit, labels, selected } = state;
    if (!catalog) return;
    const grid = dialog.querySelector('[data-icon-picker-grid]');
    const tokens = state.search.value.trim().toLowerCase().split(/[\s-]+/).filter(Boolean);
    const fragment = document.createDocumentFragment();
    let matching = 0;
    let shown = 0;
    const groups = Object.entries(catalog)
        .filter(([key]) => category === 'all' || key === category)
        .map(([key, entries]) => [key, entries.filter(([name, keywords]) => tokens.every(term => `${name} ${keywords}`.includes(term)))])
        .filter(([, entries]) => entries.length);
    const perGroup = Math.ceil(limit / Math.max(1, groups.length));
    for (const [key, matches] of groups) {
        const visible = matches.slice(0, perGroup);
        matching += matches.length;
        shown += visible.length;

        const section = document.createElement('section');
        const heading = document.createElement('h3');
        heading.textContent = labels.get(key);
        const group = document.createElement('div');
        group.className = 'cms-icon-picker__grid';
        for (const [name] of visible) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.iconPickerOption = name;
            button.setAttribute('aria-pressed', String(name === selected));
            const label = document.createElement('span');
            label.textContent = labelFor(name);
            label.dir = 'ltr';
            button.append(glyph(picker, name, 32), label);
            group.append(button);
        }
        section.append(heading, group);
        fragment.append(section);
    }
    grid.replaceChildren(fragment);
    dialog.querySelector('[data-icon-picker-empty]').hidden = matching !== 0;
    dialog.querySelector('[data-icon-picker-more]').hidden = matching <= shown;
}

async function open(picker) {
    const dialog = picker.querySelector('[data-icon-picker-dialog]');
    if (dialog.open) return;
    const search = dialog.querySelector('[data-icon-picker-search]');
    const controls = [...dialog.querySelectorAll('[data-icon-picker-group]')];
    const input = picker.querySelector('[data-icon-picker-value]');
    const [selected, color = ''] = input.value.split(':');
    const state = {
        dialog, search, input, selected, color, category: 'all', limit: pageSize,
        labels: new Map(controls.map(control => [control.dataset.iconPickerGroup, control.textContent.trim()])),
    };
    pickers.set(picker, state);
    search.value = '';
    controls.forEach(control => control.setAttribute('aria-pressed', String(control.dataset.iconPickerGroup === 'all')));
    dialog.querySelector('[data-icon-picker-color]').value = color || '#2563eb';
    updateDraft(picker, state);
    dialog.showModal();
    search.focus();

    const url = picker.dataset.iconCatalog;
    if (!catalogs.has(url)) {
        catalogs.set(url, fetch(url).then(response => {
            if (!response.ok) throw new Error('Icon catalog unavailable');
            return response.json();
        }).catch(error => {
            catalogs.delete(url);
            throw error;
        }));
    }
    const results = dialog.querySelector('[data-icon-picker-results]');
    const loading = dialog.querySelector('[data-icon-picker-loading]');
    const error = dialog.querySelector('[data-icon-picker-error]');
    results.setAttribute('aria-busy', 'true');
    loading.hidden = false;
    error.hidden = true;
    try {
        state.catalog = await catalogs.get(url);
        if (pickers.get(picker) === state) render(picker, state);
    } catch {
        if (pickers.get(picker) === state) error.hidden = false;
    } finally {
        if (pickers.get(picker) === state) {
            results.setAttribute('aria-busy', 'false');
            loading.hidden = true;
        }
    }
}

document.addEventListener('click', event => {
    const control = event.target.closest('button');
    const picker = control?.closest('[data-icon-picker]');
    if (!picker) return;
    if (control.matches('[data-icon-picker-open]')) {
        open(picker);
        return;
    }
    const state = pickers.get(picker);
    if (!state) return;
    const { dialog } = state;
    if (control.matches('[data-icon-picker-group]')) {
        state.category = control.dataset.iconPickerGroup;
        state.limit = pageSize;
        dialog.querySelector('[data-icon-picker-results]').scrollTop = 0;
        dialog.querySelectorAll('[data-icon-picker-group]').forEach(button => button.setAttribute('aria-pressed', String(button === control)));
        render(picker, state);
    } else if (control.matches('[data-icon-picker-more]')) {
        state.limit += pageSize;
        render(picker, state);
    } else if (control.matches('[data-icon-picker-option]')) {
        state.selected = control.dataset.iconPickerOption;
        updateDraft(picker, state);
    } else if (control.matches('[data-icon-picker-reset-color]')) {
        state.color = '';
        updateDraft(picker, state);
    } else if (control.matches('[data-icon-picker-apply]')) {
        applySelection(picker, state, state.selected, state.color);
    } else if (control.matches('[data-icon-picker-remove]')) {
        applySelection(picker, state, '');
    } else if (control.matches('[data-icon-picker-close]')) {
        dialog.close();
    }
});

document.addEventListener('input', event => {
    if (event.target.matches('[data-icon-picker-color]')) {
        const picker = event.target.closest('[data-icon-picker]');
        const state = pickers.get(picker);
        if (state) {
            state.color = event.target.value;
            updateDraft(picker, state);
        }
        return;
    }
    if (!event.target.matches('[data-icon-picker-search]')) return;
    const picker = event.target.closest('[data-icon-picker]');
    const state = pickers.get(picker);
    if (!state) return;
    state.limit = pageSize;
    state.dialog.querySelector('[data-icon-picker-results]').scrollTop = 0;
    render(picker, state);
});

document.addEventListener('keydown', event => {
    if (event.key === 'Enter' && event.target.matches('[data-icon-picker-search]')) event.preventDefault();
});
