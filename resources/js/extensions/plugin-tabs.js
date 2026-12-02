export function bindPluginTabs(form) {
    const tabList = form.querySelector('[data-plugin-tablist]');
    if (!tabList) return null;

    const tabs = [...tabList.querySelectorAll('[role="tab"]')];
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    const select = (index, focus = false) => {
        tabs.forEach((tab, position) => {
            const selected = position === index;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[position].hidden = !selected;
        });
        if (focus) tabs[index].focus();
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(index));
        tab.addEventListener('keydown', event => {
            const rtl = getComputedStyle(tab).direction === 'rtl';
            const step = event.key === 'ArrowRight' ? (rtl ? -1 : 1) : event.key === 'ArrowLeft' ? (rtl ? 1 : -1) : 0;
            if (!step && !['Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const target = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + step + tabs.length) % tabs.length;
            select(target, true);
        });
    });
    select(0);
    tabList.hidden = false;

    return {
        reveal(field) {
            const index = panels.indexOf(field?.closest('[data-plugin-tabpanel]'));
            if (index !== -1) select(index);
        },
    };
}
