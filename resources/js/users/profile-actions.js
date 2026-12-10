import { sendSettings } from '../admin/settings';
import { loadingButton, pageData } from '../common/page';
import { announce } from '../common/toast';
import { copy, showDialog } from './shared';
import { bindHandoffPicker } from './handoff-picker';

export function bindProfileActions() {
    const labels = copy();
    const recoveryLink = document.querySelector('[data-recovery-link]');
    const recovery = pageData().userRecovery;
    let pending = false;

    async function apply(url, values, button, after, form = null) {
        if (pending) return;
        pending = true;
        const restore = loadingButton(button);
        const input = form?.querySelector('[aria-invalid]');
        input?.removeAttribute('aria-invalid');
        input?.removeAttribute('aria-describedby');
        form?.querySelectorAll('[data-error-for]').forEach(node => { node.textContent = ''; });
        try {
            const result = await sendSettings(url, values);
            button.closest('dialog').close();
            after?.(result);
            announce(result.message);
        } catch (error) {
            for (const [name, messages] of Object.entries(error.errors ?? {})) {
                const field = form?.elements.namedItem(name);
                const feedback = form?.querySelector('[data-error-for="' + name + '"]');
                if (!field || !feedback) continue;
                feedback.textContent = messages[0];
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', feedback.id);
                field.focus();
            }
            announce(error.message || labels.failed, true);
        } finally {
            restore();
            pending = false;
        }
    }

    recoveryLink?.addEventListener('click', () => {
        if (pending) return;
        const data = new FormData();
        data.set('operation', 'password_link');
        showDialog({
            title: labels.recovery_link,
            description: labels.recovery_link_confirm,
            confirm: labels.confirm_operation,
            execute: button => apply(recovery.url, data, button),
        });
    });

    bindHandoffPicker(apply);

    const trigger = document.querySelector('[data-recovery-factor]');
    const dialog = document.querySelector('[data-profile-action-dialog="two-factor"]');
    if (!trigger || !dialog || !recovery) return;
    const form = dialog.querySelector('form');
    const password = form.elements.namedItem('current_password');
    trigger.addEventListener('click', () => {
        if (!pending) dialog.showModal();
    });
    dialog.querySelectorAll('[data-profile-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => { password.value = ''; });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const values = new FormData(form);
        password.value = '';
        apply(recovery.url, values, event.submitter, () => { trigger.hidden = true; }, form);
    });
}
