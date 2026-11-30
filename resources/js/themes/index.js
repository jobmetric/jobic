import '../../css/themes.css';
import { copy, operationError, showDialog } from '../extensions/shared';
import { sendSettings } from '../admin/settings';
import { loadingButton, pageData } from '../common/page';
import { announce } from '../common/toast';

const cards = document.querySelector('[data-theme-cards]');
const searchLoading = document.querySelector('[data-theme-search-loading]');
let searchButton;
let pending = false;

const searchInput = cards?.querySelector('#theme-search[data-theme-search-focus]');
if (searchInput) {
    searchInput.focus({preventScroll: true});
    searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
}

cards?.addEventListener('input', (event) => {
    if (!event.target.matches('#theme-search')) return;
    event.target.form.querySelector('[data-theme-search-clear]').hidden = event.target.value === '';
});

window.addEventListener('pageshow', () => {
    if (!searchLoading) return;
    searchLoading.hidden = true;
    if (searchButton) searchButton.disabled = false;
});

cards?.addEventListener('click', (event) => {
    const clear = event.target.closest('[data-theme-search-clear]');
    if (clear) {
        clear.form.elements.search.value = '';
        clear.hidden = true;
        clear.form.requestSubmit();
        return;
    }

    const button = event.target.closest('[data-theme-details], [data-theme-gallery]');
    if (!button) return;

    const card = button.closest('[data-theme-card]');
    const template = button.hasAttribute('data-theme-gallery') ? '[data-theme-preview]' : '[data-theme-manifest]';
    showDialog({
        title: card.querySelector('h2').textContent,
        description: '',
        content: card.querySelector(template).content.cloneNode(true),
        wide: true,
    });
});

cards?.addEventListener('submit', async (event) => {
    if (event.target.matches('[data-theme-search]')) {
        if (!searchLoading.hidden) {
            event.preventDefault();
            return;
        }
        searchButton = event.submitter || event.target.querySelector('button[type="submit"]');
        searchButton.disabled = true;
        searchLoading.hidden = false;
        return;
    }
    const form = event.target.closest('[data-theme-command]');
    if (!form) return;
    event.preventDefault();
    if (pending) return;

    pending = true;
    const operation = form.dataset.themeCommand;
    const labels = pageData().themeCards;
    try {
        const confirmed = await showDialog({
            title: copy()[operation],
            description: form.hasAttribute('data-theme-no-homepage')
                ? labels.activate_without_homepage
                : operation === 'activate' ? labels.activate_confirm : copy().operation_hint,
            items: [{name: form.dataset.themeName}],
            confirm: copy().confirm_operation,
        });
        if (!confirmed) return;

        const restore = loadingButton(event.submitter || form.querySelector('button'));
        cards.inert = true;
        cards.setAttribute('aria-busy', 'true');
        try {
            const data = new FormData(form);
            data.set('confirm', '1');
            const result = await sendSettings(form.action, data);
            announce(result.message);
            const response = await fetch(location.href, {cache: 'no-store'});
            if (!response.ok) throw new Error(labels.refresh_failed);
            const incoming = new DOMParser().parseFromString(await response.text(), 'text/html')
                .querySelector('[data-theme-cards]');
            if (!incoming) throw new Error(labels.refresh_failed);
            cards.replaceChildren(...incoming.childNodes);
        } finally {
            restore();
            cards.inert = false;
            cards.removeAttribute('aria-busy');
        }
        cards.querySelector('[data-active-theme] a, [data-theme-command] button')?.focus();
    } catch (error) {
        announce(error.message === labels.refresh_failed ? error.message : operationError(error, operation), true);
    } finally {
        pending = false;
    }
});
