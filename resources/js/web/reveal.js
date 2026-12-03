/* Shared "reveal on scroll": adds a class to each element the first time it enters the viewport. */

/**
 * @param {Iterable<Element>} elements
 * @param {string} visibleClass class added when the element is seen
 * @param {{prepareClass?: string, threshold?: number, rootMargin?: string, fallbackVisible?: boolean}} options
 *   prepareClass: added first (hides the element until seen); fallbackVisible: show everything when motion is reduced
 * @returns {IntersectionObserver|null}
 */
export function revealOnScroll(elements, visibleClass, options = {}) {
    const { prepareClass, threshold = 0.08, rootMargin = '0px', fallbackVisible = false } = options;
    const items = [...elements];
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        if (fallbackVisible) {
            items.forEach((el) => el.classList.add(visibleClass));
        }
        return null;
    }
    const observer = new IntersectionObserver(
        (entries) =>
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add(visibleClass);
                    observer.unobserve(entry.target);
                }
            }),
        { threshold, rootMargin },
    );
    items.forEach((el) => {
        if (prepareClass) {
            el.classList.add(prepareClass);
        }
        observer.observe(el);
    });

    return observer;
}
