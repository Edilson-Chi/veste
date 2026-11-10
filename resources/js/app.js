import Alpine from 'alpinejs';
import { passwordRules } from './password-rules';

/**
 * Sign up form: drives the live password checklist and the match check, and
 * the busy flag that stops double submits. The inputs stay ordinary form
 * fields, so the form posts normally and the server validates.
 */
Alpine.data('signupForm', () => ({
    password: '',
    confirmation: '',
    confirmationTouched: false,
    busy: false,

    get rules() {
        return passwordRules.map((rule) => ({
            id: rule.id,
            label: rule.label,
            met: rule.test(this.password),
        }));
    },

    get allMet() {
        return this.rules.every((rule) => rule.met);
    },

    get mismatch() {
        return (
            this.confirmationTouched &&
            this.confirmation !== '' &&
            this.confirmation !== this.password
        );
    },
}));

/**
 * Light / dark / system choice on the Appearance settings page. The choice is
 * kept in localStorage and in the `appearance` cookie, which the server reads
 * to set the right class before the page paints.
 */
const prefersDark = () =>
    window.matchMedia('(prefers-color-scheme: dark)').matches;

const applyTheme = (mode) => {
    const dark = mode === 'dark' || (mode === 'system' && prefersDark());

    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
};

const storedAppearance = () => localStorage.getItem('appearance') || 'system';

Alpine.data('appearance', () => ({
    mode: storedAppearance(),
    options: [
        { value: 'light', label: 'Light' },
        { value: 'dark', label: 'Dark' },
        { value: 'system', label: 'System' },
    ],

    set(mode) {
        this.mode = mode;
        localStorage.setItem('appearance', mode);
        document.cookie = `appearance=${mode};path=/;max-age=31536000;SameSite=Lax`;
        applyTheme(mode);
    },
}));

Alpine.data('closetPage', (pieces) => ({
    activeCategory: 'all',
    search: '',
    pieces,

    get filteredPieces() {
        const search = this.search.trim().toLowerCase();

        return this.pieces.filter((piece) => {
            const matchesCategory =
                this.activeCategory === 'all' ||
                piece.category === this.activeCategory;
            const matchesSearch = piece.name.toLowerCase().includes(search);

            return matchesCategory && matchesSearch;
        });
    },

    matches(name, category) {
        const normalizedName = name.toLowerCase();

        return this.filteredPieces.some(
            (piece) =>
                piece.name.toLowerCase() === normalizedName &&
                piece.category === category,
        );
    },
}));

// Follow the operating system when the user chose "system".
window
    .matchMedia('(prefers-color-scheme: dark)')
    .addEventListener('change', () => {
        if (storedAppearance() === 'system') {
            applyTheme('system');
        }
    });

// After a failed submit the server re-renders the form with errors. Move
// keyboard and screen reader focus to the first field that needs fixing.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[aria-invalid="true"]')?.focus();
});

window.Alpine = Alpine;
Alpine.start();
