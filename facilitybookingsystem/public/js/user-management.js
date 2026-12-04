'use strict';

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const icon = button.querySelector('.bx');

    button.addEventListener('click', () => {
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        icon.classList.toggle('bx-show', reveal);
        icon.classList.toggle('bx-hide', !reveal);
        button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
    });
});

const sidebar = document.getElementById('layout-menu');
if (sidebar) {
    const narrow = window.matchMedia('(max-width: 1199.98px)');
    const root = document.documentElement;
    const opener = document.querySelector('[data-menu-open]');
    const closeButton = sidebar.querySelector('[data-menu-close]');
    const page = document.querySelector('.layout-page');

    function setMenuOpen(open, restoreFocus = false) {
        root.classList.toggle('layout-menu-expanded', open);
        opener.setAttribute('aria-expanded', String(open));
        sidebar.inert = narrow.matches && !open;
        page.inert = open;

        if (open) {
            closeButton.focus();
        } else if (restoreFocus) {
            opener.focus();
        }
    }

    opener.addEventListener('click', () => setMenuOpen(true));
    document.querySelectorAll('[data-menu-close]').forEach((element) => {
        element.addEventListener('click', () => setMenuOpen(false, true));
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && opener.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false, true);
        }
    });
    narrow.addEventListener('change', () => setMenuOpen(false));
    setMenuOpen(false);
}