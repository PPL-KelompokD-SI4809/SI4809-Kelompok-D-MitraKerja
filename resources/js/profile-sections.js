import { confirmAction } from './action-confirmation';

const dialog = document.querySelector('[data-profile-sections-dialog]');

if (dialog) {
    const sections = new Map([...dialog.querySelectorAll('[data-section-panel]')].map(panel => [panel.dataset.sectionPanel, panel]));
    const choose = sections.get('choose');
    const defaultOpener = document.querySelector('[data-section-open="choose"]');
    const readValues = form => JSON.stringify([...new FormData(form)].map(([name, value]) => [
        name,
        value instanceof File ? value.name : value,
    ]));
    let opener = defaultOpener;
    let active = choose;
    let initial;

    const show = (key, focusChoice = null) => {
        active = sections.get(key);
        sections.forEach(panel => { panel.hidden = panel !== active; });
        const title = active.querySelector('h2');
        dialog.setAttribute('aria-labelledby', title.id);
        if (!dialog.open) {
            if (active === choose) {
                const supporting = choose.querySelector('[data-section-supporting]');
                if (supporting) supporting.open = true;
            }
            dialog.showModal();
        }
        if (active !== choose) initial = readValues(active);
        const supporting = focusChoice?.closest('details');
        if (supporting) supporting.open = true;
        (active.querySelector('[aria-invalid="true"]:not([hidden]), [role="alert"]') ?? focusChoice ?? title).focus();
    };

    const discard = async () => {
        if (active === choose) return true;
        const hasChanges = active.hasAttribute('data-section-unsaved') || readValues(active) !== initial;
        if (hasChanges && !await confirmAction('Perubahan yang belum disimpan di bagian ini akan hilang.')) return false;
        if (active.hasAttribute('data-section-unsaved')) {
            active.querySelectorAll('[data-section-default]').forEach(input => {
                if (input.type === 'checkbox') input.defaultChecked = input.dataset.sectionDefault === 'checked';
                else if (input instanceof HTMLSelectElement) {
                    [...input.options].forEach(option => { option.defaultSelected = option.value === input.dataset.sectionDefault; });
                }
                else input.defaultValue = input.dataset.sectionDefault;
            });
            active.querySelectorAll('[aria-invalid="true"]').forEach(input => {
                input.removeAttribute('aria-invalid');
                input.classList.remove('border-red-500');
                const descriptions = input.getAttribute('aria-describedby')?.split(' ') ?? [];
                const remaining = descriptions.filter(id => !id.endsWith('-error')).join(' ');
                if (remaining) input.setAttribute('aria-describedby', remaining);
                else input.removeAttribute('aria-describedby');
            });
            active.querySelectorAll('[role="alert"]').forEach(alert => alert.remove());
            active.removeAttribute('data-section-unsaved');
        }
        active.reset();
        return true;
    };

    const close = async () => {
        if (!await discard()) return;
        dialog.close();
        opener?.focus();
    };

    document.querySelectorAll('[data-section-open]').forEach(trigger => trigger.addEventListener('click', event => {
        const key = trigger.dataset.sectionOpen;
        if (!sections.has(key) || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (!dialog.open) opener = trigger;
        show(key);
    }));

    dialog.querySelectorAll('[data-section-close]').forEach(button => button.addEventListener('click', close));
    dialog.querySelectorAll('[data-section-back]').forEach(button => button.addEventListener('click', async () => {
        if (!await discard()) return;
        show('choose', choose.querySelector(`[data-section-open="${active.dataset.sectionPanel}"]`));
    }));
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });

    if (sections.has(dialog.dataset.openPanel)) show(dialog.dataset.openPanel);
}
