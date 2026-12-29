import { confirmAction } from './action-confirmation';

const companyDialogs = new Map(Array.from(document.querySelectorAll('[data-employer-dialog]'), dialog => [dialog.id, dialog]));
let returnFocus;

function openCompanyDialog(dialog) {
    dialog.showModal();
    (dialog.querySelector('[aria-invalid="true"]:not([hidden]), [role="alert"][tabindex]') ?? dialog.querySelector('h2')).focus();
}

document.querySelectorAll('[data-employer-dialog-target]').forEach(trigger => {
    const dialog = companyDialogs.get(trigger.dataset.employerDialogTarget);
    if (!dialog || typeof dialog.showModal !== 'function') return;

    trigger.addEventListener('click', event => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const current = trigger.closest('dialog[open]');
        if (current) current.close();
        else returnFocus = trigger;
        openCompanyDialog(dialog);
    });
});

companyDialogs.forEach(dialog => {
    if (typeof dialog.showModal !== 'function') return;

    const form = dialog.querySelector('form');
    const readValues = () => JSON.stringify([...new FormData(form)]);
    const initial = form && readValues();
    const close = async () => {
        if (!form || readValues() === initial || await confirmAction('Perubahan profil yang belum disimpan akan hilang.')) dialog.close();
    };

    dialog.querySelectorAll('[data-employer-dialog-close]').forEach(button => button.addEventListener('click', close));
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });
    dialog.addEventListener('close', () => {
        form?.reset();
        if (!document.querySelector('[data-employer-dialog][open]')) returnFocus?.focus();
    });

    if (dialog.hasAttribute('data-employer-dialog-open')) {
        returnFocus = document.querySelector(`[data-employer-dialog-target="${dialog.id}"]`);
        openCompanyDialog(dialog);
    }
});

const profileSectionObserver = new ResizeObserver(entries => {
    const grids = new Set(entries.map(({ target }) => target.parentElement));

    for (const grid of grids) {
        const style = getComputedStyle(grid);
        const twoColumns = style.gridTemplateColumns.split(' ').length === 2;
        if (!twoColumns) {
            grid.removeAttribute('data-packed');
            continue;
        }

        const cards = Array.from(grid.children, card => ({ card, height: Math.ceil(card.getBoundingClientRect().height) }));
        if (!cards[0].height) continue;

        const gap = parseFloat(style.columnGap);
        const nextTop = [0, 0];
        for (const { card, height } of cards) {
            const column = nextTop[0] <= nextTop[1] ? 0 : 1;
            card.style.setProperty('--profile-start', column === 0 ? '0px' : 'calc((100% + var(--profile-gap)) / 2)');
            card.style.setProperty('--profile-top', `${nextTop[column]}px`);
            nextTop[column] += height + gap;
        }
        grid.style.setProperty('--profile-gap', `${gap}px`);
        grid.style.setProperty('--profile-height', `${Math.max(...nextTop) - gap}px`);
        grid.setAttribute('data-packed', '');
    }
});

document.querySelectorAll('[data-candidate-profile-sections] > [data-profile-section]')
    .forEach(card => profileSectionObserver.observe(card, { box: 'border-box' }));
