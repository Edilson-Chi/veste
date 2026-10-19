# Veste: Technical README (Tadi)

Working document for the Veste codebase. It describes the system as it is today, as we are building it, and why each choice was made. Source of requirements: _COMP 3520 Assignment 1, Project Proposal, Group 6_ (Oct 4, 2026). Requirement IDs such as FR004-MP004 and NFR-8 refer to that document.

Last updated: 2026-10-16.

Contents

1. [What Veste is](#1-what-veste-is)
2. [Contribution record](#2-contribution-record)
3. [Architecture as it is today](#3-architecture-as-it-is-today)
4. [Target architecture](#4-target-architecture)
5. [Data model (ER diagram)](#5-data-model)
6. [Key flows](#6-key-flows)
7. [Design decisions and why](#7-design-decisions-and-why)
8. [Deployment plan](#8-deployment-plan)
9. [Packages](#9-packages)
10. [Local setup baseline](#10-local-setup-baseline)
11. [To-do list and why](#11-to-do-list-and-why)
12. [Open questions](#12-open-questions)

---

## 1. What Veste is

A mobile-first Progressive Web App that works as a digital wardrobe and styling assistant. Users photograph or upload clothes, the app cuts each garment out and files it by category, and the user then builds outfits on a canvas ("Mirror"), gets colour-matched suggestions ("Style Me"), and plans or logs what they wear on a calendar that also shows weather and syncs with Google Calendar.

| Page            | Purpose                                                                       | Sprint |
| --------------- | ----------------------------------------------------------------------------- | ------ |
| Login / Sign up | Account creation, lockout, password reset. Lands on Closet.                   | 1      |
| Closet          | Grid of the user's pieces with category chips and search.                     | 2      |
| Mirror          | Drag, resize, layer pieces on a canvas. Save, load, delete outfits. Style Me. | 2      |
| Add             | Photo to detected, cut-out garments, review, save to Closet.                  | 2      |
| Profile         | Stats, style insights, looks grid, favourites.                                | 3      |
| Calendar        | Plan or log one outfit per day, weather, Google Calendar events.              | 3      |
| Settings        | Account, preferences, reminders, privacy, Google, delete account.             | 4      |

---

## 2. Contribution record

Purpose: show clearly what came from the Laravel React starter kit, what Tadi wrote, and what was written with AI assistance. Update this table every time something is committed.

### 2.1 Starter kit (not authored by us)

Everything in the first commit apart from the items below. Provided by the starter kit:

- Laravel 13 app skeleton, Fortify authentication (register, login, logout, forgot and reset password, email verification, password confirmation).
- Settings area: profile update, delete account, password change, appearance (light/dark).
- Inertia 3 + React 19 + TypeScript front end, shadcn-style UI components and app shell. All of this was replaced by Blade, Tailwind and Alpine.js on 2026-10-16 (section 2.5, decision D1).
- Tooling: Pest, Pint, Larastan/PHPStan, Vite (`vite-plus`), GitHub Actions workflow, Dependabot. (Wayfinder came with the starter and was removed with React.)
- Placeholder dashboard (grey boxes).

### 2.2 Commit log

Git author is shown as recorded in the repository.

| Date       | Commit                                                                                       | Author (git)           | What changed                                                                                                                                           | Origin                     |
| ---------- | -------------------------------------------------------------------------------------------- | ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------- |
| 2026-10-03 | `46233ba` "Fist commint, database connected"                                                 | BiggBoss               | Imported the starter kit as the project base and connected a database (the connection settings themselves are not in the repo; `.env` is git-ignored). | Starter kit + Edilson      |
| 2026-10-03 | `3c431fa` "First welcome"                                                                    | BiggBoss               | Replaced the default landing page with a minimal "Hello World" page and kept the original as `resources/js/pages/laravel_default.tsx` for reference.   | Edilson                    |
| 2026-10-13 | `5ab31fe` "Add TADI_README technical doc and shared Claude context"                          | Tadiwanashe Munyanyi   | First draft of this document (since replaced by this version, still in history) and `.claude/CLAUDE.md` shared project context.                        | Tadi, AI-assisted (Claude) |
| 2026-10-13 | `7cba9bc` "Add Veste schema, models, factories; use Postgres in env and CI; add TADI_README" | Tadiwanashe Munyanyi   | Sprint 1 schema redesign (see 2.3).                                                                                                                    | Tadi, AI-assisted (Claude) |
| 2026-10-13 | `a1fa14e` "Merge origin/tadi"                                                                | Tadiwanashe Munyanyi   | Merged the earlier `tadi` branch; kept this README, added `.claude/CLAUDE.md`.                                                                         | Tadi                       |
| 2026-10-13 | `6b151c1` "feat cleaning up repo"                                                            | Tadiwanashe Munyanyi   | Stopped tracking the git-ignored `.claude` folder.                                                                                                     | Tadi                       |
| 2026-10-13 | `84a6e36` "Add veste color pallete for light and dark mode"                                  | BiggBoss (Edilson Chi) | Veste colour palette tokens (ivory, sand, gold, moss, deep green, charcoal) for light and dark mode, in `resources/css/app.css` and `app.blade.php`.   | Edilson                    |
| 2026-10-15 | `d7f0b65` "Merge remote-tracking branch 'origin/main' into tadi"                             | Tadiwanashe Munyanyi   | Brought Edilson's palette into `tadi`.                                                                                                                 | Tadi                       |
| 2026-10-15 | not yet committed                                                                            | n/a                    | Login and sign up: backend, front end and tests (see 2.4).                                                                                             | Tadi, AI-assisted (Claude) |
| 2026-10-16 | not yet committed                                                                            | n/a                    | Port of the whole front end from React and Inertia to Blade and Alpine.js (see 2.5).                                                                   | Tadi, AI-assisted (Claude) |

> Authors: commits by "BiggBoss" (`edilsonchi4@gmail.com`) are Edilson Chi's, the repository owner. Tadi's commits are the ones authored "Tadiwanashe Munyanyi". Work goes on feature branches and reaches `main` by pull request, never by direct commit.

### 2.3 What commit `7cba9bc` contains (written 2026-10-13 with Claude)

Written with AI assistance and reviewed by Tadi:

- `app/Enums/*`: `ClothingCategory`, `StorageGroup`, `EntryStatus`, `SyncStatus`.
- `database/migrations/2026_10_13_000001` to `000008`: profile columns on `users`, `user_settings`, `starter_pieces`, `clothing_items`, `outfits` + `outfit_items`, `calendar_entries` + `calendar_entry_items`, `google_accounts`, `events`.
- `app/Models/*`: `User` extended, plus `UserSettings`, `StarterPiece`, `ClothingItem`, `Outfit`, `CalendarEntry`, `Event`, `GoogleAccount`.
- `database/factories/*`: `UserFactory` extended, plus one factory per new model.
- `tests/Feature/Settings/AccountDeletionDataTest.php`.
- `.env.example` (Postgres, `APP_NAME=Veste`, 30 minute sessions) and `.github/workflows/tests.yml` (Postgres service container).
- A small fix to the starter kit's `UserFactory::withTwoFactor()` stub (it had a return type but no return, which failed PHPStan and would fail CI).
- This document.

### 2.4 Login and sign up (written 2026-10-14 and 2026-10-15 with Claude, not yet committed)

Written with AI assistance, planned and approved by Tadi before building:

- Backend: `app/Auth/VesteLoginRateLimiter.php`, `app/Http/Controllers/Auth/AuthPageController.php`, `app/Http/Responses/{LoginResponse,RegisterResponse}.php`, `app/Http/Middleware/{NormalizeIdentityInput,EnsureEmailIsVerifiedWhenRequired}.php`, `config/veste.php`, `lang/en/{auth,validation}.php`, and changes to `CreateNewUser`, `FortifyServiceProvider`, `AppServiceProvider`, `PasswordValidationRules`, `ProfileValidationRules`, `bootstrap/app.php`, `routes/web.php`, `config/fortify.php`, `config/session.php`.
- Migration `2026_10_14_000001`: case-insensitive unique indexes on `users.email` and `users.username`.
- Front end (first built in React, then ported to Blade, see 2.5): `views/auth/{login,signup}.blade.php` (the login page started life as the starter's `welcome.tsx`), `views/closet.blade.php`, `views/legal/*`, layouts and components under `views/components`, `resources/js/{app,password-rules}.js`, Veste fonts in `vite.config.ts` and `app.css`. Removed the starter's `auth/register`, `auth/login`, `dashboard` and `DashboardTest`.
- Tests: `LandingPageTest`, `RegistrationTest`, `AuthenticationTest`, `LoginLockoutTest`, `ClosetTest`, and updated `EmailVerificationTest`, `VerificationNotificationTest`, `PasswordResetTest`, `SecurityTest`. Suite: 96 tests (92 pass, 4 skipped two-factor tests), on SQLite and Postgres.

### 2.5 Port from React and Inertia to Blade and Alpine.js (2026-10-16, with Claude, not yet committed)

Decision: the group chose Blade because it matches the proposal and is simpler for the whole team to work in. Tadi preferred React for the Mirror page; the trade-offs are recorded in D1 and D38. The behaviour, the backend and the design are unchanged.

- **Removed:** Composer `inertiajs/inertia-laravel` and `laravel/wayfinder`; npm `@inertiajs/*`, `react`, `react-dom`, all `@radix-ui/*`, `lucide-react`, `sonner`, `class-variance-authority`, `clsx`, `tailwind-merge`, the React and Babel Vite plugins, Wayfinder's Vite plugin and the TypeScript types. Deleted `resources/js` pages, components, hooks, layouts, types, `tsconfig.json`, `components.json`, `config/inertia.php`, `HandleInertiaRequests` and the Inertia root view.
- **Added:** npm `alpinejs`; Blade layouts and components under `resources/views/components` (`layouts.auth`, `layouts.app`, `layouts.settings`, `layouts.legal`, `field`, `checkbox`, `button`, `password-checklist`, `toast`, `auth-tab`, `nav-link`, `text-link`); views for every auth and settings page; `resources/js/app.js` (sign up form logic, appearance setting, focus on first error) and `resources/js/password-rules.js`.
- **Changed:** controllers return views and set session messages (`->with('toast', ...)`) instead of Inertia responses; `Route::view` replaces `Route::inertia`; Fortify views are Blade; the starter's forgot password, reset password, verify email, confirm password and settings pages now use the Veste frame and styling. Tests assert views and session data instead of Inertia components; the starter's two-factor security tests were dropped because that feature is disabled.
- **Result:** the whole front end builds to about 56 kB of JavaScript (19.7 kB gzipped) and 30 kB of CSS (6.5 kB gzipped). 96 tests (95 pass, 1 skipped) on SQLite and Postgres. A 24 step HTTP walkthrough (sign up errors, sign up, redirect, settings pages, logout, login in a different letter case, wrong password message, lockout, public pages) passed against a throwaway Postgres database.
- **Backup:** the React version was copied outside the repository before deletion and was never committed. It is not recoverable from git.

---

## 3. Architecture as it is today (2026-10-14)

The repository is the Laravel starter kit (now with Blade and Alpine.js in place of React) plus Veste's database schema (section 5) and the login and sign up flow (section 6.1). Closet, Mirror, Add, Calendar, Profile and Settings pages are not built yet.

```mermaid
flowchart LR
    B["Browser<br/>Blade pages + Alpine.js"] -->|"HTTP"| L["Laravel 13<br/>routes, controllers, Fortify"]
    L -->|"rendered HTML"| B
    L --> D[("Database<br/>PostgreSQL<br/>(SQLite for local tests)")]
    L --> Q["Database-backed<br/>sessions, cache, queue"]
    L --> M["Mail driver: log"]
```

Request lifecycle (Blade):

```mermaid
sequenceDiagram
    participant U as User
    participant R as routes/web.php
    participant C as Controller or Fortify action
    participant V as Blade view
    participant A as Alpine.js
    U->>R: open a page (GET)
    R->>C: matched route
    C->>V: view("auth.login", data)
    V-->>U: full HTML page, with the Tailwind CSS and a small JS bundle
    U->>A: Alpine adds behaviour (show password, checklist, dialogs)
    U->>R: submit a form (POST with CSRF token)
    R->>C: validate, then act
    C-->>U: redirect carrying errors, old input or a toast in the session
    U->>R: browser loads the next page
```

Current routes: `/` and `/login` (log in), `/signup`, `/terms`, `/privacy`, `/closet` (placeholder, signed-in only), `/settings/*` (profile, security, appearance), plus Fortify's auth routes. Details in 6.1.

Things that are scaffolded but not active:

- Two-factor authentication: the User model docblock, a request class and a stub `withTwoFactor()` factory exist, but the feature is not enabled in `config/fortify.php` and no 2FA columns are migrated. Not required by the proposal.
- Email verification: Fortify still sends the verification email on sign up (to the log, since no SMTP is connected) but the access gate is off, so unverified users reach their closet. Switch it on with `REQUIRE_EMAIL_VERIFICATION=true` once real mail works (D27).

---

## 4. Target architecture

```mermaid
flowchart TB
    subgraph Client["Client (PWA)"]
        UI["Blade pages + Alpine.js<br/>Tailwind 4, service worker, manifest"]
    end

    subgraph App["Laravel app (single deployable)"]
        WEB["Web: controllers, Fortify, policies"]
        WORK["Queue worker<br/>photo analysis, Google sync, reminders"]
    end

    DB[("PostgreSQL")]
    OBJ[("Object storage<br/>S3 compatible")]
    REMBG["rembg service<br/>(Python, separate container)"]
    VISION["Google Cloud Vision"]
    WEATHER["OpenWeatherMap"]
    GCAL["Google Calendar API<br/>+ Google OAuth"]
    MAIL["Mail provider"]

    UI <--> WEB
    WEB --> DB
    WEB --> OBJ
    WEB -->|"dispatch jobs"| DB
    WORK -->|"reads jobs"| DB
    WORK --> VISION
    WORK --> REMBG
    WORK --> OBJ
    WORK --> GCAL
    WEB --> WEATHER
    WEB --> GCAL
    WEB --> MAIL
```

Why it is shaped this way:

- One deployable Laravel app serves the pages and handles requests. Pages are Blade views rendered by Laravel; there is no separate front-end app (see decision D1).
- Anything slow or external runs in a queue worker so browsing stays fast (NFR-10) and an outage in Vision, rembg, Google or the weather API never takes Closet and Mirror down (NFR-7).
- Images live in object storage, not on the app server, so the app stays stateless and can be redeployed freely (hardware table in the proposal asks for cloud object storage).

---

## 5. Data model

Implemented as migrations `2026_10_13_000001` to `000008`. Not yet run against a database (see section 10).

```mermaid
erDiagram
    USERS ||--|| USER_SETTINGS : has
    USERS ||--o{ CLOTHING_ITEMS : owns
    USERS ||--o{ OUTFITS : saves
    USERS ||--o{ CALENDAR_ENTRIES : plans
    USERS ||--o{ EVENTS : creates
    USERS ||--o| GOOGLE_ACCOUNTS : connects
    STARTER_PIECES ||--o{ CLOTHING_ITEMS : "copied into"
    OUTFITS ||--o{ OUTFIT_ITEMS : places
    CLOTHING_ITEMS ||--o{ OUTFIT_ITEMS : "appears in"
    OUTFITS |o--o{ CALENDAR_ENTRIES : "source of"
    OUTFITS |o--o{ EVENTS : "worn at"
    CALENDAR_ENTRIES ||--o{ CALENDAR_ENTRY_ITEMS : snapshots
    CLOTHING_ITEMS ||--o{ CALENDAR_ENTRY_ITEMS : "worn in"

    USERS {
        bigint id PK
        string name "display name"
        string first_name
        string last_name
        string username UK
        string email UK
        string password
        string bio
        string avatar_path
        string location_label
        decimal latitude
        decimal longitude
        boolean is_private
        timestamp terms_accepted_at
    }
    USER_SETTINGS {
        bigint id PK
        bigint user_id FK, UK
        boolean show_starter_pieces
        boolean colour_matched_suggestions
        boolean outfit_of_the_day_reminder
        boolean planner_reminders
    }
    STARTER_PIECES {
        bigint id PK
        string name
        string colour
        string colour_hex
        string category
        string image_path
        smallint sort_order
    }
    CLOTHING_ITEMS {
        bigint id PK
        bigint user_id FK
        bigint starter_piece_id FK "nullable"
        string name
        string colour
        string colour_hex
        string category "enum in PHP"
        string image_path "null for starter items"
        string source_photo_path
    }
    OUTFITS {
        bigint id PK
        bigint user_id FK
        string name "unique per user, case-insensitive"
        boolean is_favourite
    }
    OUTFIT_ITEMS {
        bigint id PK
        bigint outfit_id FK
        bigint clothing_item_id FK
        decimal x "percent of canvas"
        decimal y
        decimal width
        decimal height
        smallint z_index
    }
    CALENDAR_ENTRIES {
        bigint id PK
        bigint user_id FK
        bigint outfit_id FK "nullable"
        date entry_date "unique per user"
        string status "planned or logged"
        string name
    }
    CALENDAR_ENTRY_ITEMS {
        bigint id PK
        bigint calendar_entry_id FK
        bigint clothing_item_id FK
        smallint position
    }
    EVENTS {
        bigint id PK
        bigint user_id FK
        bigint outfit_id FK "nullable"
        string title
        timestamp starts_at
        timestamp ends_at
        string timezone
        string location
        string google_event_id "unique per user"
        string sync_status "local, pending, synced, failed"
        timestamp synced_at
    }
    GOOGLE_ACCOUNTS {
        bigint id PK
        bigint user_id FK, UK
        string google_id
        string email
        text access_token "encrypted"
        text refresh_token "encrypted"
        timestamp token_expires_at
    }
```

Framework tables from the starter kit are not shown: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

Not modelled yet because the proposal leaves them unclear: profile likes and shares, highlights (see section 12).

Rules enforced by the database, not just by code:

| Rule                                               | Requirement           | Mechanism                                                                |
| -------------------------------------------------- | --------------------- | ------------------------------------------------------------------------ |
| One outfit per user per day                        | FR005-C005            | `unique(user_id, entry_date)`                                            |
| Outfit names unique per user, ignoring case        | Mirror error handling | unique index on `(user_id, lower(name))`                                 |
| Same piece placed once per outfit                  | Mirror                | `unique(outfit_id, clothing_item_id)`                                    |
| Account deletion removes all of the user's data    | NFR-9, FR009-SP009    | `cascadeOnDelete` on every `user_id`                                     |
| Shared starter catalogue survives account deletion | FR002-AP002           | no `user_id` on `starter_pieces`; items reference it with `nullOnDelete` |
| Username unique                                    | FR002-SP002           | `unique(username)`                                                       |

---

## 6. Key flows

### 6.1 Log in and sign up (FR001-LS001 to FR011-LS011)

Built 2026-10-14. Pages: `/` and `/login` show Log in, `/signup` shows Sign up. Both sit in one shared frame (the VESTE masthead and the Log in / Sign up switch).

```mermaid
flowchart TD
    A(["Visit /, /login or /signup"]) --> S{"Already signed in?"}
    S -- Yes --> K(["Redirect to /closet"])
    S -- No --> B{"Which tab?"}

    B -- "Sign up" --> C["Form: first name, last name, username, email,<br/>password, confirm password, terms"]
    C --> D{"Server validation passes?"}
    D -- No --> C2["Errors under each field,<br/>passwords cleared,<br/>focus moves to first error"] --> C
    D -- Yes --> E["Create user: hashed password,<br/>terms_accepted_at, default user_settings.<br/>Verification email goes to the log."]
    E --> H

    B -- "Log in" --> F["Form: email, password, keep me logged in"]
    F --> G{"5 failures for this<br/>email and IP in a row?"}
    G -- Yes --> L["Locked for 15 minutes.<br/>Show message with minutes left."] --> F
    G -- No --> I{"Credentials valid?"}
    I -- No --> J["Count a failure.<br/>Show: Email or password is incorrect."] --> F
    I -- Yes --> H["Start session (30 min idle).<br/>Clear failure count.<br/>Remember cookie (30 days) if ticked."]

    H --> T["Flash toast: Welcome back,<br/>or Welcome to Veste, first name"] --> K
```

Routes:

| URL                  | Method | Handled by                                        | Notes                                                                         |
| -------------------- | ------ | ------------------------------------------------- | ----------------------------------------------------------------------------- |
| `/`, `/login`        | GET    | `AuthPageController::login` (view `auth.login`)   | `guest` middleware: signed-in users are redirected to `/closet`.              |
| `/signup`            | GET    | `AuthPageController::signup` (view `auth.signup`) | Same guest rule.                                                              |
| `/register`          | GET    | Fortify, redirects to `/signup`                   | Keeps old links working.                                                      |
| `/login`             | POST   | Fortify                                           | Failure-only lockout (below).                                                 |
| `/register`          | POST   | Fortify, `CreateNewUser`                          | `throttle:register`: 10 attempts per minute per IP.                           |
| `/terms`, `/privacy` | GET    | `Route::view`                                     | Public. Draft placeholder text, to be replaced with the team's reviewed text. |
| `/closet`            | GET    | `Route::view`                                     | Placeholder empty state. `auth` + `verified` (gate off by default).           |

Sign up rules (server side, in `CreateNewUser` and `ProfileValidationRules`):

| Field            | Rule                                                                                                                                                                                                           | Message                                                                                                                                                         |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| First, last name | Required, max 100. Letters, with a single hyphen or apostrophe between letters (Anne-Marie, O'Brien, D’Souza). No digits or spaces.                                                                            | `Enter your first name.` / `Use letters only. Hyphens and apostrophes are allowed.`                                                                             |
| Username         | Required, 3 to 30 characters of letters, numbers, dots, underscores. Starts and ends with a letter or number, no doubled separators. Stored lowercase. Unique. Not on the reserved list in `config/veste.php`. | `Choose a username.` / `Use letters, numbers, dots or underscores.` / `That username is taken.` / `That username is not available.`                             |
| Email            | Required, valid format, unique, stored lowercase.                                                                                                                                                              | `Enter a valid email, like name@example.com.` / `An account with this email already exists.`                                                                    |
| Password         | 8+ characters, upper and lower case, a number, a symbol. Same policy in every environment.                                                                                                                     | `Use at least 8 characters.` / `Add at least 1 uppercase and 1 lowercase letter.` / `Add at least 1 number.` / `Add at least 1 special character, like ! or #.` |
| Confirm password | Must equal the password. The error shows under this field.                                                                                                                                                     | `Passwords don't match.`                                                                                                                                        |
| Terms            | Must be ticked. Stored as `terms_accepted_at`.                                                                                                                                                                 | `Please accept the Terms and Privacy Policy to continue.`                                                                                                       |

The sign up form's live checklist (`8+ characters`, `A number`, `Upper & lowercase`, `A special character`) is `resources/js/password-rules.js`. It copies the exact Unicode patterns Laravel's `Password` rule uses, so the checklist and the server cannot disagree. The server is still the only authority. If the policy changes, change `AppServiceProvider` and that file together.

How the lockout works (`app/Auth/VesteLoginRateLimiter.php`):

1. Each failed login increments a counter keyed on lowercased email plus IP.
2. On the fifth failure a second "lock" key is created with a 15 minute timer. While it exists, every login attempt for that email and IP is refused with `Too many failed login attempts. Try again in N min.`, even with the correct password. Browsers receive a redirect with the message, JSON clients a 429.
3. A successful login clears both keys, so the count means failures in a row.
4. Starter kit behaviour was different and wrong for this spec: its named `login` limiter counted every request, so five successful logins in a minute would have locked a user out. That limiter is removed (`fortify.limiters` is empty on purpose).

Security properties:

- Validation is enforced on the server; the client only mirrors it.
- Wrong password and unknown email give the same message, so the login form never reveals which accounts exist (FR006-LS006). The sign up form does say when an email is taken, because the spec asks for that exact message; sign up is rate limited to reduce abuse.
- The lock is keyed on email and IP, so someone elsewhere cannot lock the real owner out.
- Email and username are lowercased by `NormalizeIdentityInput` before validation, and the database enforces uniqueness on `lower(email)` and `lower(username)`.
- Passwords are hashed by the model cast and hidden from serialisation. Fortify regenerates the session on login. CSRF protection comes from the `@csrf` token in every form.
- Sessions expire after 30 idle minutes (`config/session.php` default). "Keep me logged in" sets a remember cookie that lasts 30 days instead of Laravel's default of about five years (`REMEMBER_ME_DAYS`).

Front end structure (Blade and Alpine.js):

- `components/layouts/auth.blade.php` is the shared frame (masthead, and the Log in / Sign up switch when `:tabs="true"`). Log in, Sign up, forgot password, reset password, verify email and confirm password all use it, so the auth journey looks consistent.
- The tabs are links to separate URLs, so refresh, back and bookmarks work and Fortify redirects validation errors to the correct form. They are marked `aria-current="page"`. Each tab is a full page load; the masthead re-renders instantly because the page is small.
- `components/field.blade.php` is the one field component (visible label, underlined input, error or hint wired with `aria-describedby`, old input kept, passwords never re-filled). `:password` adds the Show / Hide toggle. `password-checklist.blade.php` renders the live chips and `checkbox.blade.php` the checkboxes.
- Alpine.js handles the small interactions: the Show / Hide toggle, the live checklist and match check (`signupForm` in `resources/js/app.js`), the appearance setting, the toast, and the delete-account dialog (a native `<dialog>`, which gives a focus trap and Escape-to-close). Everything else is plain server-rendered HTML.
- Forms use `novalidate`: error text comes from the server in one consistent voice instead of different browser bubbles. After a failed submit, a short script focuses the first field marked `aria-invalid`. Submit buttons disable themselves while a request is in flight, and reset on the browser's back button.

Responsive design:

- Phone first. Below 1024px the masthead sits above the form, as in the mockups. From 1024px (`lg`) the page splits: masthead on the left, form on the right. The masthead size is `clamp(4rem, 8.5vw, 9rem)` so it fits at any laptop width.
- Tap targets are at least 44px tall, form text is 18px (so iOS does not zoom on focus), and field types and `autocomplete` values are set so phone keyboards and password managers behave.
- Checked visually at 1440, 1366 and 360 pixels wide with headless Edge screenshots, on both the React and the Blade versions. Error messages and `aria-invalid` were verified by the HTTP walkthrough but not seen by eye. Not yet reviewed: the "met" state of the checklist chips, dark mode (the headless flag used did not switch it), and keyboard focus rings.
- Colours use the team palette through semantic tokens (`bg-background`, `bg-muted`, `bg-primary`, `text-muted-foreground`), so dark mode follows automatically. Fonts are Cormorant Garamond (masthead), EB Garamond (text) and Courier Prime (labels), self-hosted by the Vite font plugin.

Accessibility (NFR-5): visible labels on every field, errors announced with `role="alert"`, the checklist states "met / not met" in text and announces once when complete, the password toggle has a spoken label, and everything works by keyboard.

Switching email verification on later: set `REQUIRE_EMAIL_VERIFICATION=true` and configure SMTP (`MAIL_*`). Nothing else changes. The `verified` route middleware alias is rebound to `EnsureEmailIsVerifiedWhenRequired`, which checks the flag on each request.

Known gaps in this slice:

- Forgot password still says whether an email exists (Fortify's default). Make the reply identical for known and unknown emails.
- The Settings profile page still edits only `name`, not first name, last name or username.
- No data-leak check on passwords and no CAPTCHA, by choice; revisit if abuse appears.
- Terms and Privacy are placeholder text.
- Starter pieces are not copied into a new closet yet because the catalogue is empty.

### 6.2 Add page: photo to Closet (FR001-AP001 to AP012, NFR-3, NFR-10)

```mermaid
sequenceDiagram
    participant U as User
    participant W as Laravel (web)
    participant S as Object storage
    participant Q as Queue worker
    participant V as Cloud Vision
    participant R as rembg
    U->>W: POST photo
    W->>W: validate JPG or PNG, max 10 MB
    W->>S: store original
    W->>Q: dispatch AnalysePhoto job
    W-->>U: 202 + job id (progress indicator)
    Q->>V: detect garments (name, colour, category, box)
    V-->>Q: items with bounding boxes
    loop each detected item
        Q->>Q: crop box from original
        Q->>R: remove background
        R-->>Q: transparent PNG
        Q->>S: store cut-out
    end
    Q-->>W: results saved against the job
    U->>W: poll or receive result
    W-->>U: review list with cut-outs
    U->>W: edit names or categories, untick items, draw box for a missed item
    U->>W: POST selected items
    W->>W: authorise, create clothing_items rows
    W-->>U: redirect to Closet, toast "Added N items"
```

If the upload or recognition step fails, the original photo is kept and the user can retry (FR009-AP012). If Vision is down, the manual route (user draws a box and picks a category) still works.

### 6.3 Mirror: build and save an outfit (FR001-MP001 to MP009)

```mermaid
flowchart TD
    A([Open Mirror]) --> B["Load the user's items<br/>grouped by category"]
    B --> C{How to start?}
    C -- "Drag or tap a piece" --> D["Place on canvas in the browser<br/>position and size stored as percent"]
    C -- "Style Me" --> E{"Enough items?"}
    E -- No --> F["Show: Add more clothes to get outfit suggestions"]
    E -- Yes --> G["Pick one item per needed category,<br/>favour colours that go together"] --> D
    D --> H["Move, resize, remove, bring to front<br/>no server calls"]
    H --> I["Save outfit: name + items with placement"]
    I --> J{"Name present and<br/>unique for this user?"}
    J -- No --> K["Inline error"] --> I
    J -- Yes --> L{"All items belong<br/>to this user?"}
    L -- No --> M["Reject 403"]
    L -- Yes --> N[("outfits + outfit_items")]
    N --> O(["Toast: Outfit saved"])
```

### 6.4 Calendar: plan or log, with Google sync (FR001-C001 to C010)

```mermaid
flowchart TD
    A([Select a day]) --> B{"Day in the future?"}
    B -- Yes --> C["Plan outfit"]
    B -- "Today or past" --> D["Log outfit"]
    C --> E["Choose today's Mirror outfit or a saved outfit"]
    D --> E
    E --> F["Upsert calendar_entries row<br/>replaces any entry on that day<br/>copy pieces into calendar_entry_items"]
    F --> G(["Toast: Planned or Logged"])

    A --> H["Add event: title, date, time, location, outfit"]
    H --> I[("events row, sync_status = local or pending")]
    I --> J{"Google connected?"}
    J -- No --> K(["Saved in Veste only"])
    J -- Yes --> L["Queue job: create Google event<br/>outfit name and pieces in description"]
    L --> M{"Google call ok?"}
    M -- Yes --> N[("store google_event_id,<br/>sync_status = synced")]
    M -- "No (offline, expired)" --> O[("sync_status = failed<br/>retry on next sync")]
```

---

## 7. Design decisions and why

| #   | Decision                                                                                                                                                                                                                                             | Why                                                                                                                                                                                                                                  | Trade-off                                                                                                                                                                                                                                                                              |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| D1  | Use **Blade + Tailwind + Alpine.js** (changed 2026-10-16 from Inertia + React)                                                                                                                                                                       | The group chose it: it matches the proposal, every page is plain server-rendered HTML that anyone on the team can read, there is one rendering model to debug, and the whole front end is about 20 kB of gzipped JavaScript.         | Mirror and Add are the interactive pages and now rely on hand-structured Alpine code instead of components (see D38). Each page change is a full page load, so state such as the Mirror canvas must be saved as a draft. Tadi preferred React for Mirror; the group decided otherwise. |
| D2  | **One Laravel app** serves pages and API; no separate front-end host                                                                                                                                                                                 | Blade views are rendered by Laravel, so there is nothing to host separately. Same-origin cookies keep sessions, CSRF and the PWA simple.                                                                                             | Front end and back end deploy together.                                                                                                                                                                                                                                                |
| D3  | **PostgreSQL** in dev, CI and production                                                                                                                                                                                                             | Proposal specifies it. Matching engines avoids "works on SQLite, breaks on Postgres" (for example the `lower(name)` index and decimal handling).                                                                                     | Local Postgres install needed.                                                                                                                                                                                                                                                         |
| D4  | Unit tests still run on **in-memory SQLite** locally; CI overrides to Postgres                                                                                                                                                                       | Fast feedback locally, production parity in CI.                                                                                                                                                                                      | Slight local/CI divergence; CI is the source of truth.                                                                                                                                                                                                                                 |
| D5  | Keep `users.name` and add `first_name`, `last_name`, `username`                                                                                                                                                                                      | The starter kit's settings pages and tests use `name`. Registration will set `name = first + last`, so nothing breaks while we migrate the UI.                                                                                       | One derived field to keep in sync.                                                                                                                                                                                                                                                     |
| D6  | Settings live in a **`user_settings` table with typed boolean columns**, not a JSON blob                                                                                                                                                             | Reminder jobs need to query "who has this on". Booleans are validated by the database and map 1:1 to the Settings toggles. A row is created for every user in `User::booted`.                                                        | One extra table and a created-hook.                                                                                                                                                                                                                                                    |
| D7  | **Storage group derived from category** (enum method), not stored                                                                                                                                                                                    | A stored group could disagree with its category. Deriving makes that impossible.                                                                                                                                                     | Changing the mapping is a code change, not data.                                                                                                                                                                                                                                       |
| D8  | **Starter catalogue is global**; items copy by reference (`starter_piece_id`, `image_path` null)                                                                                                                                                     | Images are shared files. If each user had their own copy of the path, deleting an account (NFR-9) could delete a file others still use.                                                                                              | Reading an item's image needs a fallback to the catalogue.                                                                                                                                                                                                                             |
| D9  | **Calendar entries snapshot their pieces** in `calendar_entry_items`                                                                                                                                                                                 | FR003-C003 and Profile insights (most worn) need history. If entries only pointed at an outfit, editing or deleting the outfit would rewrite the past. `outfit_id` is nullable and `nullOnDelete`.                                   | Pieces are stored twice (outfit and entry).                                                                                                                                                                                                                                            |
| D10 | Canvas placement as **percent of canvas**                                                                                                                                                                                                            | Spec requirement so outfits look the same on any screen.                                                                                                                                                                             | Needs a fixed canvas aspect ratio.                                                                                                                                                                                                                                                     |
| D11 | `status` (planned or logged) is stored                                                                                                                                                                                                               | A past planned day is ambiguous (worn or not?). Storing it lets the user decide.                                                                                                                                                     | One more field to keep consistent.                                                                                                                                                                                                                                                     |
| D12 | Google tokens **encrypted** (`encrypted` cast) and hidden from serialisation                                                                                                                                                                         | Tokens grant calendar access. NFR-8 and NFR-9.                                                                                                                                                                                       | Rotating `APP_KEY` invalidates stored tokens.                                                                                                                                                                                                                                          |
| D13 | **`google_accounts` row exists only while connected**                                                                                                                                                                                                | The Settings switch is simply "does a row exist". Expiry deletes the row and the switch turns off, matching the spec.                                                                                                                | Re-connect requires the OAuth flow again.                                                                                                                                                                                                                                              |
| D14 | Events from Google are **fetched live, not stored**                                                                                                                                                                                                  | Avoids a second source of truth and stale copies. Only Veste-created events are stored, with `google_event_id` for later updates (FR010-C010).                                                                                       | Needs a live API call when the month loads. Cache briefly.                                                                                                                                                                                                                             |
| D15 | **Hard deletes**, no soft deletes                                                                                                                                                                                                                    | NFR-9 and FR009-SP009 require data to be gone.                                                                                                                                                                                       | No undo for deleted items.                                                                                                                                                                                                                                                             |
| D16 | **Database queue** first, Redis later                                                                                                                                                                                                                | One fewer service to run while the team learns the stack. Sessions, cache and queue already default to the database driver.                                                                                                          | Slower than Redis at scale. Revisit if NFR-10 (500 concurrent users) is at risk.                                                                                                                                                                                                       |
| D17 | **Fortify** for auth                                                                                                                                                                                                                                 | Already installed, secure defaults, headless so the UI is ours.                                                                                                                                                                      | Lockout needs a custom rate limiter (task below).                                                                                                                                                                                                                                      |
| D18 | Separate **rembg service**                                                                                                                                                                                                                           | rembg is Python. Running it as its own container keeps PHP deployment simple and isolates its memory use.                                                                                                                            | One more service to deploy.                                                                                                                                                                                                                                                            |
| D19 | **Policies on every model** (to be added with the controllers)                                                                                                                                                                                       | NFR-8 says hiding a button is never the only safeguard.                                                                                                                                                                              | Boilerplate, but cheap and testable.                                                                                                                                                                                                                                                   |
| D20 | **Two pages, one shared layout component**: `auth.login` and `auth.signup` both use `x-layouts.auth`                                                                                                                                                 | Separate URLs keep refresh, back and bookmarks working and let Fortify redirect errors to the right form. One layout keeps the masthead and tabs identical on every auth page.                                                       | Switching tabs is a full page load.                                                                                                                                                                                                                                                    |
| D21 | **`/` renders the login page** (no redirect hop); Fortify's `GET /login` renders the same page; `GET /register` redirects to `/signup`                                                                                                               | The landing page is the login page. Rendering directly saves a round trip, and `route('login')` links from auth middleware still land on the form.                                                                                   | Two URLs show the same page.                                                                                                                                                                                                                                                           |
| D22 | **Server validation is authoritative**; the client checklist copies the same Unicode patterns                                                                                                                                                        | A client check can be bypassed, so only the server can enforce. Copying Laravel's exact patterns stops the checklist and the server disagreeing.                                                                                     | The policy lives in two places; both are commented to point at each other.                                                                                                                                                                                                             |
| D23 | **One password policy in every environment**: 8+ characters, mixed case, number, symbol; no leak lookup                                                                                                                                              | Matches FR004-LS004. The starter silently required 12 characters and a leak check in production, which would contradict the spec and hide differences between dev and prod. The leak lookup adds an external dependency (NFR-7).     | Weaker than long passphrase guidance. The leak check can be added later.                                                                                                                                                                                                               |
| D24 | **Failure-only lockout keyed on email and IP**, 15 minutes from the fifth failure (`VesteLoginRateLimiter`)                                                                                                                                          | Meets FR010-LS010 exactly. The starter limiter counted successful logins too. Keying on email alone would let anyone lock a victim out; adding IP means an attacker only locks themselves.                                           | A shared network (campus) shares one IP, but the email is part of the key, so users are not locked together. Distributed attacks across many IPs are not stopped here.                                                                                                                 |
| D25 | **Generic login error, explicit sign up error**                                                                                                                                                                                                      | FR006-LS006 requires an identical message for wrong password and unknown email. The spec also requires `An account with this email already exists.` at sign up.                                                                      | Sign up can be used to probe for emails; mitigated by the sign up rate limit.                                                                                                                                                                                                          |
| D26 | **Lowercase email and username** in `NormalizeIdentityInput`, backed by `lower()` unique indexes                                                                                                                                                     | Postgres uniqueness is case-sensitive, so `A@x.com` and `a@x.com` would be two accounts. Middleware fixes the common path; the indexes are the safety net.                                                                           | Display case of a username is not preserved.                                                                                                                                                                                                                                           |
| D27 | **Email verification gate is a switch**, `REQUIRE_EMAIL_VERIFICATION`, default off; the `verified` alias is rebound                                                                                                                                  | No SMTP yet, so verification emails only reach the log and would lock every new user out. Emails are still sent, and flipping the flag later needs no route changes.                                                                 | Users can sign up with an email they do not own until the gate is on.                                                                                                                                                                                                                  |
| D28 | **Welcome toast via Fortify response classes** (`LoginResponse`, `RegisterResponse`)                                                                                                                                                                 | Fortify's supported extension point. Uses the starter's existing flash toast, so no new mechanism. Gives `Welcome back` and `Welcome to Veste, Sofia` (FR011-LS011).                                                                 | None meaningful.                                                                                                                                                                                                                                                                       |
| D29 | **Remember cookie lasts 30 days**, not Laravel's default of about five years                                                                                                                                                                         | FR008-LS008 says stay signed in on that device; five years on a lost or shared device is too long. NFR-8's 30 minute idle timeout applies to sessions without the box ticked.                                                        | Users re-enter their password monthly.                                                                                                                                                                                                                                                 |
| D30 | **Username is required at sign up**, shown with an `@` prefix                                                                                                                                                                                        | Profile and sharing need a handle, and collecting it once is friendlier than a nag later. Rules match FR002-SP002 plus a reserved list for names that clash with routes and roles.                                                   | One extra field at sign up.                                                                                                                                                                                                                                                            |
| D31 | **Names allow letters with single hyphens or apostrophes between letters**                                                                                                                                                                           | Decision by Tadi. Covers Anne-Marie, O'Brien and D’Souza while keeping the spec's "letters" intent. The curly apostrophe is accepted because phone keyboards insert it.                                                              | Names are stored as typed, so the two apostrophe styles are not merged. Spaces are still rejected ("Mary Jane").                                                                                                                                                                       |
| D32 | **`novalidate` forms with server messages, focus moved to the first error**                                                                                                                                                                          | One consistent set of messages that matches the proposal's copy, instead of varying browser bubbles. Moving focus helps keyboard and screen reader users.                                                                            | A round trip to see most errors; the password checklist and match check give instant feedback where it matters.                                                                                                                                                                        |
| D33 | **Team palette through semantic tokens; self-hosted fonts**                                                                                                                                                                                          | Using `bg-background`, `bg-primary` and similar means dark mode and later pages stay consistent, and Edilson's palette remains the single source. The Vite font plugin self-hosts the fonts, so no third-party request at page load. | The primary button is the palette's deep green, not the brown in the mockup.                                                                                                                                                                                                           |
| D34 | **Terms and Privacy are public stub pages, opened in a new tab**                                                                                                                                                                                     | The checkbox must link somewhere real. A new tab keeps the half-filled form intact.                                                                                                                                                  | Text is placeholder until the team writes the real policy.                                                                                                                                                                                                                             |
| D35 | **`/dashboard` replaced by `/closet`**                                                                                                                                                                                                               | Closet is the default page after login (FR011-LS011). Keeping a dashboard route would be dead code.                                                                                                                                  | Sidebar link text changed from Dashboard to Closet.                                                                                                                                                                                                                                    |
| D36 | **Sign up is rate limited** (10 per minute per IP)                                                                                                                                                                                                   | Cheap protection against scripted account creation. Attached to Fortify's route after the route table is built.                                                                                                                      | A classroom on one network could hit the limit if everyone signs up in the same minute.                                                                                                                                                                                                |
| D37 | **Native `<dialog>` for the delete-account confirmation**                                                                                                                                                                                            | The browser provides the focus trap, Escape to close and backdrop, so there is no modal library to maintain.                                                                                                                         | Styling is limited to what CSS allows on `<dialog>`.                                                                                                                                                                                                                                   |
| D38 | **Mirror will be one Alpine component** holding a single list of pieces (id, x, y, width, height, z), drawn from that list, with pointer events for touch and mouse, saved with `fetch` (JSON plus CSRF token) and kept as a draft in `localStorage` | One source of truth avoids the usual vanilla-JS bug of the page and the data disagreeing. A background save keeps the canvas if saving fails (spec), and the draft carries "today's Mirror outfit" to the Calendar page.             | Needs discipline: logic stays in the component, never in scattered DOM edits. `interactjs` is the fallback if drag and resize get fiddly.                                                                                                                                              |

---

## 8. Deployment plan

Recommendation: **deploy the whole app on Railway, and skip Vercel.**

Why not Vercel for the front end: the pages are Blade views rendered by Laravel controllers, and they share its session and CSRF cookies. There is no standalone front-end build that talks to an API. Moving the front end to Vercel would mean rebuilding it as a separate app, rebuilding auth as a token-based API, and adding CORS and cross-site cookies, which costs weeks the schedule does not have. It also gives no benefit, because Vite already builds the assets into `public/build` and Laravel serves them.

Railway project layout:

| Service    | What                                | Notes                                                                                                                                            |
| ---------- | ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| `web`      | Laravel app                         | Build runs `composer install --no-dev` and `npm ci && npm run build`. Start runs migrations then serves. Needs PHP extensions `pdo_pgsql`, `gd`. |
| `worker`   | Same repo, `php artisan queue:work` | Photo analysis, Google sync, reminders.                                                                                                          |
| `postgres` | Railway PostgreSQL                  | Provides a connection string; set it as `DB_URL`.                                                                                                |
| `rembg`    | Small Python container              | Added in Sprint 2 when the Add page is built.                                                                                                    |
| storage    | S3-compatible bucket                | Railway bucket, Cloudflare R2 or AWS S3. Set `FILESYSTEM_DISK=s3`.                                                                               |

Laravel's own hosted option is **Laravel Cloud**. It is the lowest-effort route for Laravel specifically, but I have not verified its current pricing or plan limits, so check before choosing. Railway is a fine choice here mainly because we need several services (web, worker, Python sidecar, Postgres) in one project.

Production environment checklist: `APP_ENV=production`, `APP_DEBUG=false`, generated `APP_KEY`, `DB_URL`, `SESSION_LIFETIME=30`, `SESSION_SECURE_COOKIE=true`, `APP_URL` as the HTTPS domain, real mail provider, `FILESYSTEM_DISK=s3`. Leave `REQUIRE_EMAIL_VERIFICATION=false` until SMTP works. `REMEMBER_ME_DAYS` defaults to 30.

Get a staging deploy up as soon as login works. Deploying for the first time in the final sprint is the most common way to lose a demo.

---

## 9. Packages

Nothing is installed yet beyond what the starter kit ships. This is what we will need and when.

Needed for the baseline (now): none. Run `composer install` and `npm install`.

Composer (PHP):

| Package                       | When     | Why                                                                                                                                           |
| ----------------------------- | -------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `laravel/socialite`           | Sprint 3 | Google OAuth for Calendar connect. The plain HTTP client handles the Calendar REST calls, so the very large `google/apiclient` is not needed. |
| `league/flysystem-aws-s3-v3`  | Sprint 2 | S3-compatible storage driver for images.                                                                                                      |
| `intervention/image-laravel`  | Sprint 2 | Crop detected garments from the photo and resize thumbnails (needs the `gd` PHP extension).                                                   |
| Google Cloud Vision           | Sprint 2 | Either `google/cloud-vision` or call the REST API with the HTTP client. Decide when building Add.                                             |
| `pestphp/pest-plugin-browser` | optional | Real-browser end-to-end tests that follow user paths. Check it supports the installed Pest version first.                                     |

npm (front end):

| Package           | When                 | Why                                                                                                               |
| ----------------- | -------------------- | ----------------------------------------------------------------------------------------------------------------- |
| `vite-plugin-pwa` | Sprint 2             | Web manifest and service worker so Veste is installable. Confirm compatibility with Vite 8 and `vite-plus` first. |
| `alpinejs`        | Installed 2026-10-16 | Small interactions in Blade pages (password toggle, live checklist, dialogs) and the Mirror component.            |
| `colord`          | Sprint 2             | Colour maths (hex to HSL) for Style Me colour matching. Small and has no dependencies.                            |
| `date-fns`        | Sprint 3             | Calendar grid and date handling.                                                                                  |

Move and resize of pieces on the canvas is built with pointer events inside one Alpine component (D38). If that gets fiddly, `interactjs` is the usual shortcut for drag and resize with touch and mouse.

PHP extensions needed locally and in deployment: `pdo_pgsql`, `gd`, `mbstring`, `openssl`.

---

## 10. Local setup baseline

Chosen for low memory use: bare PHP CLI and Composer, no Herd, no Docker, no web server. The app runs with `php artisan serve` and the PostgreSQL 18 service that is already installed.

Installed on 2026-10-13 (Windows):

- PHP 8.4.25 via `winget install PHP.PHP.8.4`, with `php.ini` created and `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `zip` enabled.
- Composer 2.10.3 as `%USERPROFILE%\composer-bin\composer.phar` plus a `composer.bat` wrapper, on the user PATH. Open a new terminal for PATH changes to apply.
- `composer install`, `npm install`, `.env` created from `.env.example`, app key generated.

Verified without a database: `pint --test` passes, PHPStan passes (run with `--memory-limit=768M`, the 128M default crashes). After the Blade port there is no TypeScript, so `tsc` is gone; `npm run check` lints and formats the JavaScript.

Database steps (done 2026-10-13):

1. Created the `veste` database and set `DB_PASSWORD` in `.env`.
2. `php artisan migrate` ran all 11 migrations on Postgres 18.
3. `npm run build` (the Pest suite needs `public/build/manifest.json`, otherwise every page test fails with a Vite manifest error).
4. `php artisan test`: 42 tests, 38 passed, 4 skipped (the two-factor tests, skipped because the feature is disabled). Passes on both in-memory SQLite (the default) and Postgres.

To run the suite against Postgres without wiping the dev database, use the separate `veste_test` database and override the environment for that one command:

```powershell
$env:DB_CONNECTION='pgsql'; $env:DB_DATABASE='veste_test'; $env:DB_PASSWORD='<your password>'; php artisan test
```

Never point the test run at `veste`: `RefreshDatabase` drops and recreates the tables.

Run the app with `composer dev`, or `php artisan serve` after `npm run build`.

Gotcha: `composer remove` or `composer update` can appear to hang at the `boost:update` post-update script (Laravel Boost). The packages are already changed by then; stop it, then run `composer dump-autoload` and `php artisan package:discover`.

Status of the Sprint 1 schema work: migrated and tested on both engines. Sprint 1 task 2 is done.

---

## 11. To-do list and why

Order matters. Each item says why it is where it is.

### Sprint 1 (Oct 1 to Oct 15): foundation

| #   | Task                                                                                                                                                                         | Why                                                                                                          |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| 1   | ~~Install PHP and Composer, run `composer setup`~~ Done                                                                                                                      | Nothing can be verified until it runs.                                                                       |
| 2   | ~~Run the new migrations on local Postgres, fix any issues, run `composer test`~~ Done: migrations and 42 tests pass on SQLite and Postgres                                  | The schema was written without being executed.                                                               |
| 3   | Seed the starter catalogue (10 pieces) and its images                                                                                                                        | FR002-AP002 and the Settings "show starter pieces" toggle need real data. Needs 10 image assets from design. |
| 4   | ~~Auth to spec: first and last name, username, terms, password rules and live checklist, exact error copy~~ Done 2026-10-14                                                  | FR001 to FR005-LS.                                                                                           |
| 5   | ~~Lockout: 5 failures then 15 minutes~~ Done: failure-only limiter, `VesteLoginRateLimiter`                                                                                  | FR010-LS010.                                                                                                 |
| 6   | ~~Session lifetime 30 minutes idle~~ Done: default in `config/session.php` and `.env.example`                                                                                | NFR-8.                                                                                                       |
| 7   | ~~Redirect to Closet after login and sign up; Closet route stub~~ Done                                                                                                       | FR011-LS011.                                                                                                 |
| 8   | ~~Decide about email verification~~ Decided: gate off, emails still logged, switch `REQUIRE_EMAIL_VERIFICATION`                                                              | See D27.                                                                                                     |
| 9   | ~~Update `resources/js/types/auth.ts` for the new fields~~ No longer applies: the front end has no TypeScript after the Blade port                                           | Views read the `User` model directly.                                                                        |
| 10  | Veste theme and app shell: palette (Edilson, done), fonts and auth pages (done), signed-in header navigation (done, simple), pill bottom navigation for phones (still to do) | Every later page builds on this shell.                                                                       |
| 11  | ~~End-to-end tests for sign up, login, lockout, reset~~ Done: 96 tests pass on SQLite and Postgres                                                                           | Matches the proposal's TDD plan.                                                                             |
| 12  | Staging deploy on Railway                                                                                                                                                    | Surfaces environment problems early.                                                                         |
| 13  | ~~Remove `laravel_default.tsx`~~ Done with the Blade port; rename the repo's package metadata                                                                                | Housekeeping.                                                                                                |

Follow-ups from the login and sign up work (F1 to F6; do before the Sprint 1 demo if time allows):

| #   | Task                                                                                                                     | Why                                                                         |
| --- | ------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------- |
| F1  | ~~Restyle forgot password, reset password, verify email and confirm password in the Veste frame~~ Done in the Blade port | They share one frame now, so the auth journey is consistent.                |
| F2  | Make forgot password reply the same whether or not the email exists                                                      | Avoids revealing accounts; Fortify's default does reveal them.              |
| F3  | Eyeball the checklist "met" state, dark mode and focus rings in a browser                                                | Error states were checked by the HTTP walkthrough, but not these.           |
| F4  | Connect SMTP, then set `REQUIRE_EMAIL_VERIFICATION=true`                                                                 | Real verification and real password reset emails.                           |
| F5  | Replace the Terms and Privacy placeholder text                                                                           | Required before real users sign up.                                         |
| F6  | Settings profile: edit first name, last name and username (`personNameRules`, `usernameRules` already exist)             | Settings still edits only `name`, which can drift from first and last name. |

### Sprint 2 (Oct 16 to Oct 29): wardrobe

| #   | Task                                                                                                      | Why                                                                                                                                                                                            |
| --- | --------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 14  | `ClothingItemPolicy`, Closet controller (list, filter, search, empty states)                              | Closet is the landing page and the base for Mirror and Add. NFR-2: results under 1 second at 10,000 items; the `(user_id, category)` index supports it, add a trigram index if search is slow. |
| 15  | Mirror: one Alpine component for the canvas, tray, save, load, delete, Style Me, with a saved draft (D38) | Core feature. Browser-side placement, server-side ownership check.                                                                                                                             |
| 16  | Add, manual path first: upload, validation, review, save                                                  | Gets the page working end to end without external services.                                                                                                                                    |
| 17  | Add, automatic path: Vision detection, cropping, rembg, progress indicator                                | Highest risk item. Built after the manual path so a failure here does not block the demo. NFR-3 target is 15 seconds.                                                                          |
| 18  | PWA manifest and service worker                                                                           | The app is specified as a PWA; do it before the pages multiply.                                                                                                                                |

### Sprint 3 (Oct 30 to Nov 13): calendar and profile

| #   | Task                                                               | Why                                                                                            |
| --- | ------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------- |
| 19  | Calendar: plan and log, one per day, recent logs                   | FR001 to FR006-C.                                                                              |
| 20  | Weather with short cache and "Forecast not available yet" fallback | FR007-C007; caching limits API calls.                                                          |
| 21  | Google OAuth, event read, create, update, delete                   | FR008 to FR010-C. Start the Google Cloud project and consent screen early; approval can stall. |
| 22  | Profile: stats, insights, grid, favourites                         | Insights read from `calendar_entry_items`.                                                     |

### Sprint 4 (Nov 14 to Nov 28): settings, hardening, demo

| #   | Task                                                                         | Why                                                                                             |
| --- | ---------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| 23  | Settings: autosave toggles with "Saved" toast and rollback on failure        | FR011-SP011 and the error handling table.                                                       |
| 24  | Reminders (outfit of the day, planner) via scheduled queue jobs and web push | FR006-SP006. Needs a push subscription table (not modelled yet).                                |
| 25  | Account deletion including stored image files                                | The database cascade removes rows, but files in object storage need an explicit delete (NFR-9). |
| 26  | Accessibility pass to WCAG 2.1 AA                                            | NFR-5.                                                                                          |
| 27  | Coverage gate at 70% in CI                                                   | NFR-11.                                                                                         |
| 28  | Production deploy, HTTPS, mail provider, demo data                           | Final delivery.                                                                                 |

---

## 12. Open questions

These come from gaps or ambiguities in the proposal. Each affects the schema or scope.

1. **Profile "likes" and "shares".** The Profile mockup shows "132 shares" and FR006-PP006 says "likes". Likes imply other users can see and like looks, which needs a public profile route, follow or visibility rules, and an `outfit_likes` table. Is this in scope for the semester?
2. **Highlights** (FR009-PP009). Is a highlight a saved group of outfits per category, like Instagram highlights? Needs a table if yes.
3. **Private vs shared profile.** If "Share profile" exists, what does a visitor see, and do they need an account?
4. **Storage group mapping.** I mapped Tops, Dresses, Outerwear to Hanger; Bottoms, Accessories to Drawer; Shoes to Shoe Rack. The proposal names the groups but not the mapping. Confirm.
5. **Email verification.** Resolved 2026-10-14: the gate is off and switchable (D27). Revisit when SMTP is connected.
6. **Two-factor authentication.** Not in the proposal. Leave disabled?
7. **React/Inertia vs Blade** (D1). Resolved 2026-10-16: the group chose Blade with Alpine.js. The proposal said "HTML, Tailwind CSS and JavaScript", which Blade with Alpine.js satisfies, so the stack now matches what was submitted (apart from the framework versions).
8. **Recognition provider.** Google Cloud Vision is named as an example. It needs a billing-enabled Google account. Acceptable?
9. **Starter piece artwork.** Who supplies the 10 images?
10. **Coverage target.** NFR-11 says 70% unit-test coverage, while our working rule favours end-to-end tests. Feature tests that exercise the real routes count toward coverage, so this is compatible, but confirm how the course measures it.
11. **Apostrophes in names.** Resolved 2026-10-15: allowed (D31).
12. **Username at sign up.** Resolved 2026-10-15: stays required (D30).
13. **Primary button colour.** Resolved 2026-10-15: Edilson's palette green, not the mockup's brown (D33).
