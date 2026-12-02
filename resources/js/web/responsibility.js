/* Social responsibility page: photo lightbox with previous / next. */
export function initResponsibility() {
    const page = document.querySelector('.rp-page');
    const dialog = page?.querySelector('.rp-lightbox');
    if (!dialog) {
        return;
    }
    const buttons = [...page.querySelectorAll('[data-rp-photo]')];
    let current = 0;
    let trigger;

    const show = (index) => {
        current = (index + buttons.length) % buttons.length;
        const original = buttons[current].querySelector('img');
        const image = dialog.querySelector('img');
        image.src = original.getAttribute('src');
        image.alt = original.alt;
        dialog.querySelector('[aria-live]').textContent = `${current + 1} / ${buttons.length}`;
        dialog.querySelectorAll('[data-rp-step]').forEach((button) => {
            button.hidden = buttons.length < 2;
        });
    };

    buttons.forEach((button, index) => {
        button.onclick = () => {
            trigger = button;
            show(index);
            dialog.showModal();
        };
    });
    dialog.querySelectorAll('[data-rp-step]').forEach((button) => {
        button.onclick = () => show(current + Number(button.dataset.rpStep));
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            event.preventDefault();
            show(current + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) {
                dialog.close();
            }
        }
    });
    dialog.addEventListener('close', () => trigger?.focus());
}
