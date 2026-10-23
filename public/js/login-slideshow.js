(() => {
    const gallery = document.querySelector('.print-gallery');
    if (!gallery) return;
    const slides = [...gallery.querySelectorAll('[data-print-slide]')];
    const dots = [...gallery.querySelectorAll('[data-print-dot]')];
    const pause = gallery.querySelector('[data-print-pause]');
    const desktop = matchMedia('(min-width: 681px)');
    let active = 0;
    let enabled = true;
    let timer;

    function schedule() {
        clearTimeout(timer);
        pause.textContent = enabled ? 'Pause slideshow' : 'Play slideshow';
        pause.setAttribute('aria-label', pause.textContent);
        gallery.classList.toggle('is-playing', enabled && !document.hidden && desktop.matches);
        if (gallery.classList.contains('is-playing')) timer = setTimeout(() => show((active + 1) % slides.length), 3500);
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
    document.addEventListener('visibilitychange', schedule);
    desktop.addEventListener('change', schedule);
    window.addEventListener('pagehide', () => clearTimeout(timer));
    window.addEventListener('pageshow', schedule);
    schedule();
})();
