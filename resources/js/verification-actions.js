const actions = document.querySelector('[data-verification-actions]');

if (actions) {
    const dialog = actions.querySelector('#verification-note-dialog');
    const form = dialog.querySelector('form');
    const title = dialog.querySelector('h2');
    const prompt = dialog.querySelector('[data-note-prompt]');
    const note = form.elements.decision_note;
    const submit = form.querySelector('button[type="submit"]');
    const choices = [...actions.querySelectorAll('[data-decision]')];
    let opener;

    const open = button => {
        opener = button;
        const { decision, title: label, prompt: question, placeholder, submit: action } = button.dataset;
        form.elements.decision.value = decision;
        title.textContent = label;
        prompt.textContent = question;
        note.placeholder = placeholder;
        submit.textContent = action;
        submit.toggleAttribute('data-danger', button.hasAttribute('data-danger'));
        dialog.showModal();
        note.focus();
    };

    choices.forEach(button => button.addEventListener('click', () => open(button)));
    dialog.querySelector('[data-note-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        note.value = '';
        note.removeAttribute('aria-invalid');
        note.setAttribute('aria-describedby', 'decision-note-hint');
        dialog.querySelector('#decision-note-error')?.remove();
        opener?.focus();
    });

    const previousChoice = choices.find(button => button.dataset.decision === dialog.dataset.restoreDecision);
    if (previousChoice) open(previousChoice);
}
