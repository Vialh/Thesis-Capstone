(() => {
    const clock = document.querySelector('[data-dashboard-clock]');
    const date = clock.querySelector('[data-dashboard-date]');
    const time = clock.querySelector('[data-dashboard-time]');
    const timeZone = clock.dataset.timeZone;

    const dateFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone,
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });
    const timeFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone,
        hour: 'numeric',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
    });

    function updateClock() {
        const now = new Date();
        clock.dateTime = now.toISOString();
        date.textContent = dateFormatter.format(now);
        time.textContent = timeFormatter.format(now);
    }

    updateClock();
    window.setInterval(updateClock, 1000);
})();
