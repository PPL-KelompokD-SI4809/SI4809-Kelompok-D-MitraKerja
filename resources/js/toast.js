const container = document.getElementById('site-toasts');

function setupToast(card) {
    const persistent = card.hasAttribute('data-toast-error');
    let timer;
    const stop = () => clearTimeout(timer);
    const close = () => {
        stop();
        card.remove();
    };
    const restart = () => {
        stop();
        if (!persistent && !card.matches(':hover, :focus-within')) timer = setTimeout(close, 5000);
    };

    card.querySelector('[data-toast-close]').addEventListener('click', close);
    card.addEventListener('pointerenter', stop);
    card.addEventListener('pointerleave', restart);
    card.addEventListener('focusin', stop);
    card.addEventListener('focusout', () => requestAnimationFrame(restart));
    restart();
}

if (container) {
    container.querySelectorAll('[data-toast]').forEach(setupToast);
    window.addEventListener('mitrakerja:toast', event => {
        const { message, error } = event.detail;
        const template = document.getElementById(error ? 'site-toast-error' : 'site-toast-success');
        const card = template.content.firstElementChild.cloneNode(true);
        container.append(card);
        card.querySelector('[data-toast-message]').textContent = message;
        setupToast(card);
    });
}
