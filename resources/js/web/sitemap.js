/* Sitemap page: filter the links by what is typed and reveal the groups while scrolling. */
import { revealOnScroll } from './reveal';

export function initSitemap() {
    const page = document.querySelector('.sm-page');
    if (!page) {
        return;
    }
    const input = page.querySelector('#sm-search');
    const clear = page.querySelector('[data-sm-clear]');
    const reset = page.querySelector('[data-sm-reset]');
    const count = page.querySelector('[data-sm-count]');
    const empty = page.querySelector('.sm-empty');
    const home = page.querySelector('[data-sm-home]');

    const filter = () => {
        const query = (input?.value || '').trim().toLocaleLowerCase();
        let visible = 0;
        if (home) {
            home.hidden = !(!query || home.dataset.smText.includes(query));
            if (!home.hidden) {
                visible++;
            }
        }
        page.querySelectorAll('[data-sm-group]').forEach((group) => {
            let inGroup = 0;
            group.querySelectorAll('.sm-link').forEach((link) => {
                link.hidden = !(!query || link.dataset.smText.includes(query));
                if (!link.hidden) {
                    inGroup++;
                    visible++;
                }
            });
            group.hidden = inGroup === 0;
        });
        count.textContent = visible;
        empty.hidden = visible > 0;
        clear?.classList.toggle('is-visible', !!query);
    };
    const clearSearch = () => {
        input.value = '';
        filter();
        input.focus();
    };
    input?.addEventListener('input', filter);
    clear?.addEventListener('click', clearSearch);
    reset?.addEventListener('click', clearSearch);

    revealOnScroll(page.querySelectorAll('.sm-reveal'), 'is-visible', { rootMargin: '0px 0px -45px', fallbackVisible: true });
}
