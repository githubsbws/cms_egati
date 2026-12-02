/* Business pages: scroll to the list, filter cards, switch Hou Ju project panels, reveal on scroll. Texts come from data attributes. */
export function initBusiness() {
    if (!document.querySelector('.biz-page')) {
        return;
    }
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelector('[data-biz-discover]')?.addEventListener('click', () => {
        document.getElementById('biz-list')?.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth' });
    });

    const filterBar = document.querySelector('.biz-filter');
    document.querySelectorAll('[data-biz-filter]').forEach((button) => {
        button.onclick = () => {
            const key = button.dataset.bizFilter;
            let count = 0;
            document.querySelectorAll('[data-biz-filter]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            document.querySelectorAll('.biz-card-grid > .biz-card').forEach((card) => {
                card.hidden = key !== 'all' && card.dataset.bizType !== key;
                if (!card.hidden) {
                    count++;
                    card.classList.add('biz-visible');
                }
            });
            const template = count === 1 ? filterBar.dataset.showingOne : filterBar.dataset.showing;
            document.querySelector('.biz-result').textContent = template.replace(':count', String(count));
        };
    });

    document.querySelectorAll('[data-biz-project]').forEach((button) => {
        button.onclick = () => {
            document.querySelectorAll('[data-biz-project]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            document.querySelectorAll('[data-biz-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.bizPanel !== button.dataset.bizProject;
            });
        };
    });

    if (!reduced && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('biz-visible');
                observer.unobserve(entry.target);
            }
        }), { threshold: 0.08 });
        document.querySelectorAll('.biz-reveal').forEach((el) => {
            el.classList.add('biz-animate');
            observer.observe(el);
        });
    }
}
