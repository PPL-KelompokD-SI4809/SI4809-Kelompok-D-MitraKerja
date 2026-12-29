const dialog = document.getElementById('action-confirmation');
const confirmedForms = new WeakSet();

export function confirmAction(message, { title = 'Buang perubahan?', label = 'Buang perubahan', danger = true, success = false, noteInput } = {}) {
    if (!dialog?.showModal || dialog.open) return Promise.resolve(false);

    const confirmButton = dialog.querySelector('[value="confirm"]');
    dialog.querySelector('h2').textContent = title;
    dialog.querySelector('p').textContent = message;
    confirmButton.textContent = label;
    confirmButton.toggleAttribute('data-danger', danger);
    confirmButton.toggleAttribute('data-success', success && !danger);
    const note = dialog.querySelector('#action-confirmation-note');
    note.closest('[data-confirm-note-field]').hidden = !noteInput;
    note.disabled = !noteInput;
    note.value = noteInput?.value ?? '';
    dialog.returnValue = '';
    dialog.showModal();

    return new Promise(resolve => {
        dialog.addEventListener('close', () => {
            const confirmed = dialog.returnValue === 'confirm';
            if (confirmed && noteInput) noteInput.value = note.value;
            note.value = '';
            resolve(confirmed);
        }, { once: true });
    });
}

export function confirmFormSubmission(event, message, options) {
    const form = event.target;
    if (confirmedForms.delete(form) || !message) return true;

    event.preventDefault();
    void confirmAction(message, options).then(confirmed => {
        if (!confirmed) return;
        confirmedForms.add(form);
        try {
            form.requestSubmit(event.submitter ?? undefined);
        } finally {
            confirmedForms.delete(form);
        }
    });
    return false;
}

document.addEventListener('submit', event => {
    if (event.defaultPrevented || !event.target.dataset.confirmMessage) return;

    const { confirmMessage, confirmTitle, confirmLabel, confirmDanger, confirmSuccess } = event.target.dataset;
    confirmFormSubmission(event, confirmMessage, {
        title: confirmTitle,
        label: confirmLabel,
        danger: confirmDanger !== 'false',
        success: confirmSuccess === 'true',
        noteInput: event.target.querySelector('[data-confirm-note-input]'),
    });
});
