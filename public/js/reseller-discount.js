(() => {
    const input = document.getElementById('shop_discount');
    if (!input) return;

    const validate = () => {
        const value = input.value;
        let message = '';
        if (value && !/^[0-9]+(?:\.[0-9]{1,2})?$/.test(value)) {
            message = 'Enter numbers only, with up to two decimal places.';
        } else if (value && Number(value) <= 1) {
            message = 'The reseller discount must be greater than 1%.';
        } else if (value && Number(value) > 100) {
            message = 'The reseller discount must not exceed 100%.';
        }
        input.setCustomValidity(message);
    };
    input.addEventListener('beforeinput', event => {
        if (event.data && /[^0-9.]/.test(event.data)) event.preventDefault();
    });
    input.addEventListener('input', () => {
        // Also covers pasted or dropped text on browsers without beforeinput support.
        input.value = input.value.replace(/[^0-9.]/g, '');
        validate();
    });
    validate();
})();
