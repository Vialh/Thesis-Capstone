(() => {
    const profile = document.querySelector('.workspace-header-actions .account-menu');
    const menu = document.getElementById('notificationMenu');
    const toggle = document.getElementById('notificationToggle');
    const readForm = menu?.querySelector('.mark-all-read');
    readForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const link = readForm.querySelector('button');
        if (link.disabled) return;
        const status = readForm.querySelector('.notification-read-status');
        link.disabled = true;
        status.textContent = 'Marking notifications as read…';
        try {
            const response = await fetch(readForm.action, {
                method: 'POST',
                headers: {Accept: 'application/json', 'X-CSRF-TOKEN': readForm.querySelector('[name="_token"]').value},
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Could not mark notifications as read. Please try again.');
            menu.querySelector('.notification-count')?.remove();
            menu.querySelectorAll('.notification-item.unread').forEach(item => item.classList.remove('unread'));
            link.textContent = 'All notifications read';
            status.textContent = 'All notifications marked as read.';
        } catch (error) {
            status.textContent = 'Could not mark notifications as read. Please try again.';
            link.disabled = false;
        }
    });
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
