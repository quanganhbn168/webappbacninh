// Softens the mouse wheel. Only with a mouse or trackpad: a finger already moves the page smoothly,
// so phones never download it. Loaded once the page is ready, and never for people who asked their
// system for less motion.
const OWN_SCROLL = '.modal, .offcanvas, .dropdown-menu, .toc-float, .site-mega, dialog';

export function initSmoothScroll() {
    if (!matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)').matches) return;

    const start = async () => {
        const { default: Lenis } = await import('lenis');
        const lenis = new Lenis({
            autoRaf: true,
            anchors: true,
            lerp: .14,
            stopInertiaOnNavigate: true,
            prevent: node => node.matches?.(OWN_SCROLL),
        });
        // A key pressed while the wheel is still running out takes over at once.
        window.addEventListener('keydown', () => { if (lenis.isScrolling === 'smooth') lenis.reset(); }, { capture: true });
        // An open dialog holds the page still; so must the wheel.
        document.addEventListener('show.bs.modal', () => lenis.stop());
        document.addEventListener('hidden.bs.modal', () => lenis.start());
        document.addEventListener('show.bs.offcanvas', () => lenis.stop());
        document.addEventListener('hidden.bs.offcanvas', () => lenis.start());
    };

    if (document.readyState === 'complete') start();
    else window.addEventListener('load', start, { once: true });
}
