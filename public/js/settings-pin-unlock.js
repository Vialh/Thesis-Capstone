(() => {
    const form = document.querySelector('.pin-unlock-panel form');
    if (!form) return;
    const pin = form.querySelector('[name="pin"]');
    const button = form.querySelector('button[type="submit"]');
    const sync = () => { button.disabled = !/^[0-9]{6}$/.test(pin.value); };
    pin.addEventListener('input', sync);
    pin.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    form.addEventListener('submit', event => {
        sync();
        if (button.disabled) event.preventDefault();
    });
    sync();
})();
