import { loadingButton } from '../common/page';

for (const account of document.querySelectorAll('[data-site-dropdown]')) {
    document.addEventListener('click', (event) => {
        if (account.open && !account.contains(event.target)) {
            account.open = false;
        }
    });
    account.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && account.open) {
            event.preventDefault();
            account.open = false;
            account.querySelector('summary').focus();
        }
    });

    let restore;
    account.addEventListener('submit', (event) => {
        if (restore) {
            event.preventDefault();
            return;
        }
        const button = event.submitter ?? event.target.querySelector('button[type="submit"]');
        restore = loadingButton(button);
    });
    window.addEventListener('pageshow', () => {
        restore?.();
        restore = undefined;
    });
}
