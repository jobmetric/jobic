import { toolbar, copy, showDialog, failureMessage } from "./shared";
import { loadingButton, pageData } from "../common/page";
import { sendSettings } from "../admin/settings";
import { announce } from "../common/toast";
import { guardUnsaved } from "../common/unsaved";
import { bindHistory } from "./history";
import { bindMediaManager } from "./media-manager";
toolbar("form");
const form = document.querySelector("[data-taxonomy-form]");
form.noValidate = true;
const seoTabs = Array.from(form.querySelectorAll('[data-taxonomy-form-tab]'));
const activateSeoTab = (tab, focus = false) => {
    seoTabs.forEach((item) => {
        const active = item === tab;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', String(active));
        item.tabIndex = active ? 0 : -1;
        const panel = form.querySelector(`#${CSS.escape(item.getAttribute('aria-controls'))}`);
        if (panel) panel.hidden = !active;
    });
    if (focus) tab.focus();
};
seoTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => activateSeoTab(tab));
    tab.addEventListener('keydown', (event) => {
        const rtl = getComputedStyle(tab.parentElement).direction === 'rtl';
        let next = null;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = seoTabs.length - 1;
        if (event.key === 'ArrowRight') next = (index + (rtl ? -1 : 1) + seoTabs.length) % seoTabs.length;
        if (event.key === 'ArrowLeft') next = (index + (rtl ? 1 : -1) + seoTabs.length) % seoTabs.length;
        if (next === null) return;
        event.preventDefault();
        activateSeoTab(seoTabs[next], true);
    });
});
const guard = guardUnsaved(form, () =>
    showDialog({
        title: copy().unsaved_title,
        description: copy().unsaved_body,
        confirm: copy().leave,
    }),
);
function bindEditLock(editLockToken) {
    let lost = false;
    const lockPayload = () => {
        const data = new FormData();
        data.set("_edit_lock", editLockToken.value);
        return data;
    };
    const renew = async () => {
        try {
            await sendSettings(form.dataset.editLockRenewUrl, lockPayload());
            lost = false;
        } catch (error) {
            if (error.status !== 423) return;
            if (!lost) announce(copy().edit_lock_lost, true);
            lost = true;
            form.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = true; });
        }
    };
    const timer = window.setInterval(renew, 60_000);
    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) renew();
    });
    window.addEventListener("pagehide", () => {
        window.clearInterval(timer);
        const data = new URLSearchParams();
        data.set("_token", document.querySelector('meta[name="csrf-token"]')?.content || "");
        data.set("_edit_lock", editLockToken.value);
        navigator.sendBeacon(form.dataset.editLockReleaseUrl, data);
    }, { once: true });
}
const editLockToken = form.elements.namedItem("_edit_lock");
if (editLockToken) bindEditLock(editLockToken);
const historyPanel = bindHistory(form);
bindMediaManager(form);
const linkBox = form.querySelector('[data-menu-link]');
if (linkBox) {
    let generation = 0;
    const driver = linkBox.querySelector('[data-menu-link-driver]');
    let renderedDriver = driver.value;
    let fieldsPending = false;
    form.addEventListener("submit", (event) => {
        if (!fieldsPending) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    });
    linkBox.querySelector('[data-menu-link-driver]').addEventListener('change', async (event) => {
        const selected = event.target.value;
        if (!fieldsPending && selected === renderedDriver) return;
        const request = ++generation;
        fieldsPending = true;
        const fields = linkBox.querySelector('[data-menu-link-fields]');
        const loading = linkBox.querySelector('[data-menu-link-loading]');
        loading.hidden = false;
        fields.setAttribute('aria-busy', 'true');
        fields.setAttribute('inert', '');
        try {
            const url = linkBox.dataset.fieldsUrl.replace('__DRIVER__', encodeURIComponent(event.target.value));
            const response = await fetch(url, {headers: {Accept: 'text/html'}});
            if (!response.ok) throw Object.assign(new Error(), { status: response.status });
            const html = await response.text();
            if (request !== generation) return;
            fields.querySelectorAll("select.select2-hidden-accessible").forEach((select) => {
                window.jQuery(select).off(".cms").select2("destroy");
            });
            fields.innerHTML = html;
            renderedDriver = selected;
        } catch (error) {
            if (request !== generation) return;
            driver.value = renderedDriver;
            window.jQuery?.(driver).trigger("change.select2");
            announce(failureMessage(error, "link_fields_failed"), true);
        } finally {
            if (request === generation) {
                fieldsPending = false;
                loading.hidden = true;
                fields.removeAttribute('aria-busy');
                fields.removeAttribute('inert');
            }
        }
    });
}
form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (form.dataset.saving) return;
    const intent = event.submitter?.value || "save";
    const snapshot = guard.snapshot();
    form.querySelectorAll("[data-error-for]").forEach((node) => {
        node.textContent = "";
    });
    form.querySelectorAll("[aria-invalid]").forEach((node) => {
        node.removeAttribute("aria-invalid");
        node.removeAttribute("aria-describedby");
    });
    form.querySelectorAll(".crud-dropdown").forEach((menu) => {
        menu.open = false;
    });
    form.querySelector(".crud-split-save")?.setAttribute("inert", "");
    const restores = [...form.querySelectorAll("button[type=submit]")].map(
        loadingButton,
    );
    form.dataset.saving = "true";
    form.setAttribute("aria-busy", "true");
    try {
        const result = await sendSettings(form.action, new FormData(form));
        if (result.data.update_url) {
            form.action = result.data.update_url;
            const setHidden = (name, value) => {
                let input = form.elements.namedItem(name);
                if (!input) {
                    input = Object.assign(document.createElement("input"), { type: "hidden", name });
                    form.append(input);
                }
                input.value = value;
                return input;
            };
            setHidden("_method", "PUT");
            if (result.data.edit_lock) {
                form.dataset.editLockRenewUrl = result.data.edit_lock_renew_url;
                form.dataset.editLockReleaseUrl = result.data.edit_lock_release_url;
                bindEditLock(setHidden("_edit_lock", result.data.edit_lock));
            }
            if (result.data.version) setHidden("_version", result.data.version);
            if (intent === "save") window.history.replaceState(null, "", result.data.edit_url);
        }
        const version = form.elements.namedItem("_version");
        if (version && result.data.version) version.value = result.data.version;
        guard.saved(snapshot);
        announce(result.message);
        if (intent !== "save") guard.leave();
        if (intent === "close") location.assign(pageData().taxonomyPage.index);
        else if (intent === "new")
            location.assign(`${pageData().taxonomyPage.index}/create`);
        else if (new URL(location.href).pathname === new URL(result.data.edit_url, location.href).pathname) {
            historyPanel.refresh();
        } else {
            guard.leave();
            location.assign(result.data.edit_url);
        }
    } catch (error) {
        let displayedErrors = 0;
        Object.entries(error.errors || {}).forEach(([name, messages]) => {
            const parts = name.split('.');
            const inputName = parts.shift() + parts.map(part => `[${part}]`).join('');
            const field = form.elements.namedItem(name) || form.elements.namedItem(inputName);
            const message = form.querySelector(
                `[data-error-for="${CSS.escape(name)}"]`,
            );
            if (message) {
                message.textContent = [].concat(messages).join(" ");
                message.id ||= `taxonomy-error-${name.replaceAll('.', '-')}`;
                displayedErrors++;
            }
            if (field && message) {
                field.setAttribute("aria-invalid", "true");
                field.setAttribute("aria-describedby", message.id);
            }
        });
        const invalidField = form.querySelector("[aria-invalid=true]");
        const invalidPanel = invalidField?.closest('[data-taxonomy-form-panel]');
        if (invalidPanel?.hidden) {
            const tab = seoTabs.find((item) => item.getAttribute('aria-controls') === invalidPanel.id);
            if (tab) activateSeoTab(tab);
        }
        invalidField?.focus();
        announce(displayedErrors ? copy().invalid_fields : failureMessage(error, "save_failed"), true);
    } finally {
        restores.forEach((restore) => restore());
        form.querySelector(".crud-split-save")?.removeAttribute("inert");
        delete form.dataset.saving;
        form.removeAttribute("aria-busy");
    }
});
window.addEventListener("cms:presentation-refreshed", () => toolbar("form"));
