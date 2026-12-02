/* Home page event banner: shown once per browser session (and again when the admin changes it).
   The head script already hid it for a visitor who has seen it; this adds closing and keyboard handling. */
export function initEventBanner() {
    const banner = document.querySelector('[data-event-banner]');
    if (!banner) {
        return;
    }
    const key = banner.dataset.eventBanner;
    const html = document.documentElement;
    let seen = false;
    try {
        seen = Boolean(sessionStorage.getItem(key));
    } catch {
        seen = false;
    }
    if (seen) {
        banner.remove();
        html.classList.remove('event-banner-seen', 'memorial-landing-open');

        return;
    }

    const page = document.querySelectorAll('.skip, #site-header, #main, #site-footer');
    const remember = () => {
        try {
            sessionStorage.setItem(key, '1');
        } catch {
            // private mode: the banner simply shows again next time
        }
    };
    const close = () => {
        remember();
        html.classList.remove('memorial-landing-open');
        page.forEach((node) => {
            node.inert = false;
            node.removeAttribute('aria-hidden');
        });
        banner.remove();
    };

    html.classList.add('memorial-landing-open');
    page.forEach((node) => {
        node.inert = true;
        node.setAttribute('aria-hidden', 'true');
    });

    banner.querySelectorAll('[data-event-banner-enter]').forEach((link) => {
        link.addEventListener('click', (event) => {
            remember();
            // The button of the language already open only closes the banner
            if (new URL(link.href, location.href).pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '')) {
                event.preventDefault();
                close();
            }
        });
    });
    requestAnimationFrame(() => banner.querySelector('[data-event-banner-enter]')?.focus({ preventScroll: true }));
}
