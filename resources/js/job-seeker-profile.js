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
    const reset = dialog.querySelector('[data-image-confirm]');
    reset?.addEventListener('submit', event => {
        if (!window.confirm(reset.dataset.imageConfirm)) event.preventDefault();
    });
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

document.querySelectorAll('[data-profile-section]').forEach(section => {
    const form = section.querySelector('[data-profile-list]');
    const entries = form.querySelector('[data-entries]');
    const summary = section.querySelector('[data-profile-summary]');
    const openButtons = section.querySelectorAll('[data-open-editor]');
    const addButton = form.querySelector('[data-add-entry]');
    const cancel = form.querySelector('[data-cancel-editor]');
    const savedEntries = form.querySelector('[data-saved-entries]')?.content ?? entries;
    const originalEntries = [...savedEntries.children].map(entry => entry.cloneNode(true));
    const pickerEvents = new WeakMap();
    let nextIndex = entries.children.length;
    let activeTrigger;

    const enhanceSelects = root => root.querySelectorAll('[data-entry-select]').forEach(wrap => {
        const events = new AbortController();
        pickerEvents.set(wrap, events);
        window.enhanceVacancySelect(wrap, { signal: events.signal });
    });
    const releaseSelects = root => root.querySelectorAll('[data-entry-select]').forEach(wrap => pickerEvents.get(wrap)?.abort());

    const refresh = () => {
        addButton.disabled = entries.children.length >= 30;
    };

    const setOpen = open => {
        form.hidden = !open;
        summary.hidden = open;
        openButtons.forEach(button => button.setAttribute('aria-expanded', String(open)));
    };

    const addEntry = () => {
        if (entries.children.length >= 30) return;

        const row = form.querySelector('template').content.cloneNode(true);
        row.querySelectorAll('[data-entry-field]').forEach(input => {
            const suffix = input.type === 'checkbox' ? '[]' : '';
            input.name = `items[${nextIndex}][${input.dataset.entryField}]${suffix}`;
            if (input instanceof HTMLSelectElement) {
                input.id = `${section.id}-${nextIndex}-${input.dataset.entryField}`;
                input.closest('.form-select-ui').querySelector('[data-entry-select-label]').htmlFor = input.id;
            }
        });
        const entry = row.firstElementChild;
        const firstInput = row.querySelector('input, select, textarea');
        entries.append(row);
        enhanceSelects(entry);
        nextIndex++;
        refresh();
        form.dispatchEvent(new Event('profile:change', { bubbles: true }));
        firstInput.focus();
    };

    openButtons.forEach(button => button.addEventListener('click', () => {
        activeTrigger = button;
        setOpen(true);
        if (button.dataset.openEditor === 'add' && !addButton.disabled) {
            addEntry();
        } else {
            (entries.querySelector('input, select, textarea') ?? addButton).focus();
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
        form.dispatchEvent(new Event('profile:change', { bubbles: true }));
        addButton.focus();
    });
    cancel.addEventListener('click', () => {
        releaseSelects(entries);
        entries.replaceChildren(...originalEntries.map(entry => entry.cloneNode(true)));
        enhanceSelects(entries);
        form.querySelectorAll('[role="alert"]').forEach(alert => alert.remove());
        nextIndex = entries.children.length;
        refresh();
        setOpen(false);
        form.dispatchEvent(new Event('profile:discard', { bubbles: true }));
        (activeTrigger ?? openButtons[0]).focus();
    });

    enhanceSelects(entries);
    refresh();
    setOpen(!form.hidden);
});

document.querySelectorAll('[data-profile-sections-dialog] [data-entry-select]').forEach(wrap => window.enhanceVacancySelect(wrap));

const profileEditor = document.querySelector('[data-job-seeker-editor]');
if (profileEditor) {
    const snapshot = form => JSON.stringify([...new FormData(form)].map(([name, value]) => [
        name,
        value instanceof File
            ? (value.name ? [value.name, value.size, value.lastModified] : null)
            : value,
    ]));

    const forms = [...profileEditor.querySelectorAll('[data-profile-form]')].map(form => ({
        form,
        message: form.querySelector('[data-profile-change-message]'),
        initial: snapshot(form),
        unsaved: form.hasAttribute('data-profile-unsaved'),
    }));

    const isDirty = editor => editor.unsaved || snapshot(editor.form) !== editor.initial;
    const warnOnLeave = event => {
        if (!forms.some(isDirty)) return;
        event.preventDefault();
        event.returnValue = true;
    };

    const syncMessages = () => {
        let hasUnsaved = false;
        forms.forEach(editor => {
            const dirty = isDirty(editor);
            const message = dirty ? 'Perubahan belum disimpan.' : '';
            if (editor.message && editor.message.textContent !== message) {
                editor.message.textContent = message;
            }
            hasUnsaved ||= dirty;
        });

        if (hasUnsaved) {
            window.addEventListener('beforeunload', warnOnLeave);
        } else {
            window.removeEventListener('beforeunload', warnOnLeave);
        }
    };

    ['input', 'change', 'profile:change'].forEach(type => {
        profileEditor.addEventListener(type, syncMessages);
    });
    profileEditor.addEventListener('profile:discard', event => {
        const editor = forms.find(({ form }) => form === event.target);
        if (!editor) return;
        editor.initial = snapshot(editor.form);
        editor.unsaved = false;
        syncMessages();
    });

    profileEditor.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        const form = event.target;
        const confirmation = form.dataset.profileConfirm;
        const otherChanges = forms.some(editor => editor.form !== form && isDirty(editor));
        const prompts = [
            confirmation,
            otherChanges ? 'Ada perubahan di bagian lain yang belum disimpan. Lanjutkan dan buang perubahan tersebut?' : null,
        ].filter(Boolean);

        if (prompts.length && !window.confirm(prompts.join('\n\n'))) {
            event.preventDefault();
            return;
        }
        window.removeEventListener('beforeunload', warnOnLeave);
    });

    const error = profileEditor.querySelector('section [role="alert"]');
    const saved = profileEditor.querySelector('[data-profile-saved]');
    if (!profileEditor.querySelector('dialog[open]') && (error || saved)) {
        const section = (error ?? saved).closest('section');
        const field = error && section.querySelector('[aria-invalid="true"]:not([hidden])');
        const feedback = field || error || saved;
        if (!feedback.matches('input, textarea, select, [tabindex]')) feedback.tabIndex = -1;
        requestAnimationFrame(() => {
            feedback.focus({ preventScroll: true });
            (error ? feedback : section).scrollIntoView({ behavior: 'instant', block: error ? 'center' : 'start' });
        });
    }

    window.addEventListener('pageshow', syncMessages);
    syncMessages();
}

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

    const close = () => {
        if (panels.some(isDirty) && !window.confirm('Tutup tanpa menyimpan perubahan profil?')) return;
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
        if (otherPanel && !window.confirm('Ada perubahan yang belum disimpan di bagian lain. Lanjutkan dan buang perubahan itu?')) {
            event.preventDefault();
        }
    });

    if (introDialog.dataset.openPanel) show(introDialog.dataset.openPanel);
}
