// The TikTok Pixel of the owner of this website. Only on websites with a Pixel ID, and never in the builder or the preview.
// The first part is the base code from TikTok Events Manager. shop.js sends what happens in the shop.
!function (w, d, t) {
    w.TiktokAnalyticsObject = t;
    var ttq = w[t] = w[t] || [];
    ttq.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie', 'holdConsent', 'revokeConsent', 'grantConsent'];
    ttq.setAndDefer = function (t, e) { t[e] = function () { t.push([e].concat(Array.prototype.slice.call(arguments, 0))); }; };
    for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
    ttq.instance = function (t) {
        for (var e = ttq._i[t] || [], n = 0; n < ttq.methods.length; n++) ttq.setAndDefer(e, ttq.methods[n]);
        return e;
    };
    ttq.load = function (e, n) {
        var r = 'https://analytics.tiktok.com/i18n/pixel/events.js';
        ttq._i = ttq._i || {}; ttq._i[e] = []; ttq._i[e]._u = r;
        ttq._t = ttq._t || {}; ttq._t[e] = +new Date;
        ttq._o = ttq._o || {}; ttq._o[e] = n || {};
        n = d.createElement('script'); n.type = 'text/javascript'; n.async = !0; n.src = r + '?sdkid=' + e + '&lib=' + t;
        e = d.getElementsByTagName('script')[0]; e.parentNode.insertBefore(n, e);
    };
    ttq.load(d.currentScript.dataset.tiktok);
    ttq.page();
}(window, document, 'ttq');

// A press on a button, or on a link to WhatsApp, a phone number or an email address.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    const contact = /^(tel:|mailto:|whatsapp:|https:\/\/(wa\.me|(api\.|web\.)?whatsapp\.com)\/)/i.test(link.href);
    if (contact || link.matches('.btn')) ttq.track(contact ? 'Contact' : 'ClickButton', { description: link.innerText.trim().slice(0, 100) });
}, true);
