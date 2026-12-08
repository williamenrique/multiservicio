(function (global) {
    'use strict';

    const EMAIL_ERROR = 'Ingrese un correo electrónico válido.';
    const PASSWORD_RULE = 'Use al menos 6 caracteres, una mayúscula y uno de estos símbolos: #, $, @ o *.';
    const PASSWORD_LEVELS = {
        debil: { label: 'Débil', color: '#b45309' },
        media: { label: 'Media', color: '#1d4ed8' },
        fuerte: { label: 'Fuerte', color: '#15803d' }
    };

    function isValidEmail(value) {
        if (typeof value !== 'string') return false;
        const email = value.trim();
        if (!email || email.length > 254) return false;

        const probe = document.createElement('input');
        probe.type = 'email';
        probe.value = email;
        return probe.checkValidity();
    }

    function isValidEmailList(value) {
        if (typeof value !== 'string') return false;
        const emails = value.split(/[;,]+/).map(email => email.trim()).filter(Boolean);
        return emails.length > 0 && emails.every(isValidEmail);
    }

    function analyzePassword(value) {
        const password = typeof value === 'string' ? value : '';
        const length = Array.from(password).length;
        const hasUppercase = /\p{Lu}/u.test(password);
        const hasLowercase = /\p{Ll}/u.test(password);
        const hasNumber = /\p{N}/u.test(password);
        const hasAllowedSymbol = /[#$@*]/.test(password);
        const errors = [];

        if (length < 6) errors.push('Debe tener al menos 6 caracteres.');
        if (!hasUppercase) errors.push('Debe incluir al menos una letra mayúscula.');
        if (!hasAllowedSymbol) errors.push('Debe incluir al menos uno de estos caracteres especiales: #, $, @ o *.');

        let strength = 'debil';
        if (!errors.length && length >= 8) strength = 'media';
        if (!errors.length && length >= 12
            && [hasUppercase, hasLowercase, hasNumber, hasAllowedSymbol].filter(Boolean).length >= 3) {
            strength = 'fuerte';
        }

        return { valid: errors.length === 0, strength, errors };
    }

    function updateEmail(input) {
        const value = input.value.trim();
        input.setCustomValidity(!value
            ? ''
            : (isValidEmail(value) ? '' : EMAIL_ERROR));
    }

    function updateEmailList(input) {
        const value = input.value.trim();
        input.setCustomValidity(!value
            ? ''
            : (isValidEmailList(value) ? '' : 'Revise los correos; sepárelos con coma o punto y coma.'));
    }

    function updatePassword(input) {
        const value = input.value;
        const optional = input.dataset.passwordPolicy === 'optional';
        const meter = input._passwordMeter;

        if (!value && optional) {
            input.setCustomValidity('');
            if (meter) {
                meter.textContent = 'Opcional: deje vacío para conservar la contraseña actual.';
                meter.style.color = '#64748b';
            }
            return;
        }

        const result = analyzePassword(value);
        const required = input.required || input.dataset.passwordPolicy === 'required';
        const errors = !value && required ? ['La contraseña es obligatoria.'] : result.errors;
        input.setCustomValidity(errors.join(' '));

        if (meter) {
            const level = PASSWORD_LEVELS[result.strength];
            meter.textContent = value
                ? `Fortaleza: ${level.label}${errors.length ? `. ${PASSWORD_RULE}` : '.'}`
                : PASSWORD_RULE;
            meter.style.color = errors.length && value ? '#b91c1c' : level.color;
        }
    }

    function attachPasswordMeter(input) {
        if (input.dataset.passwordMeterAttached === 'true') return;
        input.dataset.passwordMeterAttached = 'true';

        const meter = document.createElement('small');
        meter.setAttribute('aria-live', 'polite');
        meter.style.display = 'block';
        meter.style.marginTop = '6px';
        meter.style.fontSize = '12px';
        meter.style.lineHeight = '1.4';
        input.insertAdjacentElement('afterend', meter);
        input._passwordMeter = meter;
        updatePassword(input);
    }

    function updateInput(input) {
        if (input.matches('input[type="email"]')) updateEmail(input);
        if (input.hasAttribute('data-email-list')) updateEmailList(input);
        if (input.hasAttribute('data-password-policy')) {
            attachPasswordMeter(input);
            updatePassword(input);
        }
    }

    function validateForm(form) {
        const fields = form.querySelectorAll('input[type="email"], [data-email-list], [data-password-policy]');
        for (const input of fields) {
            updateInput(input);
            if (!input.checkValidity()) {
                input.reportValidity();
                return false;
            }
        }
        return true;
    }

    global.AppValidation = {
        isValidEmail,
        isValidEmailList,
        analyzePassword,
        validateForm
    };

    document.addEventListener('input', event => {
        if (event.target instanceof HTMLInputElement) updateInput(event.target);
    });
    document.addEventListener('change', event => {
        if (event.target instanceof HTMLInputElement) updateInput(event.target);
    });
    document.addEventListener('submit', event => {
        if (!validateForm(event.target)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    function initialize(root) {
        root.querySelectorAll('input[type="email"], [data-email-list], [data-password-policy]')
            .forEach(updateInput);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initialize(document));
    } else {
        initialize(document);
    }

    const observer = new MutationObserver(records => {
        records.forEach(record => {
            record.addedNodes.forEach(node => {
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (node.matches('input[type="email"], [data-email-list], [data-password-policy]')) {
                    updateInput(node);
                }
                initialize(node);
            });
        });
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
})(window);
