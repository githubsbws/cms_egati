/*
 * Runs before the page is painted (a normal, blocking <script src>, not a module), so nothing flashes:
 * - data-cookie-key: the visitor already chose on the cookie bar -> hide it
 * - data-banner-key: the event banner was already seen in this tab -> skip it, else open it
 * Kept as a plain file instead of inline code so the Content-Security-Policy can forbid inline scripts.
 */
(function () {
    var script = document.currentScript;
    var root = document.documentElement;
    if (!script) {
        return;
    }
    var cookieKey = script.getAttribute('data-cookie-key');
    var bannerKey = script.getAttribute('data-banner-key');
    if (cookieKey) {
        try {
            if (localStorage.getItem(cookieKey)) {
                root.classList.add('cookie-consent-decided');
            }
        } catch (e) {}
    }
    if (bannerKey) {
        try {
            root.classList.add(sessionStorage.getItem(bannerKey) ? 'event-banner-seen' : 'memorial-landing-open');
        } catch (e) {
            root.classList.add('memorial-landing-open');
        }
    }
})();
