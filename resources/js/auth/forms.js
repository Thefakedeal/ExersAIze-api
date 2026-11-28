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
    initPasswordToggles();
    initForgotPassword();
}
