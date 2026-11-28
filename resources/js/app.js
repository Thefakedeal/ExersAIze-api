import { initAuthPages } from './auth/forms.js';

function init() {
    initAuthPages();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
