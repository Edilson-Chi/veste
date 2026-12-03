/*
 * Veste's front-end code, bundled by Vite into public/build.
 * Each Alpine.data() block below is a small component that a Blade view
 * switches on with x-data="name".
 */

import Alpine from "alpinejs";
import { passwordRules } from "./password-rules";

/**
 * Forecast-city search on the Profile settings page. Typing searches the server
 * (after a short pause) and picking a result fills in hidden latitude/longitude fields.
 */
Alpine.data("cityPicker", () => ({
    matches: [],
    message: "",
    timer: null,
    // Typing clears any earlier pick, then waits 300 ms before searching.
    search() {
        clearTimeout(this.timer);
        this.matches = [];
        this.message = "";
        this.$refs.latitude.value = "";
        this.$refs.longitude.value = "";
        const query = this.$refs.query.value.trim();
        if (query.length < 2) return;
        this.timer = setTimeout(async () => {
            try {
                const url = new URL(this.$root.dataset.endpoint);
                url.searchParams.set("q", query);
                const response = await fetch(url, { headers: { Accept: "application/json" } });
                if (!response.ok) throw new Error();
                const matches = await response.json();
                // A late reply for older text is ignored, so results always match what is typed now.
                if (query !== this.$refs.query.value.trim()) return;
                this.matches = matches;
                this.message = matches.length ? "" : "No matches. Try a nearby city.";
            } catch {
                if (query === this.$refs.query.value.trim()) this.message = "City search is unavailable. Try again.";
            }
        }, 300);
    },
    // Fills the field and the hidden coordinates with the chosen city.
    select(city) {
        this.$refs.query.value = city.label;
        this.$refs.latitude.value = city.latitude;
        this.$refs.longitude.value = city.longitude;
        this.matches = [];
        this.message = "Save your profile to use this city.";
    },
}));

/**
 * Edit dialog for one closet piece. Saves with fetch() so errors show inside the
 * dialog without reloading; on success the page reloads with a toast.
 */
Alpine.data("clothingEditor", () => ({
    busy: false,
    errors: {},
    message: "",

    // Opens the dialog with the form reset to the piece's saved details.
    open() {
        this.$refs.editForm.reset();
        this.errors = {};
        this.message = "";
        this.$refs.dialog.showModal();
    },

    // Sends the form as JSON; the busy flag stops double clicks from saving twice.
    async save() {
        if (this.busy) return;
        this.busy = true;
        this.errors = {};
        this.message = "";
        const form = this.$refs.editForm;
        const fields = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: "PATCH",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": fields.get("_token"),
                },
                body: JSON.stringify(Object.fromEntries(fields)),
            });
            const result = await response.json();

            // 422 = validation errors: show them and focus the first field to fix.
            if (response.status === 422) {
                this.errors = result.errors;
                this.$nextTick(() =>
                    form.querySelector('[aria-invalid="true"]')?.focus(),
                );
            } else if (response.ok) {
                window.location.assign(result.redirect);
            } else {
                this.message =
                    "We couldn’t save your changes. Please try again.";
            }
        } catch {
            this.message = "We couldn’t save your changes. Please try again.";
        } finally {
            this.busy = false;
        }
    },
}));

/**
 * Sign up form: drives the live password checklist and the match check, and
 * the busy flag that stops double submits. The inputs stay ordinary form
 * fields, so the form posts normally and the server validates.
 */
Alpine.data("signupForm", () => ({
    password: "",
    confirmation: "",
    confirmationTouched: false,
    busy: false,

    // Each password rule with whether the typed password meets it.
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

    // True once the user has typed a confirmation that differs from the password.
    get mismatch() {
        return (
            this.confirmationTouched &&
            this.confirmation !== "" &&
            this.confirmation !== this.password
        );
    },
}));

/**
 * Add page photo picker: checks type and size in the browser, shows a
 * preview, and blocks the submit until the file is acceptable. The server
 * repeats the same checks.
 */
const uploadTypes = ["image/jpeg", "image/png"];

Alpine.data("uploadForm", ({ maxBytes, error }) => ({
    error,
    preview: null,
    busy: false,

    // Runs when a file is chosen: checks it, then shows a preview or an error.
    pick(event) {
        const file = event.target.files[0];

        this.clearPreview();
        this.error = this.check(file);

        if (this.error) {
            event.target.value = "";
        } else if (file) {
            this.preview = URL.createObjectURL(file);
        }
    },

    // Returns an error message, or null when the file is a JPG/PNG within the size limit.
    check(file) {
        if (!file) {
            return "Choose a photo of the piece to upload.";
        }

        if (!uploadTypes.includes(file.type)) {
            return "This file type is not supported. Upload a JPG or PNG image.";
        }

        if (file.size > maxBytes) {
            return `This photo is larger than ${maxBytes / 1024 / 1024} MB. Choose a smaller one.`;
        }

        return null;
    },

    // Stops the form from submitting while the chosen file is not acceptable.
    submit(event) {
        this.error = this.check(this.$refs.file.files[0]);

        if (this.error) {
            event.preventDefault();
            this.$refs.file.focus();

            return;
        }

        this.busy = true;
    },

    // Frees the memory used by the previous preview image.
    clearPreview() {
        if (this.preview) {
            URL.revokeObjectURL(this.preview);
            this.preview = null;
        }
    },
}));

/**
 * Light / dark / system choice on the Appearance settings page. The choice is
 * kept in localStorage and in the `appearance` cookie, which the server reads
 * to set the right class before the page paints.
 */
const prefersDark = () =>
    window.matchMedia("(prefers-color-scheme: dark)").matches;

// Switches the page between light and dark, and swaps the favicon to match.
const applyTheme = (mode) => {
    const dark = mode === "dark" || (mode === "system" && prefersDark());

    document.documentElement.classList.toggle("dark", dark);
    document.documentElement.style.colorScheme = dark ? "dark" : "light";

    const favicon = document.getElementById("site-favicon");
    if (favicon) {
        favicon.href = dark ? "/favicon-dark.svg" : "/favicon-light.svg";
    }
};

// The saved choice; some pages (login, sign up) always follow the system theme.
const storedAppearance = () => {
    if (document.documentElement.hasAttribute("data-system-theme-only")) {
        return "system";
    }

    return localStorage.getItem("appearance") || "system";
};

// Applies the saved theme as soon as the script loads.
applyTheme(storedAppearance());

Alpine.data("appearance", () => ({
    mode: storedAppearance(),
    options: [
        { value: "light", label: "Light" },
        { value: "dark", label: "Dark" },
        { value: "system", label: "System" },
    ],

    // Saves the choice for one year and applies it straight away.
    set(mode) {
        this.mode = mode;
        localStorage.setItem("appearance", mode);
        document.cookie = `appearance=${mode};path=/;max-age=31536000;SameSite=Lax`;
        applyTheme(mode);
    },
}));

// Follow the operating system when the user chose "system".
window
    .matchMedia("(prefers-color-scheme: dark)")
    .addEventListener("change", () => {
        if (storedAppearance() === "system") {
            applyTheme("system");
        }
    });

// After a failed submit the server re-renders the form with errors. Move
// keyboard and screen reader focus to the first field that needs fixing.
document.addEventListener("DOMContentLoaded", () => {
    document.querySelector('[aria-invalid="true"]')?.focus();
});

// Starts Alpine, which brings every x-data component on the page to life.
window.Alpine = Alpine;
Alpine.start();
