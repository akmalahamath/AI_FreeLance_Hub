/**
 * TalentAI - Client-Side Form Validation
 */
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('form[data-validate="true"]');

    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            let valid = true;

            form.querySelectorAll('.field-error').forEach(function (err) {
                err.textContent = '';
            });
            form.querySelectorAll('.is-invalid').forEach(function (el) {
                el.classList.remove('is-invalid');
            });

            const fields = form.querySelectorAll('input, select, textarea');
            fields.forEach(function (field) {
                if (field.offsetParent === null) {
                    return; // Skip hidden role-specific fields
                }
                const value = field.value.trim();
                const label = field.getAttribute('data-label') || field.name;
                let message = '';

                if (field.required && value === '') {
                    message = label + ' is required.';
                } else if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                    message = 'Please enter a valid email address.';
                } else if (field.type === 'number' && value !== '') {
                    const num = parseFloat(value);
                    const min = field.min !== '' ? parseFloat(field.min) : null;
                    const max = field.max !== '' ? parseFloat(field.max) : null;
                    if (Number.isNaN(num)) {
                        message = label + ' must be a valid number.';
                    } else if (min !== null && num < min) {
                        message = label + ' must be at least ' + min + '.';
                    } else if (max !== null && num > max) {
                        message = label + ' cannot exceed ' + max + '.';
                    }
                } else if (field.minLength > 0 && value !== '' && value.length < field.minLength) {
                    message = label + ' must be at least ' + field.minLength + ' characters.';
                }

                if (field.id === 'confirmPassword' && value !== '') {
                    const pw = document.getElementById('regPassword');
                    if (pw && pw.value !== field.value) {
                        message = 'Passwords do not match.';
                    }
                }

                if (message !== '') {
                    valid = false;
                    field.classList.add('is-invalid');
                    const group = field.closest('.form-group');
                    const errEl = group ? group.querySelector('.field-error') : null;
                    if (errEl) {
                        errEl.textContent = message;
                    }
                }
            });

            if (!valid) {
                event.preventDefault();
            }
        });
    });
});
