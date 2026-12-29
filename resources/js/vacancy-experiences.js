import { confirmAction } from './action-confirmation';

const list = document.getElementById('experience-list');
const addButton = document.getElementById('add-experience');

if (list && addButton) {
    let nextIndex = [...list.querySelectorAll('input[type="number"]')].reduce((next, input) => {
        return Math.max(next, Number(input.id.split('-').at(-1)) + 1);
    }, 0);

    function updateRemovalButtons() {
        list.querySelectorAll('.experience-remove').forEach(button => {
            button.hidden = list.children.length === 1;
        });
    }

    function addRemovalButton(row) {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', 'Hapus pengalaman');
        button.title = 'Hapus pengalaman';
        button.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/></svg>';
        button.className = 'experience-remove sm:col-span-2';
        button.addEventListener('click', async () => {
            const hasValues = [...row.querySelectorAll('input')].some(input => input.value.trim() !== '');
            if (hasValues && !await confirmAction('Data pengalaman yang sudah diisi akan dihapus dari formulir.', {
                title: 'Hapus pengalaman?',
                label: 'Hapus',
            })) return;

            if (list.children.length === 1) return;
            row.remove();
            updateRemovalButtons();
            addButton.focus();
        });
        row.append(button);
    }

    list.querySelectorAll('.experience-row').forEach(addRemovalButton);
    updateRemovalButtons();

    addButton.addEventListener('click', () => {
        if (list.children.length >= 30) return;

        const row = list.querySelector('.experience-row').cloneNode(true);
        row.querySelector('.experience-remove')?.remove();
        row.querySelectorAll('input').forEach(input => {
            const key = input.type === 'number' ? 'months' : 'field';
            input.name = `experience_requirements[${nextIndex}][${key}]`;
            input.id = `experience-${key}-${nextIndex}`;
            input.value = '';
            input.parentElement.querySelector('label').htmlFor = input.id;
        });
        nextIndex++;
        addRemovalButton(row);
        list.append(row);
        updateRemovalButtons();
        row.querySelector('input').focus();
    });
}
