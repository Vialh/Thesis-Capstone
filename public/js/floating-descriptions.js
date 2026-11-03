(() => {
    let active, closeTimer, restoringFocus = false;
    const triggerFor = target => target.closest?.('[data-floating-description] .description-trigger');
    const withinActive = node => node instanceof Node && (active?.trigger.contains(node) || active?.panel.contains(node));
    const cancelClose = () => clearTimeout(closeTimer);
    const close = (restoreFocus = false) => {
        cancelClose();
        if (!active) return;
        const {trigger, panel, placeholder} = active;
        active = null;
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (placeholder.isConnected) placeholder.replaceWith(panel);
        else panel.remove();
        if (restoreFocus && trigger.isConnected) {
            restoringFocus = true;
            trigger.focus();
            restoringFocus = false;
        }
    };
    const position = () => {
        if (!active) return;
        const {trigger, panel} = active;
        if (!trigger.isConnected || !trigger.getClientRects().length) { close(); return; }
        const anchor = trigger.getBoundingClientRect();
        if (anchor.bottom < 0 || anchor.top > innerHeight || anchor.right < 0 || anchor.left > innerWidth) { close(); return; }
        const margin = 12, gap = 8;
        const height = panel.offsetHeight, width = panel.offsetWidth;
        const left = Math.max(margin, Math.min(anchor.left, innerWidth - width - margin));
        const below = innerHeight - anchor.bottom - gap - margin;
        const above = anchor.top - gap - margin;
        const top = below >= height || below >= above ? anchor.bottom + gap : anchor.top - height - gap;
        panel.style.left = `${left}px`;
        panel.style.top = `${Math.max(margin, Math.min(top, innerHeight - height - margin))}px`;
    };
    const open = trigger => {
        cancelClose();
        if (active?.trigger === trigger) return;
        close();
        const panel = document.getElementById(trigger.getAttribute('aria-controls'));
        if (!panel) return;
        const placeholder = document.createComment('floating description');
        panel.replaceWith(placeholder);
        document.body.append(panel);
        active = {trigger, panel, placeholder, pinned: false};
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        position();
    };
    const scheduleClose = () => {
        cancelClose();
        if (!active || active.pinned) return;
        closeTimer = setTimeout(() => {
            if (!withinActive(document.activeElement)) close();
        }, 160);
    };
    document.addEventListener('pointerover', event => {
        if (event.pointerType === 'touch') return;
        const trigger = triggerFor(event.target);
        if (trigger && !trigger.closest('[data-description-click-only]')) open(trigger);
        else if (active?.panel.contains(event.target)) cancelClose();
    });
    document.addEventListener('pointerout', event => {
        if (withinActive(event.target) && !withinActive(event.relatedTarget)) scheduleClose();
    });
    document.addEventListener('focusin', event => {
        if (restoringFocus) return;
        const trigger = triggerFor(event.target);
        if (trigger && !trigger.closest('[data-description-click-only]')) open(trigger);
        else if (withinActive(event.target)) cancelClose();
        else close();
    });
    document.addEventListener('focusout', event => {
        if (withinActive(event.target) && !withinActive(event.relatedTarget)) {
            cancelClose();
            closeTimer = setTimeout(() => { if (!withinActive(document.activeElement)) close(); }, 0);
        }
    });
    document.addEventListener('click', event => {
        const trigger = triggerFor(event.target);
        if (trigger) {
            if (active?.trigger === trigger && active.pinned) close();
            else {
                open(trigger);
                if (active) {
                    active.pinned = true;
                    if (event.detail === 0) active.panel.focus();
                }
            }
        } else if (active?.panel.contains(event.target)) {
            if (event.target.closest('.description-close')) close(true);
        } else close();
    });
    document.addEventListener('keydown', event => {
        const trigger = triggerFor(event.target);
        if (event.key === 'ArrowDown' && trigger) {
            event.preventDefault();
            open(trigger);
            if (active) { active.pinned = true; active.panel.focus(); }
        }
        if (event.key === 'Escape' && active) {
            event.preventDefault();
            event.stopPropagation();
            close(withinActive(document.activeElement));
        }
    }, true);
    window.addEventListener('resize', position);
    window.addEventListener('scroll', position, true);
    window.addEventListener('pagehide', () => close());
    // Catalog searches and background updates may replace the currently open item.
    new MutationObserver(() => { if (active && !active.trigger.isConnected) close(); }).observe(document.body, {childList: true, subtree: true});
})();
