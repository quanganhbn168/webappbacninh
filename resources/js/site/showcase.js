// Sites we built, shown one after another in a browser and a phone (<x-showcase>).
// Each page scrolls down slowly, then the next site takes its place. Visitors who ask for
// less motion get still pages and change site themselves.
const REST = 900; // the top of the page stays still before it starts to move
const SCROLL = 8000;

export function initShowcase() {
    const root = document.querySelector('[data-showcase]');
    if (!root) return;

    const picks = [...root.querySelectorAll('[data-showcase-pick]')];
    const address = root.querySelector('[data-showcase-address]');
    const pauseButton = root.querySelector('[data-showcase-pause]');
    const openings = root.querySelectorAll('[data-showcase-opening]');
    const pagesOf =(index) => [...root.querySelectorAll(`[data-showcase-page="${index}"]`)];
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let current = 0;
    let request = 0;
    let running = [];
    let paused = false;
    let onScreen = false;

    const load = (index) => Promise.all(pagesOf(index).map((image) => {
        if (image.dataset.srcset) image.srcset = image.dataset.srcset;
        if (image.dataset.src) image.src = image.dataset.src;
        delete image.dataset.srcset;
        delete image.dataset.src;
        return image.decode();
    }));

    const syncMotion = () => running.forEach((motion) => (paused || !onScreen ? motion.pause() : motion.play()));

    const scrollPages = () => {
        running.forEach((motion) => motion.cancel());
        running = [];
        if (still) return;
        running = pagesOf(current).map((image) => {
            const distance = image.offsetHeight - image.parentElement.offsetHeight;
            return image.animate(
                [{ transform: 'none' }, { transform: `translateY(-${Math.max(distance, 0)}px)` }],
                { delay: REST, duration: SCROLL, endDelay: 800, easing: 'ease-in-out', fill: 'both' },
            );
        });
        running[0].onfinish = () => show((current + 1) % picks.length);
        syncMotion();
    };

    async function show(index) {
        const mine = ++request;
        try {
            await load(index);
        } catch {
            return; // the picture did not arrive: stay on the site already shown
        }
        if (mine !== request) return;

        current = index;
        root.querySelectorAll('[data-showcase-page]').forEach((image) => {
            image.classList.toggle('is-active', Number(image.dataset.showcasePage) === index);
        });
        picks.forEach((pick, position) => pick.setAttribute('aria-pressed', String(position === index)));
        address.textContent = picks[index].dataset.address;
        setTimeout(() => openings.forEach((image) => { image.hidden = true; }), 700); // once faded over
        scrollPages();
    }

    picks.forEach((pick, index) => pick.addEventListener('click', () => show(index)));

    pauseButton.hidden = still;
    pauseButton.addEventListener('click', () => {
        paused = !paused;
        pauseButton.setAttribute('aria-pressed', String(paused));
        syncMotion();
    });

    // On a phone the floating contact buttons would sit on top of the pictures: tuck them away meanwhile.
    const floating = document.querySelector('.floating-actions');
    new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        syncMotion();
        floating?.classList.toggle('is-tucked', onScreen);
    }, { threshold: 0.15 }).observe(root.querySelector('.showcase__stage'));

    // The page opens with the first screen only; the long picture to scroll comes once all else is in.
    const start = () => {
        root.classList.add('is-ready');
        if (!still) setTimeout(() => { if (request === 0) show(0); }, 1200);
    };
    if (document.readyState === 'complete') start();
    else window.addEventListener('load', start, { once: true });
}
