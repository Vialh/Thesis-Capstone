(() => {
    const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

    // A group keeps the stock confirmation and its "Just updated" card in sync.
    const group = (elements, {autoDismiss = true} = {}) => {
        const notices = elements.filter(Boolean);
        const animations = new Map();
        let timer, dismissing = false;
        const pause = () => clearTimeout(timer);
        const interacting = () => notices.some(element => !element.hidden &&
            (element.matches(':hover') || element.contains(document.activeElement)));
        const cancelAnimations = () => {
            animations.forEach(animation => animation.cancel());
            animations.clear();
        };
        const dismiss = () => {
            pause();
            if (dismissing) return;
            dismissing = true;
            const opacity = new Map(notices.map(element => [element, getComputedStyle(element).opacity]));
            cancelAnimations();
            notices.forEach(element => {
                if (element.hidden) return;
                const finish = () => {
                    element.hidden = true;
                    animations.get(element)?.cancel();
                    animations.delete(element);
                };
                if (reducedMotion()) { finish(); return; }
                const style = getComputedStyle(element);
                const expanded = {
                    opacity: opacity.get(element), height: `${element.getBoundingClientRect().height}px`,
                    paddingTop: style.paddingTop, paddingBottom: style.paddingBottom,
                    marginTop: style.marginTop, marginBottom: style.marginBottom,
                    borderTopWidth: style.borderTopWidth, borderBottomWidth: style.borderBottomWidth,
                };
                const animation = element.animate([
                    {...expanded, offset: 0},
                    {...expanded, opacity: 0, offset: 0.6},
                    {opacity: 0, height: '0px', paddingTop: '0px', paddingBottom: '0px',
                        marginTop: '0px', marginBottom: '0px', borderTopWidth: '0px', borderBottomWidth: '0px'},
                ], {duration: 600, easing: 'ease', fill: 'forwards'});
                animations.set(element, animation);
                animation.onfinish = finish;
            });
        };
        const schedule = () => {
            pause();
            if (!autoDismiss || dismissing || interacting() || notices.every(element => element.hidden)) return;
            timer = setTimeout(dismiss, 6000);
        };
        const show = () => {
            pause();
            cancelAnimations();
            dismissing = false;
            notices.forEach(element => {
                element.hidden = false;
                if (reducedMotion()) return;
                const animation = element.animate([{opacity: 0}, {opacity: 1}], {duration: 320, easing: 'ease-out'});
                animations.set(element, animation);
                animation.onfinish = () => animations.delete(element);
            });
            schedule();
        };
        notices.forEach(element => {
            element.addEventListener('mouseenter', pause);
            element.addEventListener('mouseleave', schedule);
            element.addEventListener('focusin', pause);
            element.addEventListener('focusout', () => setTimeout(schedule, 0));
        });
        return {show, dismiss};
    };

    window.WorkspaceFeedback = {group};
    document.querySelectorAll('.flash, [data-feedback]').forEach(element => {
        // Validation messages fade in but remain available while correcting a form.
        const autoDismiss = element.dataset.feedback === 'auto' ||
            !element.matches('.error, [role="alert"], [data-feedback="persistent"]');
        if (!element.hasAttribute('role')) element.setAttribute('role', autoDismiss ? 'status' : 'alert');
        const feedback = group([element], {autoDismiss});
        if (!element.hidden) feedback.show();
    });
})();
