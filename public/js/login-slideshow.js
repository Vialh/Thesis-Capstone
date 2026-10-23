(() => {
    const gallery = document.querySelector('.print-gallery');
    if (!gallery) return;
    const slides = [...gallery.querySelectorAll('[data-print-slide]')];
    const dots = [...gallery.querySelectorAll('[data-print-dot]')];
    const pause = gallery.querySelector('[data-print-pause]');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const desktop = matchMedia('(min-width: 681px)');
    let active = 0;
    let enabled = !motion.matches;
    let hovered = false;
    let timer;

    function schedule() {
        clearTimeout(timer);
        pause.textContent = enabled ? 'Pause slideshow' : 'Play slideshow';
        pause.setAttribute('aria-label', pause.textContent);
        gallery.classList.toggle('is-playing', enabled && !hovered && !document.hidden && desktop.matches && !gallery.contains(document.activeElement));
        if (gallery.classList.contains('is-playing')) timer = setTimeout(() => show((active + 1) % slides.length), 4500);
    }

    function show(index) {
        active = index;
        slides.forEach((slide, position) => {
            slide.classList.toggle('is-active', position === active);
            slide.classList.toggle('is-past', position < active);
        });
        dots.forEach((dot, position) => dot.setAttribute('aria-pressed', String(position === active)));
        schedule();
    }

    dots.forEach((dot, index) => dot.addEventListener('click', () => show(index)));
    pause.addEventListener('click', () => { enabled = !enabled; schedule(); });
    gallery.addEventListener('mouseenter', () => { hovered = true; schedule(); });
    gallery.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    gallery.addEventListener('focusin', schedule);
    gallery.addEventListener('focusout', () => queueMicrotask(schedule));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', () => { enabled = !motion.matches; schedule(); });
    desktop.addEventListener('change', schedule);
    window.addEventListener('pagehide', () => clearTimeout(timer));
    window.addEventListener('pageshow', schedule);
    schedule();
})();
