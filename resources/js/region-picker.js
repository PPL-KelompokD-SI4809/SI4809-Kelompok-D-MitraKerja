const normalize = value => value.trim().toLowerCase();

export function createRegionPicker(field, onSelect) {
    const input = field.querySelector('input');
    const toggle = field.querySelector('[data-region-toggle]');
    const menu = field.querySelector('[data-region-menu]');
    const list = menu.querySelector('[role="listbox"]');
    const empty = menu.querySelector('[data-region-empty]');
    const optionTemplate = field.querySelector('[data-region-option]');
    const dialog = field.closest('dialog');
    let regions = null;
    let unavailable = 'Saran wilayah belum tersedia. Anda bisa mengisi manual.';
    let query = '';
    let matches = [];
    let active = -1;

    const close = () => {
        if (menu.hidden) return;
        menu.hidePopover?.();
        menu.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        toggle.setAttribute('aria-expanded', 'false');
    };

    const position = () => {
        if (menu.hidden) return;
        const anchor = input.getBoundingClientRect();
        const bounds = dialog?.getBoundingClientRect();
        const top = Math.max(0, bounds?.top ?? 0);
        const bottom = Math.min(window.innerHeight, bounds?.bottom ?? window.innerHeight);
        if (anchor.height === 0 || anchor.bottom < top || anchor.top > bottom) {
            close();
            return;
        }

        const spacing = 6;
        const roomBelow = bottom - anchor.bottom - spacing;
        const roomAbove = anchor.top - top - spacing;
        menu.style.width = `${anchor.width}px`;
        const desiredHeight = Math.min(16 * parseFloat(getComputedStyle(document.documentElement).fontSize), menu.scrollHeight + 2);
        const openAbove = roomBelow < desiredHeight && roomAbove > roomBelow;
        const available = Math.max(0, openAbove ? roomAbove : roomBelow);
        menu.style.left = `${anchor.left}px`;
        menu.style.maxHeight = `${Math.min(desiredHeight, available)}px`;
        menu.style.top = openAbove ? 'auto' : `${anchor.bottom + spacing}px`;
        menu.style.bottom = openAbove ? `${window.innerHeight - anchor.top + spacing}px` : 'auto';
    };

    const highlight = index => {
        list.children[active]?.classList.remove('is-active');
        active = index;
        const option = list.children[active];
        if (!option) {
            input.removeAttribute('aria-activedescendant');
            return;
        }

        option.classList.add('is-active');
        input.setAttribute('aria-activedescendant', option.id);
        const row = option.getBoundingClientRect();
        const viewport = menu.getBoundingClientRect();
        if (row.top < viewport.top) menu.scrollTop += row.top - viewport.top;
        else if (row.bottom > viewport.bottom) menu.scrollTop += row.bottom - viewport.bottom;
    };

    const render = () => {
        if (menu.hidden) return;
        highlight(-1);
        matches = (regions ?? []).filter(({ name }) => normalize(name).includes(query));
        list.replaceChildren(...matches.map(({ name }, index) => {
            const option = optionTemplate.content.firstElementChild.cloneNode(true);
            option.id = `${list.id}-${index}`;
            option.dataset.regionIndex = index;
            option.querySelector('span').textContent = name;
            option.setAttribute('aria-selected', String(normalize(name) === normalize(input.value)));
            return option;
        }));
        empty.hidden = matches.length > 0;
        empty.textContent = regions === null ? unavailable : 'Wilayah tidak ditemukan. Anda bisa mengisi manual.';
        menu.scrollTop = 0;
        position();
    };

    const open = value => {
        query = normalize(value);
        if (menu.hidden) {
            menu.hidden = false;
            menu.showPopover?.();
            input.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-expanded', 'true');
        }
        render();
    };

    const select = index => {
        input.value = matches[index].name;
        close();
        input.focus({ preventScroll: true });
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        onSelect();
    };

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', list.id);
    toggle.setAttribute('aria-expanded', 'false');
    toggle.hidden = false;

    input.addEventListener('click', () => { if (menu.hidden) open(''); });
    input.addEventListener('input', event => { if (event.isTrusted) open(input.value); });
    toggle.addEventListener('mousedown', event => event.preventDefault());
    toggle.addEventListener('click', () => {
        input.focus({ preventScroll: true });
        if (menu.hidden) open('');
        else close();
    });
    menu.addEventListener('mousedown', event => {
        if (event.target.closest('[role="option"]')) event.preventDefault();
    });
    menu.addEventListener('click', event => {
        const option = event.target.closest('[data-region-index]');
        if (option) select(Number(option.dataset.regionIndex));
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (menu.hidden) open('');
            if (matches.length === 0) return;
            const index = event.key === 'ArrowDown' ? active + 1 : (active === -1 ? matches.length - 1 : active - 1);
            highlight(Math.max(0, Math.min(matches.length - 1, index)));
        } else if (event.key === 'Enter' && !menu.hidden && active >= 0) {
            event.preventDefault();
            select(active);
        } else if (event.key === 'Escape' && !menu.hidden) {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab') {
            close();
        }
    });
    ['focusin', 'pointerdown'].forEach(type => document.addEventListener(type, event => {
        if (!field.contains(event.target)) close();
    }));
    window.addEventListener('resize', position);
    window.addEventListener('scroll', event => { if (event.target !== menu) position(); }, true);

    return {
        input,
        close,
        focusAndOpen() {
            input.focus();
            open('');
        },
        setRegions(next, message = unavailable) {
            if (regions === next && unavailable === message) return;
            regions = next;
            unavailable = message;
            render();
        },
    };
}
