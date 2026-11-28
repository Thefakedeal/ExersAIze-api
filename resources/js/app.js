import { initAuthPages } from './auth/forms.js';
import { initAuthNavigation } from './auth/navigation.js';

function init() {
    initAuthPages();
    initAuthNavigation();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
