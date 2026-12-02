/* Contact page: form checks before sending, message counter, copy address, scroll to the map. Error texts come from data attributes of the form. */
export function initContact() {
    const form = document.getElementById('ct-form');
    if (!form) {
        return;
    }
    const byId = (id) => document.getElementById(id);
    const feedback = byId('ct-feedback');
    const required = ['name', 'email', 'topic', 'message'];

    const validate = (key) => {
        const el = byId('ct-' + key);
        const valid = Boolean(el.value.trim()) && el.checkValidity();
        el.setAttribute('aria-invalid', String(!valid));
        byId('ct-' + key + '-error').textContent = valid ? '' : form.dataset['err' + key[0].toUpperCase() + key.slice(1)];

        return valid;
    };

    form.addEventListener('submit', (event) => {
        feedback.hidden = true;
        const invalid = required.filter((key) => !validate(key));
        if (invalid.length) {
            event.preventDefault();
            byId('ct-' + invalid[0]).focus();
        }
    });
    form.addEventListener('input', (event) => {
        const key = event.target.id.replace('ct-', '');
        if (required.includes(key) && event.target.getAttribute('aria-invalid') === 'true') {
            validate(key);
        }
        if (key === 'message') {
            byId('ct-message-count').textContent = event.target.value.length.toLocaleString('en-GB') + ' / 2,000';
        }
    });
    form.addEventListener('reset', () => {
        feedback.hidden = true;
        required.forEach((key) => {
            byId('ct-' + key).removeAttribute('aria-invalid');
            byId('ct-' + key + '-error').textContent = '';
        });
        byId('ct-message-count').textContent = '0 / 2,000';
    });
    if (!feedback.hidden) {
        feedback.focus();
    }

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-ct-scroll]').forEach((button) => {
        button.onclick = () => byId(button.dataset.ctScroll)?.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth', block: 'start' });
    });

    const copy = byId('ct-copy-address');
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
