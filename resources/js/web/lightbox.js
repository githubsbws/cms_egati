/* Shared photo lightbox on a native <dialog>: previous / next buttons, arrow keys, click outside to close, focus back to the opener. */

/**
 * @param {HTMLDialogElement} dialog
 * @param {{count: number, render: (index: number) => void, prev?: Element|null, next?: Element|null, closeButton?: Element|null}} options
 *   render(index) draws photo `index` (0-based) into the dialog
 * @returns {{open: (index: number, trigger?: HTMLElement) => void}}
 */
export function createLightbox(dialog, { count, render, prev, next, closeButton }) {
    let current = 0;
    let trigger;
    const show = (index) => {
        current = (index + count) % count;
        render(current);
    };

    [prev, next].forEach((button) => {
        if (button) {
            button.hidden = count < 2;
        }
    });
    if (prev) {
        prev.onclick = () => show(current - 1);
    }
    if (next) {
        next.onclick = () => show(current + 1);
    }
    if (closeButton) {
        closeButton.onclick = () => dialog.close();
    }
    dialog.addEventListener('keydown', (event) => {
        if (count > 1 && (event.key === 'ArrowRight' || event.key === 'ArrowLeft')) {
            event.preventDefault();
            show(current + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) {
            return;
        }
        const box = dialog.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => trigger?.focus());

    return {
        open(index, opener) {
            trigger = opener;
            show(index);
            dialog.showModal();
        },
    };
}
