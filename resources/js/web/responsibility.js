/* Social responsibility page: photo lightbox with previous / next. */
import { createLightbox } from './lightbox';

export function initResponsibility() {
    const page = document.querySelector('.rp-page');
    const dialog = page?.querySelector('.rp-lightbox');
    if (!dialog) {
        return;
    }
    const buttons = [...page.querySelectorAll('[data-rp-photo]')];
    const lightbox = createLightbox(dialog, {
        count: buttons.length,
        prev: dialog.querySelector('[data-rp-step="-1"]'),
        next: dialog.querySelector('[data-rp-step="1"]'),
        render: (index) => {
            const original = buttons[index].querySelector('img');
            const image = dialog.querySelector('img');
            image.src = original.getAttribute('src');
            image.alt = original.alt;
            dialog.querySelector('[aria-live]').textContent = `${index + 1} / ${buttons.length}`;
        },
    });

    buttons.forEach((button, index) => {
        button.onclick = () => lightbox.open(index, button);
    });
}
