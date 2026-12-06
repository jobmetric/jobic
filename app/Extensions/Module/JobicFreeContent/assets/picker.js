(() => {
    for (const picker of document.querySelectorAll('[data-free-picker]')) {
        const dialog = picker.querySelector('[data-free-dialog]');
        if (!dialog) continue;
        const input = picker.querySelector('input[type="hidden"]');
        const selected = picker.querySelector('[data-free-selected]');
        const remove = picker.querySelector('[data-free-remove]');
        const search = picker.querySelector('[data-free-search]');
        const previous = picker.querySelector('[data-free-previous]');
        const next = picker.querySelector('[data-free-next]');
        const results = picker.querySelector('[data-free-results]');
        const folders = picker.querySelector('[data-free-folders]');
        const status = picker.querySelector('[data-free-status]');
        let parent = 0;
        let page = 1;
        let searchTimer;
        let request;

        function button(label, onClick) {
            const element = document.createElement('button');
            element.type = 'button';
            element.className = 'vuero-button';
            element.textContent = label;
            element.addEventListener('click', onClick);
            return element;
        }

        function choose(id, name) {
            input.value = id;
            selected.textContent = name;
            remove.hidden = String(id) === '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        async function load() {
            request?.abort();
            const controller = new AbortController();
            request = controller;
            previous.disabled = next.disabled = true;
            status.textContent = '';
            results.setAttribute('aria-busy', 'true');
            try {
                const url = new URL(picker.dataset.url);
                url.search = new URLSearchParams({ group: 'image', parent_id: parent, page, search: search.value.trim() });
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error();
                const result = await response.json();
                folders.replaceChildren(...result.breadcrumbs.map(folder => button(folder.name, () => {
                    parent = folder.id;
                    page = 1;
                    search.value = '';
                    load();
                })));
                results.replaceChildren(...result.data.map(item => button(item.name, () => {
                    if (item.is_folder) {
                        parent = item.id;
                        page = 1;
                        search.value = '';
                        load();
                    } else {
                        choose(item.id, item.name);
                        dialog.close();
                    }
                })));
                previous.disabled = result.meta.current_page <= 1;
                next.disabled = result.meta.current_page >= result.meta.last_page;
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = picker.dataset.error;
            } finally {
                if (request === controller) results.removeAttribute('aria-busy');
            }
        }

        picker.querySelector('[data-free-open]').addEventListener('click', () => {
            dialog.showModal();
            load();
        });
        picker.querySelector('[data-free-close]').addEventListener('click', () => dialog.close());
        remove.addEventListener('click', () => choose('', ''));
        previous.addEventListener('click', () => { page -= 1; load(); });
        next.addEventListener('click', () => { page += 1; load(); });
        search.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => { page = 1; load(); }, 200);
        });
        dialog.addEventListener('close', () => { clearTimeout(searchTimer); request?.abort(); });
    }
})();
