// Tells the owner's analytics page what happens here. No cookies, and nothing goes to other companies.
const events = document.body.dataset.events;
const report = (type, details = {}) => {
    if (!events) return;
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    navigator.sendBeacon(events, new Blob([JSON.stringify({ type, page: location.pathname, zone, ...details })], { type: 'application/json' }));
};
const opened = () => {
    const from = document.referrer ? new URL(document.referrer).hostname.replace(/^www\./, '') : '';
    const campaign = new URLSearchParams(location.search).get('utm_source');
    // A step from one page to the next is not a new source.
    report('view', { source: campaign || (from === location.hostname ? null : from || 'direct') });
};
if (document.prerendering) document.addEventListener('prerenderingchange', opened, { once: true });
else opened();
document.addEventListener('click', (event) => {
    const pressed = event.target.closest('a, button');
    if (!pressed || pressed.hasAttribute('data-quiet')) return;
    const link = pressed.href ? new URL(pressed.href, location) : null;
    report('click', {
        label: (pressed.innerText || pressed.getAttribute('aria-label') || pressed.querySelector('img')?.alt || '').trim(),
        target: link && (link.origin === location.origin ? link.pathname + link.hash : link.href),
    });
}, true);

// Closes the phone menu after a press on a link or outside of it.
document.addEventListener('click', (event) => {
    const menu = document.querySelector('.top__menu[open]');
    if (menu && (event.target.closest('.top__menu nav a') || !menu.contains(event.target))) menu.open = false;
});

// Countdowns
for (const box of document.querySelectorAll('.count[data-until]')) {
    const end = Date.parse(box.dataset.until);
    const sizes = { Days: [86400, Infinity], Hours: [3600, 24], Minutes: [60, 60], Seconds: [1, 60] };
    const tick = () => {
        const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
        for (const field of box.querySelectorAll('[data-unit]')) {
            const [size, limit] = sizes[field.dataset.unit];
            field.textContent = String(Math.floor(left / size) % limit).padStart(2, '0');
            field.parentNode.hidden = !left;
        }
        box.querySelector('p').hidden = left > 0;
        if (!left) clearInterval(timer);
    };
    const timer = setInterval(tick, 1000);
    tick();
}
