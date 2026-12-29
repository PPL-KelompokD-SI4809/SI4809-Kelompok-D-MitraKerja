const loadingBar = document.querySelector('[data-page-loading]');
const pendingKey = 'mitrakerja:page-loading';
const pendingTimeout = 30000;

function takePendingNavigation() {
    try {
        const startedAt = Number(sessionStorage.getItem(pendingKey));
        sessionStorage.removeItem(pendingKey);
        return startedAt > 0 && Date.now() - startedAt < pendingTimeout;
    } catch {
        return false;
    }
}

const pendingNavigation = takePendingNavigation();
const isReload = performance.getEntriesByType('navigation')[0]?.type === 'reload';

if (loadingBar) {
    let resetTimer;

    function hideLoading() {
        clearTimeout(resetTimer);
        loadingBar.hidden = true;
        loadingBar.removeAttribute('data-complete');
    }

    function showLoading() {
        clearTimeout(resetTimer);
        loadingBar.removeAttribute('data-complete');
        loadingBar.hidden = false;
        resetTimer = setTimeout(hideLoading, pendingTimeout);
    }

    function startNavigation() {
        showLoading();
        try {
            sessionStorage.setItem(pendingKey, String(Date.now()));
        } catch {
            // Navigation can still show its loading state if session storage is unavailable.
        }
    }

    function finishLoading() {
        clearTimeout(resetTimer);
        loadingBar.setAttribute('data-complete', '');
        loadingBar.hidden = false;
        resetTimer = setTimeout(hideLoading, 320);
    }

    function opensInCurrentPage(target) {
        return !target || target.toLowerCase() === '_self';
    }

    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!(link instanceof HTMLAnchorElement) || link.hasAttribute('download') || !opensInCurrentPage(link.target)) return;

        const destination = new URL(link.href);
        if (destination.origin !== window.location.origin) return;

        const samePage = destination.pathname === window.location.pathname && destination.search === window.location.search;
        if (samePage && link.getAttribute('href').includes('#')) return;

        startNavigation();
    });

    window.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;

        const submitter = event.submitter;
        const action = submitter?.getAttribute('formaction') ?? form.action;
        const method = submitter?.getAttribute('formmethod') ?? form.method;
        const target = submitter?.getAttribute('formtarget') ?? form.target;
        if (method.toLowerCase() === 'dialog' || !opensInCurrentPage(target) || new URL(action, document.baseURI).origin !== window.location.origin) return;

        startNavigation();
    });

    window.addEventListener('beforeunload', () => {
        if (loadingBar.hidden || loadingBar.hasAttribute('data-complete')) showLoading();
    });

    window.addEventListener('pagehide', hideLoading);
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        if (takePendingNavigation()) finishLoading();
        else hideLoading();
    });

    if (pendingNavigation || isReload) finishLoading();
}
