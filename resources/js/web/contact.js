/* Contact page: copy the address and scroll to the map. Texts come from data attributes of the copy button. */
export function initContact() {
    const page = document.querySelector('.ct-page');
    if (!page) {
        return;
    }
    const byId = (id) => document.getElementById(id);

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-ct-scroll]').forEach((button) => {
        button.onclick = () => byId(button.dataset.ctScroll)?.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth', block: 'start' });
    });

    const copy = byId('ct-copy-address');
    if (!copy) {
        return;
    }
    copy.onclick = async () => {
        const status = byId('ct-copy-status');
        try {
            const company = document.querySelector('.ct-address h3').textContent.trim();
            const address = byId('ct-address-text').innerText.trim();
            await navigator.clipboard.writeText(company + '\n' + address);
            status.textContent = copy.dataset.copied;
        } catch {
            status.textContent = copy.dataset.failed;
        }
    };
}
