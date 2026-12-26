// Hides the sticky header while the page scrolls down and shows it again on any scroll up.
// It stays visible near the top, while a dropdown or the mobile menu is open, and on keyboard focus.
const THRESHOLD = 8; // px of travel before the header reacts, so small jitters are ignored

export function initHeader() {
    const header = document.querySelector('.site-header');
    if (!header) return;

    // Sticky columns, anchor offsets and the hidden position follow the height the content gives.
    new ResizeObserver(() => {
        document.documentElement.style.setProperty('--header-height', `${header.offsetHeight}px`);
    }).observe(header, { box: 'border-box' });

    let lastY = window.scrollY;
    let pending = false;

    const update = () => {
        pending = false;
        const y = window.scrollY;
        if (Math.abs(y - lastY) < THRESHOLD) return;

        const menuOpen = header.querySelector('.dropdown-menu.show, .offcanvas.show, .offcanvas.showing');
        header.classList.toggle('is-hidden', y > lastY && y > header.offsetHeight && !menuOpen);
        lastY = y;
    };

    window.addEventListener('scroll', () => {
        if (pending) return;
        pending = true;
        requestAnimationFrame(update);
    }, { passive: true });

    header.addEventListener('focusin', () => header.classList.remove('is-hidden'));

    // In the phone menu the whole row opens its list, not only the small arrow; the list ends with
    // a link to the page itself.
    const wide = window.matchMedia('(min-width: 1200px)');
    header.querySelectorAll('.site-nav__dropdown > .nav-link').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (wide.matches) return;
            event.preventDefault();
            event.stopPropagation(); // Bootstrap closes open lists on a click that reaches the document
            link.parentElement.querySelector('.site-nav__toggle').click();
        });
    });
    // Opening one list closes the one above it, which would carry the tapped row off the screen.
    header.addEventListener('shown.bs.dropdown', (event) => {
        const row = event.target.closest('.nav-item')?.querySelector('.nav-link');
        // On the next frame, once the other list is closed too.
        if (row && !wide.matches) requestAnimationFrame(() => row.scrollIntoView({ block: 'nearest' }));
    });
}
