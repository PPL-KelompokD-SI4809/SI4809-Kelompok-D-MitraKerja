const header = document.querySelector('[data-notification-count-url]');

if (header) {
    const badges = header.querySelectorAll('[data-notification-badge]');
    const inbox = document.querySelector('[data-inbox-unread]');
    const markAll = document.querySelector('[data-mark-all-form]');
    let pending = false;

    async function refreshBadge() {
        if (document.hidden || pending) return;

        pending = true;
        try {
            const response = await fetch(header.dataset.notificationCountUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) return;

            const counts = await response.json();
            for (const badge of badges) {
                const count = counts[badge.dataset.notificationBadge];
                if (!Number.isInteger(count) || String(count) === badge.textContent.trim()) continue;

                const description = badge.closest('a').querySelector('[data-notification-description]');
                badge.textContent = count;
                badge.hidden = count === 0;
                description.textContent = count ? `(${count} ${description.dataset.notificationDescription})` : '';
            }
            if (Number.isInteger(counts.unread)) {
                if (inbox) {
                    const label = `${counts.unread} belum dibaca`;
                    if (inbox.textContent !== label) inbox.textContent = label;
                }
                if (markAll) markAll.hidden = counts.unread === 0;
            }
        } catch {
            // Keep the last count when the network is temporarily unavailable.
        } finally {
            pending = false;
        }
    }

    setInterval(refreshBadge, 25000);
    window.addEventListener('focus', refreshBadge);
    window.addEventListener('pageshow', refreshBadge);
    document.addEventListener('visibilitychange', refreshBadge);
}
