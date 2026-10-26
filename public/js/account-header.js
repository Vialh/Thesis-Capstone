(() => {
    const profile = document.querySelector('.workspace-header-actions .account-menu');
    const menu = document.getElementById('notificationMenu');
    const toggle = document.getElementById('notificationToggle');
    function closeNotifications() {
        menu?.classList.remove('open');
        toggle?.setAttribute('aria-expanded', 'false');
    }
    toggle?.addEventListener('click', () => {
        const open = menu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
        if (open && profile) profile.open = false;
    });
    profile?.addEventListener('toggle', () => { if (profile.open) closeNotifications(); });
    document.addEventListener('click', event => {
        if (menu && !menu.contains(event.target)) closeNotifications();
        if (profile && !profile.contains(event.target)) profile.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (menu?.classList.contains('open')) { closeNotifications(); toggle.focus(); }
        if (profile?.open) { profile.open = false; profile.querySelector('summary').focus(); }
    });
})();
