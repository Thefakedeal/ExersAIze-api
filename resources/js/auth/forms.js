import { AuthError, login, register } from './client.js';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function valueOf(form, name) {
    const field = form.elements.namedItem(name);

    return field ? String(field.value ?? '') : '';
}

function validateLogin(form) {
    const errors = {};
    const email = valueOf(form, 'email').trim();
    const password = valueOf(form, 'password');

    if (!email) {
        errors.email = 'Enter your email address.';
    } else if (!EMAIL_PATTERN.test(email)) {
        errors.email = 'Enter a valid email address.';
    }

    if (!password) {
        errors.password = 'Enter your password.';
    }

    return errors;
}

function validateRegistration(form) {
    const errors = {};
    const name = valueOf(form, 'name').trim();
    const email = valueOf(form, 'email').trim();
    const password = valueOf(form, 'password');
    const confirmation = valueOf(form, 'password_confirmation');

    if (!name) {
        errors.name = 'Enter your full name.';
    }

    if (!email) {
        errors.email = 'Enter your email address.';
    } else if (!EMAIL_PATTERN.test(email)) {
        errors.email = 'Enter a valid email address.';
    }

    if (!password) {
        errors.password = 'Enter a password.';
    } else if (password.length < 8) {
        errors.password = 'Use at least 8 characters.';
    }

    if (!confirmation) {
        errors.password_confirmation = 'Confirm your password.';
    } else if (confirmation !== password) {
        errors.password_confirmation = 'Passwords do not match.';
    }

    return errors;
}

function findAlert(form) {
    return form.closest('[data-auth-card]')?.querySelector('[data-form-alert]') ?? null;
}

function showFormAlert(form, message) {
    const alert = findAlert(form);

    if (!alert) {
        return;
    }

    const messageElement = alert.querySelector('[data-form-alert-message]');

    if (messageElement) {
        messageElement.textContent = message;
    }

    alert.classList.remove('hidden');
}

function hideFormAlert(form) {
    const alert = findAlert(form);

    if (!alert) {
        return;
    }

    const messageElement = alert.querySelector('[data-form-alert-message]');

    if (messageElement) {
        messageElement.textContent = '';
    }

    alert.classList.add('hidden');
}

function clearFieldError(form, field) {
    const error = form.querySelector(`[data-field-error="${field}"]`);

    if (error) {
        error.textContent = '';
        error.classList.add('hidden');
    }

    const input = form.elements.namedItem(field);

    if (input instanceof HTMLElement) {
        input.removeAttribute('aria-invalid');
    }
}

function clearErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach((error) => {
        error.textContent = '';
        error.classList.add('hidden');
    });

    form.querySelectorAll('[aria-invalid="true"]').forEach((input) => {
        input.removeAttribute('aria-invalid');
    });

    hideFormAlert(form);
}

function showFieldErrors(form, errors) {
    let applied = 0;

    Object.entries(errors).forEach(([field, message]) => {
        const error = form.querySelector(`[data-field-error="${field}"]`);

        if (!error) {
            return;
        }

        error.textContent = message;
        error.classList.remove('hidden');

        const input = form.elements.namedItem(field);

        if (input instanceof HTMLElement) {
            input.setAttribute('aria-invalid', 'true');
        }

        applied += 1;
    });

    const firstInvalidField = Object.keys(errors).find((field) => form.elements.namedItem(field));

    if (firstInvalidField) {
        const input = form.elements.namedItem(firstInvalidField);

        if (input instanceof HTMLElement) {
            input.focus();
        }
    }

    return applied;
}

function setSubmitting(form, submitting) {
    form.dataset.submitting = submitting ? 'true' : 'false';

    const button = form.querySelector('[data-submit-button]');

    if (!button) {
        return;
    }

    const label = button.querySelector('[data-submit-label]');
    const spinner = button.querySelector('[data-spinner]');

    if (submitting) {
        button.dataset.defaultLabel = label?.textContent ?? '';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        if (label) {
            label.textContent = button.dataset.loadingText || 'Please wait…';
        }

        spinner?.classList.remove('hidden');

        return;
    }

    button.disabled = false;
    button.removeAttribute('aria-busy');

    if (label) {
        label.textContent = button.dataset.defaultLabel || '';
    }

    spinner?.classList.add('hidden');
}

function errorMessage(error) {
    if (error.status === 429) {
        return 'Too many attempts. Please wait a moment and try again.';
    }

    if (error.status >= 500) {
        return 'The server could not complete the request. Please try again.';
    }

    return error.message || 'Something went wrong. Please try again.';
}

async function handleSubmit(event) {
    event.preventDefault();

    const form = event.currentTarget;

    if (form.dataset.submitting === 'true') {
        return;
    }

    clearErrors(form);

    const errors = form.dataset.authMode === 'register'
        ? validateRegistration(form)
        : validateLogin(form);

    if (Object.keys(errors).length > 0) {
        showFieldErrors(form, errors);

        return;
    }

    setSubmitting(form, true);

    try {
        if (form.dataset.authMode === 'register') {
            await register({
                name: valueOf(form, 'name').trim(),
                email: valueOf(form, 'email').trim(),
                password: valueOf(form, 'password'),
                deviceName: 'web',
            });
        } else {
            const remember = form.elements.namedItem('remember');

            await login({
                email: valueOf(form, 'email').trim(),
                password: valueOf(form, 'password'),
                remember: remember instanceof HTMLInputElement && remember.checked,
                deviceName: 'web',
            });
        }

        window.location.assign(form.dataset.authRedirect || document.documentElement.dataset.homeUrl || '/');
    } catch (error) {
        if (error instanceof AuthError && Object.keys(error.errors).length > 0) {
            const applied = showFieldErrors(form, error.errors);

            if (applied === 0) {
                showFormAlert(form, errorMessage(error));
            }
        } else {
            showFormAlert(form, error instanceof AuthError
                ? errorMessage(error)
                : 'Something went wrong. Please try again.');
        }
    } finally {
        setSubmitting(form, false);
    }
}

function initForm(form) {
    form.addEventListener('submit', handleSubmit);

    form.addEventListener('input', (event) => {
        const input = event.target.closest('[name]');

        if (!input) {
            return;
        }

        clearFieldError(form, input.name);
        hideFormAlert(form);
    });
}

function initPasswordToggles(root = document) {
    root.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.target);

        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isHidden));
            button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            button.querySelector('[data-eye-icon]')?.classList.toggle('hidden', isHidden);
            button.querySelector('[data-eye-off-icon]')?.classList.toggle('hidden', !isHidden);
        });
    });
}

function initForgotPassword() {
    const trigger = document.querySelector('[data-forgot-password]');
    const note = document.querySelector('[data-forgot-password-note]');

    if (!trigger || !note) {
        return;
    }

    trigger.addEventListener('click', (event) => {
        event.preventDefault();

        const isHidden = note.classList.contains('hidden');

        note.classList.toggle('hidden', !isHidden);
        trigger.setAttribute('aria-expanded', String(isHidden));
    });
}

export function initAuthPages() {
    document.querySelectorAll('[data-auth-form]').forEach(initForm);
    initPasswordToggles();
    initForgotPassword();
}
