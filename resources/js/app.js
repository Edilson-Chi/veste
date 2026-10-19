const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');
const modes = ['light', 'dark', 'system'];
let appearance = root.dataset.appearance || 'system';
try { appearance = localStorage.getItem('appearance') || appearance; } catch {}
if (!modes.includes(appearance)) appearance = 'system';

function applyAppearance() {
    const dark = appearance === 'dark' || (appearance === 'system' && media.matches);
    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';
    document.querySelectorAll('[data-appearance-choice]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.appearanceChoice === appearance));
    });
}
applyAppearance();
media.addEventListener('change', applyAppearance);
document.querySelectorAll('[data-appearance-choice]').forEach((button) => {
    button.addEventListener('click', () => {
        appearance = button.dataset.appearanceChoice;
        try { localStorage.setItem('appearance', appearance); } catch {}
        document.cookie = `appearance=${appearance};path=/;max-age=31536000;SameSite=Lax`;
        applyAppearance();
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', `${show ? 'Hide' : 'Show'} password`);
    });
});
document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen).showModal());
});
document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog').close());
});
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => dialog.showModal());

const sidebar = document.getElementById('app-sidebar');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
if (sidebar && sidebarToggle) {
    const mobile = window.matchMedia('(max-width: 767px)');
    if (mobile.matches) sidebar.hidden = true;
    sidebarToggle.setAttribute('aria-expanded', String(!sidebar.hidden));
    sidebarToggle.addEventListener('click', () => {
        sidebar.hidden = !sidebar.hidden;
        sidebarToggle.setAttribute('aria-expanded', String(!sidebar.hidden));
        if (!mobile.matches) document.cookie = `sidebar_state=${!sidebar.hidden};path=/;max-age=604800;SameSite=Lax`;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches) {
            sidebar.hidden = true;
            sidebarToggle.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('click', (event) => {
        if (mobile.matches && !sidebar.hidden && !sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
            sidebar.hidden = true;
            sidebarToggle.setAttribute('aria-expanded', 'false');
        }
    });
}
