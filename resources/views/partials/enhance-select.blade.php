function enhanceVacancySelect(wrap, { signal } = {}) {
    const select = wrap.querySelector('select');
    const label = select?.labels?.[0];
    if (!label || !select.options.length || wrap.classList.contains('is-enhanced')) return;
    const trigger = document.createElement('button');
    const value = document.createElement('span');
    const menu = document.createElement('div');
    const dialog = wrap.closest('dialog');
    const scrollArea = wrap.closest('[data-section-scroll]');
    const floating = typeof menu.showPopover === 'function' && (dialog || wrap.hasAttribute('data-entry-select'));
    const svg = (path, className) => {
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('stroke', 'currentColor');
        icon.setAttribute('stroke-width', '2');
        icon.setAttribute('stroke-linecap', 'round');
        icon.setAttribute('stroke-linejoin', 'round');
        icon.setAttribute('aria-hidden', 'true');
        icon.setAttribute('class', className);
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        line.setAttribute('d', path);
        icon.append(line);
        return icon;
    };
    label.id = `${select.id}-label`;
    value.id = `${select.id}-value`;
    trigger.type = 'button';
    trigger.className = 'vacancy-select-trigger mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-200';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-labelledby', `${label.id} ${value.id}`);
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-controls', `${select.id}-listbox`);
    trigger.append(value, svg('m6 9 6 6 6-6', 'vacancy-chevron'));
    menu.id = `${select.id}-listbox`;
    menu.className = 'vacancy-menu';
    if (floating) {
        menu.classList.add('profile-select-popover');
        menu.setAttribute('popover', 'manual');
    }
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-labelledby', label.id);
    menu.hidden = true;
    let active = select.selectedIndex;
    const options = Array.from(select.options).map((option, index) => {
        const item = document.createElement('div');
        item.id = `${select.id}-option-${index}`;
        item.className = 'vacancy-option';
        item.setAttribute('role', 'option');
        if (!option.value) item.dataset.placeholder = '';
        const text = document.createElement('span');
        text.textContent = option.textContent;
        item.append(text, svg('m6 12 4 4 8-8', 'vacancy-check'));
        item.addEventListener('click', () => { select.selectedIndex = index; select.dispatchEvent(new Event('change', { bubbles: true })); close(); trigger.focus(); });
        menu.append(item);
        return item;
    });
    const render = () => {
        value.textContent = select.selectedOptions[0]?.textContent || '';
        ['aria-invalid', 'aria-describedby', 'aria-required'].forEach(attribute => {
            const state = select.getAttribute(attribute);
            if (state === null) trigger.removeAttribute(attribute);
            else trigger.setAttribute(attribute, state);
        });
        options.forEach((item, index) => {
            item.setAttribute('aria-selected', String(index === select.selectedIndex));
            item.classList.toggle('is-active', index === active && !menu.hidden);
        });
        if (!menu.hidden) trigger.setAttribute('aria-activedescendant', options[active].id);
        else trigger.removeAttribute('aria-activedescendant');
    };
    const close = () => {
        if (menu.hidden) return;
        if (floating) menu.hidePopover();
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        render();
    };
    const position = () => {
        if (!floating || menu.hidden) return;
        const anchor = trigger.getBoundingClientRect();
        const bounds = dialog?.getBoundingClientRect();
        const visible = scrollArea?.getBoundingClientRect() ?? bounds;
        if (!anchor.height || (visible && (anchor.bottom <= visible.top || anchor.top >= visible.bottom))) {
            close();
            return;
        }
        menu.style.left = `${anchor.left}px`;
        menu.style.width = `${anchor.width}px`;
        menu.style.maxHeight = '';
        const desiredHeight = menu.offsetHeight;
        let above = anchor.top - Math.max(8, bounds?.top ?? 8) - 6;
        let below = Math.min(window.innerHeight - 8, bounds?.bottom ?? window.innerHeight) - anchor.bottom - 6;
        if (Math.max(above, below) < desiredHeight) {
            above = anchor.top - 14;
            below = window.innerHeight - anchor.bottom - 14;
        }
        const openAbove = below < desiredHeight && above > below;
        const available = Math.max(0, openAbove ? above : below);
        menu.style.maxHeight = `min(16rem, ${available}px)`;
        menu.style.top = openAbove ? 'auto' : `${anchor.bottom + 6}px`;
        menu.style.bottom = openAbove ? `${window.innerHeight - anchor.top + 6}px` : 'auto';
    };
    const reveal = () => {
        if (!floating) {
            options[active].scrollIntoView({ block: 'nearest' });
            return;
        }
        const option = options[active].getBoundingClientRect();
        const viewport = menu.getBoundingClientRect();
        if (option.top < viewport.top) menu.scrollTop += option.top - viewport.top;
        else if (option.bottom > viewport.bottom) menu.scrollTop += option.bottom - viewport.bottom;
    };
    const open = () => {
        active = Math.max(0, select.selectedIndex);
        menu.hidden = false;
        if (floating) menu.showPopover();
        trigger.setAttribute('aria-expanded', 'true');
        position();
        render();
        reveal();
    };
    trigger.addEventListener('click', () => menu.hidden ? open() : close());
    trigger.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            event.preventDefault();
            if (menu.hidden) open();
            else if (event.key === 'Home') active = 0;
            else if (event.key === 'End') active = options.length - 1;
            else active = Math.max(0, Math.min(options.length - 1, active + (event.key === 'ArrowDown' ? 1 : -1)));
            render(); reveal();
        } else if (event.key === 'Escape' && !menu.hidden) { event.preventDefault(); close(); }
        else if ((event.key === 'Enter' || event.key === ' ') && !menu.hidden) { event.preventDefault(); options[active].click(); }
        else if (event.key === 'Tab') close();
    });
    document.addEventListener('pointerdown', (event) => { if (!wrap.contains(event.target)) close(); }, { signal });
    if (floating) {
        menu.addEventListener('mousedown', event => {
            if (event.target.closest('[role="option"]')) event.preventDefault();
        });
        document.addEventListener('focusin', event => { if (!wrap.contains(event.target)) close(); }, { signal });
        window.addEventListener('resize', position, { signal });
        window.addEventListener('scroll', event => { if (event.target !== menu) position(); }, { capture: true, signal });
        dialog?.addEventListener('close', close, { signal });
    }
    select.addEventListener('invalid', event => {
        if (!wrap.hasAttribute('data-entry-select')) return;
        event.preventDefault();
        select.setAttribute('aria-invalid', 'true');
        render();
        const firstInvalid = [...select.form.elements].find(control => control.willValidate && !control.validity.valid);
        if (firstInvalid !== select) return;
        trigger.focus();
        if (menu.hidden) open();
    });
    select.addEventListener('change', () => {
        if (select.validity.valid && !select.hasAttribute('aria-describedby')) select.removeAttribute('aria-invalid');
        render();
    });
    select.form?.addEventListener('reset', () => setTimeout(() => { active = select.selectedIndex; close(); render(); }, 0), { signal });
    wrap.append(trigger, menu);
    wrap.classList.add('is-enhanced');
    select.hidden = true;
    label.addEventListener('click', (event) => { event.preventDefault(); trigger.focus(); });
    render();
}
