// Checks the form in the browser, then the server checks it again.
// The browser check can be skipped, so it is only a convenience.

function showError(form, name, message) {
    var slot = form.querySelector('[data-error-for="' + name + '"]');
    var field = form.querySelector('[name="' + name + '"]');
    if (slot) {
        slot.textContent = message;
    }
    if (field) {
        if (message) {
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.removeAttribute('aria-invalid');
        }
    }
}

document.querySelectorAll('form[data-validate="product"]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        var name = form.name.value.trim();
        var price = form.price.value.trim();
        var quantity = form.quantity_available.value.trim();
        var taken = [];
        var ok = true;

        try {
            taken = JSON.parse(form.getAttribute('data-names') || '[]');
        } catch (error) {
            taken = [];
        }

        showError(form, 'name', '');
        showError(form, 'price', '');
        showError(form, 'quantity_available', '');

        if (name === '') {
            showError(form, 'name', 'Name is required.');
            ok = false;
        } else if (name.length > 100) {
            showError(form, 'name', 'Name must be 100 characters or fewer.');
            ok = false;
        } else if (taken.some(function (existing) { return String(existing).toLowerCase() === name.toLowerCase(); })) {
            showError(form, 'name', 'That name is already used.');
            ok = false;
        }

        if (price === '' || !/^(0|[1-9]\d{0,6})(\.\d{1,3})?$/.test(price) || Number(price) <= 0) {
            showError(form, 'price', 'Price must be greater than 0.');
            ok = false;
        }

        if (quantity === '' || !/^(0|[1-9]\d*)$/.test(quantity)) {
            showError(form, 'quantity_available', 'Quantity must be a whole number, 0 or more.');
            ok = false;
        }

        if (!ok) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('form[data-validate="purchase"]').forEach(function (form) {
    var output = document.querySelector('#total-preview');
    var stock = Number(form.getAttribute('data-stock') || '0');
    var price = form.getAttribute('data-price') || '0';

    function thousandths(value) {
        var parts = String(value).split('.');
        var whole = Number(parts[0] || '0');
        var fraction = (parts[1] || '').padEnd(3, '0').slice(0, 3);
        return (whole * 1000) + Number(fraction);
    }

    function formatMoney(totalThousandths) {
        var whole = Math.floor(totalThousandths / 1000);
        var fraction = String(totalThousandths % 1000).padStart(3, '0').replace(/0+$/, '');
        if (fraction.length === 1) {
            fraction += '0';
        }
        if (fraction === '') {
            fraction = '00';
        }
        return '$' + whole + '.' + fraction;
    }

    function updateTotal() {
        if (!output) {
            return;
        }
        var quantity = form.quantity.value.trim();
        if (!/^[1-9]\d*$/.test(quantity)) {
            output.textContent = '';
            return;
        }
        output.textContent = 'Total: ' + formatMoney(thousandths(price) * Number(quantity));
    }

    form.quantity.addEventListener('input', updateTotal);
    updateTotal();

    form.addEventListener('submit', function (event) {
        var quantity = form.quantity.value.trim();
        var message = '';

        if (quantity === '' || !/^[1-9]\d*$/.test(quantity)) {
            message = 'Enter a whole number of items.';
        } else if (Number(quantity) > stock) {
            message = 'Not enough items in stock.';
        } else if (Number(quantity) > 100) {
            message = 'You can buy at most 100 at a time.';
        }

        showError(form, 'quantity', message);
        if (message) {
            event.preventDefault();
        }
    });
});

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' && event.key !== ' ') {
        return;
    }

    var target = event.target;
    if (!target || typeof target.closest !== 'function') {
        return;
    }

    var control = null;
    if (target.matches('input, select, textarea') && event.key === 'Enter' && target.form) {
        control = target.form.querySelector('button, .button');
    } else {
        control = target.closest('button, .button');
    }

    if (!control) {
        return;
    }

    control.classList.add('is-pressed');
    window.setTimeout(function () {
        control.classList.remove('is-pressed');
    }, 180);
});
