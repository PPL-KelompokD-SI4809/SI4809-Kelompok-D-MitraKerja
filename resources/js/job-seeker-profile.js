import { confirmAction, confirmFormSubmission } from './action-confirmation';

document.querySelectorAll('[data-profile-avatar]').forEach(image => {
    const showInitials = () => {
        image.hidden = true;
        image.nextElementSibling.classList.remove('sr-only');
    };
    image.addEventListener('error', showInitials);
    if (image.complete && image.naturalWidth === 0) showInitials();
});

document.querySelectorAll('[data-profile-banner]').forEach(image => {
    const useDefaultBanner = () => { image.hidden = true; };
    image.addEventListener('error', useDefaultBanner);
    if (image.complete && image.naturalWidth === 0) useDefaultBanner();
});

document.querySelectorAll('[data-profile-image-editor]').forEach(editor => {
    const dialog = editor.querySelector('[data-image-dialog]');
    if (!dialog) return;

    const trigger = editor.querySelector('[data-image-open]');
    const input = dialog.querySelector('input[type="file"]');
    const preview = dialog.querySelector('[data-image-preview]');
    const currentImage = preview.getAttribute('src');
    let previewUrl;

    const clearPreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = undefined;
        if (currentImage) {
            preview.src = currentImage;
        } else {
            preview.removeAttribute('src');
        }
        preview.hidden = !currentImage;
    };

    trigger.addEventListener('click', () => dialog.showModal());
    editor.querySelector('[data-image-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        input.value = '';
        clearPreview();
    });
    input.addEventListener('change', () => {
        clearPreview();
        const file = input.files[0];
        if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) return;

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
    });

    if (dialog.hasAttribute('data-image-invalid')) dialog.showModal();
});

document.querySelectorAll('dialog[data-profile-section]').forEach(dialog => {
    const form = dialog.querySelector('[data-profile-list]');
    const entries = form.querySelector('[data-entries]');
    const title = dialog.querySelector('h2');
    const editTitle = title.textContent;
    const openButtons = document.querySelectorAll(`[data-open-editor][aria-controls="${dialog.id}"]`);
    const addButton = form.querySelector('[data-add-entry]');
    const savedEntries = form.querySelector('[data-saved-entries]')?.content ?? entries;
    const originalEntries = [...savedEntries.children].map(entry => entry.cloneNode(true));
    const pickerEvents = new WeakMap();
    let nextIndex = entries.children.length;
    let activeTrigger;
    const readValues = () => JSON.stringify([...new FormData(form)]);
    let initial = readValues();

    const enhanceSelects = root => root.querySelectorAll('[data-entry-select]').forEach(wrap => {
        const events = new AbortController();
        pickerEvents.set(wrap, events);
        window.enhanceVacancySelect(wrap, { signal: events.signal });
    });
    const releaseSelects = root => root.querySelectorAll('[data-entry-select]').forEach(wrap => pickerEvents.get(wrap)?.abort());

    const refresh = () => {
        addButton.disabled = entries.children.length >= 30;
    };

    const addEntry = () => {
        if (entries.children.length >= 30) return;

        const row = form.querySelector('template').content.cloneNode(true);
        row.querySelectorAll('[data-entry-field]').forEach(input => {
            const suffix = input.type === 'checkbox' ? '[]' : '';
            input.name = `items[${nextIndex}][${input.dataset.entryField}]${suffix}`;
            if (input instanceof HTMLSelectElement) {
                input.id = `${dialog.id}-${nextIndex}-${input.dataset.entryField}`;
                input.closest('.form-select-ui').querySelector('[data-entry-select-label]').htmlFor = input.id;
            }
        });
        const entry = row.firstElementChild;
        const firstInput = row.querySelector('input, select, textarea');
        entries.append(row);
        enhanceSelects(entry);
        nextIndex++;
        refresh();
        firstInput.focus();
    };

    const open = () => {
        dialog.showModal();
        const invalid = form.querySelector('[aria-invalid="true"]:not([hidden]), [role="alert"]');
        (invalid ?? title).focus();
    };

    openButtons.forEach(button => button.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        activeTrigger = button;
        title.textContent = button.dataset.openEditor === 'add' ? title.dataset.addTitle : editTitle;
        open();
        if (button.dataset.openEditor === 'add' && !addButton.disabled) {
            addEntry();
        }
    }));

    addButton.addEventListener('click', addEntry);
    form.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-entry]');
        if (!remove) return;
        const entry = remove.closest('fieldset');
        releaseSelects(entry);
        entry.remove();
        refresh();
        addButton.focus();
    });
    const close = async () => {
        const dirty = form.hasAttribute('data-profile-unsaved') || readValues() !== initial;
        if (dirty && !await confirmAction('Perubahan yang belum disimpan di bagian ini akan hilang.')) return;
        releaseSelects(entries);
        entries.replaceChildren(...originalEntries.map(entry => entry.cloneNode(true)));
        enhanceSelects(entries);
        form.querySelectorAll('[role="alert"]').forEach(alert => alert.remove());
        form.removeAttribute('data-profile-unsaved');
        initial = readValues();
        nextIndex = entries.children.length;
        refresh();
        dialog.close();
        (activeTrigger ?? openButtons[0])?.focus();
    };

    form.querySelectorAll('[data-cancel-editor]').forEach(button => button.addEventListener('click', close));
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });

    enhanceSelects(entries);
    refresh();
    if (dialog.hasAttribute('data-open-editor-on-load')) open();
});

document.querySelectorAll('[data-profile-sections-dialog] [data-entry-select]').forEach(wrap => window.enhanceVacancySelect(wrap));

const introDialog = document.querySelector('[data-profile-intro-dialog]');
if (introDialog) {
    const getValues = form => JSON.stringify([...new FormData(form)]);
    const panels = [...introDialog.querySelectorAll('[data-intro-panel]')].map(form => ({
        form,
        name: form.dataset.introPanel,
        initial: getValues(form),
    }));
    const isDirty = ({ form, initial }) => getValues(form) !== initial;
    let opener;

    const show = name => {
        const target = panels.find(panel => panel.name === name);
        if (!target) return;

        panels.forEach(panel => { panel.form.hidden = panel !== target; });
        const title = target.form.querySelector('h2');
        introDialog.setAttribute('aria-labelledby', title.id);
        if (!introDialog.open) introDialog.showModal();
        (target.form.querySelector('[aria-invalid="true"]:not([hidden])') ?? title).focus();
    };

    const close = async () => {
        if (panels.some(isDirty) && !await confirmAction('Perubahan profil yang belum disimpan akan hilang.')) return;
        panels.forEach(({ form }) => form.reset());
        introDialog.close();
        opener?.focus();
    };

    document.querySelectorAll('[data-intro-target]').forEach(trigger => {
        trigger.addEventListener('click', event => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (!introDialog.open) opener = trigger;
            show(trigger.dataset.introTarget);
        });
    });
    introDialog.querySelectorAll('[data-intro-close]').forEach(button => button.addEventListener('click', close));
    introDialog.querySelector('[data-intro-back]')?.addEventListener('click', () => show('intro'));
    introDialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });
    introDialog.addEventListener('submit', event => {
        const otherPanel = panels.some(panel => panel.form !== event.target && isDirty(panel));
        if (otherPanel) confirmFormSubmission(event, 'Perubahan yang belum disimpan di bagian lain akan hilang.', { label: 'Lanjutkan' });
    });

    if (introDialog.dataset.openPanel) show(introDialog.dataset.openPanel);
}
