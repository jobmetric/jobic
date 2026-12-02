const navigation = document.querySelector('[data-rozaneh-navigation]');
const language = document.querySelector('[data-rozaneh-language]');

if (language) {
    document.addEventListener('click', event => {
        if (!language.contains(event.target)) language.open = false;
    });
    language.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !language.open) return;

        language.open = false;
        language.querySelector('summary').focus();
    });
}

if (navigation) {
    const toggle = navigation.querySelector('[data-rozaneh-menu-toggle]');
    const branches = [...navigation.querySelectorAll('[data-rozaneh-menu-branch]')];
    const hover = matchMedia('(hover: hover) and (pointer: fine) and (width > 42rem)');
    const desktop = matchMedia('(width > 42rem)');
    const compactPanel = ['standard', 'tree', 'directory'].includes(navigation.dataset.menuMode);

    function fitPanel(branch) {
        if (!branch.open || !compactPanel || !desktop.matches) return;
        const panel = branch.querySelector(':scope > .site-header-menu__submenu');
        panel.style.removeProperty('--submenu-shift');
        const { left, right } = panel.getBoundingClientRect();
        const edge = document.documentElement.clientWidth - 12;
        const shift = left < 12 ? 12 - left : Math.min(0, edge - right);
        if (shift) panel.style.setProperty('--submenu-shift', `${shift}px`);
    }

    function closeBranches() {
        branches.forEach(branch => { branch.open = false; });
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const opening = toggle.getAttribute('aria-expanded') === 'false';
        toggle.setAttribute('aria-expanded', String(opening));
        if (!opening) closeBranches();
    });

    branches.forEach(branch => {
        branch.addEventListener('toggle', () => {
            if (!branch.open) return;
            branches.filter(other => other !== branch).forEach(other => { other.open = false; });
            fitPanel(branch);
        });
        if (navigation.dataset.menuTrigger === 'hover') {
            let pointerTimer;
            branch.addEventListener('pointerenter', event => {
                if (!hover.matches || event.pointerType !== 'mouse') return;
                clearTimeout(pointerTimer);
                pointerTimer = setTimeout(() => { branch.open = true; }, 100);
            });
            branch.addEventListener('pointerleave', event => {
                if (!hover.matches || event.pointerType !== 'mouse') return;
                clearTimeout(pointerTimer);
                pointerTimer = setTimeout(() => {
                    if (!branch.matches(':focus-within')) branch.open = false;
                }, 180);
            });
            branch.addEventListener('toggle', () => {
                if (!branch.open) clearTimeout(pointerTimer);
            });
        }
    });
    window.addEventListener('resize', () => branches.forEach(fitPanel));

    document.addEventListener('click', event => {
        if (navigation.contains(event.target)) return;
        closeBranches();
        toggle.setAttribute('aria-expanded', 'false');
    });

    navigation.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;

        const branch = event.target.closest('details[open]');
        if (branch) {
            branch.open = false;
            branch.querySelector('summary').focus();
        } else if (toggle.getAttribute('aria-expanded') === 'true') {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }
    });
}
