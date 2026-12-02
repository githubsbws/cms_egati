/* Cookie consent bar: remembers the choice in this browser. The key changes when the admin saves the texts, so visitors are asked again.
   Other scripts can read the choice with window.egatiCookieConsent() ("accepted", "rejected" or null) or listen to the "egati:cookie-consent" event. */
export function initCookieConsent() {
    const bar = document.querySelector('[data-cookie-consent]');
    const key = bar?.dataset.cookieConsent;

    window.egatiCookieConsent = () => {
        try {
            return key ? JSON.parse(localStorage.getItem(key) ?? 'null')?.choice ?? null : null;
        } catch {
            return null;
        }
    };
    if (!bar) {
        return;
    }
    if (window.egatiCookieConsent()) {
        bar.remove();

        return;
    }

    bar.querySelectorAll('[data-cookie-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            const choice = button.dataset.cookieChoice;
            try {
                localStorage.setItem(key, JSON.stringify({ choice, at: new Date().toISOString() }));
            } catch {
                // storage blocked: the bar simply shows again on the next page
            }
            bar.remove();
            document.dispatchEvent(new CustomEvent('egati:cookie-consent', { detail: { choice } }));
        });
    });
}
