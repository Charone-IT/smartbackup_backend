import './bootstrap';

const siteHeader = document.querySelector('[data-site-header]');
const navToggle = document.querySelector('[data-nav-toggle]');
const siteNav = document.querySelector('[data-site-nav]');

if (siteHeader) {
    const syncHeader = () => siteHeader.classList.toggle('scrolled', window.scrollY > 8);
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
}

navToggle?.addEventListener('click', () => {
    const open = siteNav?.classList.toggle('open') ?? false;
    navToggle.setAttribute('aria-expanded', String(open));
});

siteNav?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
        siteNav.classList.remove('open');
        navToggle?.setAttribute('aria-expanded', 'false');
    });
});

const adminMenu = document.querySelector('[data-admin-menu]');
const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminOverlay = document.querySelector('[data-admin-overlay]');

const closeAdminMenu = () => {
    adminSidebar?.classList.remove('open');
    adminOverlay?.classList.remove('open');
};

adminMenu?.addEventListener('click', () => {
    adminSidebar?.classList.add('open');
    adminOverlay?.classList.add('open');
});
adminOverlay?.addEventListener('click', closeAdminMenu);

document.querySelectorAll('[data-dismiss]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.flash')?.remove());
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const passwordInput = document.querySelector('[data-password-input]');
const passwordToggle = document.querySelector('[data-password-toggle]');

passwordToggle?.addEventListener('click', () => {
    const revealing = passwordInput.type === 'password';
    passwordInput.type = revealing ? 'text' : 'password';
    passwordToggle.textContent = revealing ? 'Hide' : 'Show';
    passwordToggle.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
});
