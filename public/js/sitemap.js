document.querySelectorAll('[data-sitemap]').forEach((sitemap) => {
    const search = sitemap.querySelector('[data-sitemap-search]');
    const rows = [...sitemap.querySelectorAll('[data-sitemap-row]')];
    const groups = sitemap.querySelectorAll('[data-sitemap-group]');
    const empty = sitemap.querySelector('[data-sitemap-empty]');

    if (document.activeElement === document.body) {
        search.focus({ preventScroll: true });
    }

    search.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        let matches = 0;

        rows.forEach((row) => {
            row.hidden = !row.textContent.toLowerCase().includes(query);
            if (!row.hidden) matches++;
        });
        groups.forEach((group) => {
            group.hidden = !group.querySelector('[data-sitemap-row]:not([hidden])');
        });
        empty.hidden = matches !== 0;
    });
});
