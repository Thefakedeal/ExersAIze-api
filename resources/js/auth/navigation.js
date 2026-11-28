import { isAuthenticated, logout } from './client.js';

function setBusy(button, busy) {
    button.disabled = busy;
    button.setAttribute('aria-busy', String(busy));
    button.textContent = busy ? 'Logging out…' : button.dataset.defaultLabel;
}

export function initAuthNavigation() {
    const nav = document.querySelector('[data-auth-nav]');
    const button = nav?.querySelector('[data-logout-button]');

    if (!nav || !button || !isAuthenticated()) {
        return;
    }

    button.dataset.defaultLabel = button.textContent.trim();
    nav.classList.remove('hidden');
    nav.classList.add('flex');

    button.addEventListener('click', async () => {
        if (button.disabled) {
            return;
        }

        setBusy(button, true);

        try {
            await logout();
            window.location.assign(nav.dataset.loginUrl || '/login');
        } catch {
            setBusy(button, false);
        }
    });
}
