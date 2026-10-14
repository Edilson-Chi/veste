# Veste: Technical README (Tadi)

Working document for the Veste codebase. It describes the system as it is today, as we are building it, and why each choice was made. Source of requirements: *COMP 3520 Assignment 1, Project Proposal, Group 6* (Oct 4, 2026). Requirement IDs such as FR004-MP004 and NFR-8 refer to that document.

Last updated: 2026-10-13.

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

| Page | Purpose | Sprint |
|---|---|---|
| Login / Sign up | Account creation, lockout, password reset. Lands on Closet. | 1 |
| Closet | Grid of the user's pieces with category chips and search. | 2 |
| Mirror | Drag, resize, layer pieces on a canvas. Save, load, delete outfits. Style Me. | 2 |
| Add | Photo to detected, cut-out garments, review, save to Closet. | 2 |
| Profile | Stats, style insights, looks grid, favourites. | 3 |
| Calendar | Plan or log one outfit per day, weather, Google Calendar events. | 3 |
| Settings | Account, preferences, reminders, privacy, Google, delete account. | 4 |

---

## 2. Contribution record

Purpose: show clearly what came from the Laravel React starter kit, what Tadi wrote, and what was written with AI assistance. Update this table every time something is committed.

### 2.1 Starter kit (not authored by us)

Everything in the first commit apart from the items below. Provided by the starter kit:

- Laravel 13 app skeleton, Fortify authentication (register, login, logout, forgot and reset password, email verification, password confirmation).
- Settings area: profile update, delete account, password change, appearance (light/dark).
- Inertia 3 + React 19 + TypeScript front end, shadcn-style UI components under `resources/js/components/ui`, app shell with sidebar/header layouts.
- Tooling: Pest, Pint, Larastan/PHPStan, Vite (`vite-plus`), Wayfinder, GitHub Actions workflow, Dependabot.
- Placeholder dashboard (grey boxes).

### 2.2 Commit log

Git author is shown as recorded in the repository.

| Date | Commit | Author (git) | What changed | Origin |
|---|---|---|---|---|
| 2026-10-03 | `46233ba` "Fist commint, database connected" | BiggBoss | Imported the starter kit as the project base and connected a database (the connection settings themselves are not in the repo; `.env` is git-ignored). | Starter kit + Tadi |
| 2026-10-03 | `3c431fa` "First welcome" | BiggBoss | Replaced the default landing page with a minimal "Hello World" page and kept the original as `resources/js/pages/laravel_default.tsx` for reference. | Tadi |
| 2026-10-13 | `5ab31fe` "Add TADI_README technical doc and shared Claude context" | Tadiwanashe Munyanyi | First draft of this document (since replaced by this version, still in history) and `.claude/CLAUDE.md` shared project context. | Tadi, AI-assisted (Claude) |
| 2026-10-13 | `7cba9bc` "Add Veste schema, models, factories; use Postgres in env and CI; add TADI_README" | Tadiwanashe Munyanyi | Sprint 1 schema redesign (see 2.3). | Tadi, AI-assisted (Claude) |
| 2026-10-13 | `a1fa14e` "Merge origin/tadi" | Tadiwanashe Munyanyi | Merged the earlier `tadi` branch; kept this README, added `.claude/CLAUDE.md`. | Tadi |

> Identity note: the two October 3 commits are authored as "BiggBoss"; later commits use "Tadiwanashe Munyanyi". Repository owner is Edilson Chi (`Edilson-Chi/veste`); work goes on feature branches and reaches `main` by pull request, never by direct commit.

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

---

## 3. Architecture as it is today

The repository is the stock Laravel React starter kit with one custom page. There is no Veste domain logic yet.

```mermaid
flowchart LR
    B["Browser<br/>React 19 + Inertia"] -->|"HTTP"| L["Laravel 13<br/>routes, controllers, Fortify"]
    L -->|"Inertia::render(page, props)"| B
    L --> D[("Database<br/>SQLite default,<br/>Postgres configured now")]
    L --> Q["Database-backed<br/>sessions, cache, queue"]
    L --> M["Mail driver: log"]
```

Request lifecycle (Inertia):

```mermaid
sequenceDiagram
    participant U as User
    participant R as routes/web.php
    participant C as Controller or Fortify action
    participant I as Inertia
    participant P as React page
    U->>R: first visit (full page load)
    R->>C: matched route
    C->>I: Inertia::render("page", props)
    I-->>U: HTML shell + page props
    U->>P: React hydrates the page
    U->>R: later link click (XHR with X-Inertia header)
    R->>C: same pipeline
    I-->>P: JSON props only, React swaps the page
```

Current routes: `/` (welcome), `/dashboard` (auth + verified), `/settings/*` (profile, security, appearance), plus Fortify's auth routes.

Things that are scaffolded but not active:

- Two-factor authentication: the User model docblock, a request class and a stub `withTwoFactor()` factory exist, but the feature is not enabled in `config/fortify.php` and no 2FA columns are migrated. Not required by the proposal.
- Email verification is enabled and the dashboard requires it. The proposal does not mention verification (see open questions).

---

## 4. Target architecture

```mermaid
flowchart TB
    subgraph Client["Client (PWA)"]
        UI["React 19 pages via Inertia<br/>Tailwind 4, service worker, manifest"]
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

- One deployable Laravel app serves the pages and handles requests. React is not a separate SPA (see decision D1).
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

| Rule | Requirement | Mechanism |
|---|---|---|
| One outfit per user per day | FR005-C005 | `unique(user_id, entry_date)` |
| Outfit names unique per user, ignoring case | Mirror error handling | unique index on `(user_id, lower(name))` |
| Same piece placed once per outfit | Mirror | `unique(outfit_id, clothing_item_id)` |
| Account deletion removes all of the user's data | NFR-9, FR009-SP009 | `cascadeOnDelete` on every `user_id` |
| Shared starter catalogue survives account deletion | FR002-AP002 | no `user_id` on `starter_pieces`; items reference it with `nullOnDelete` |
| Username unique | FR002-SP002 | `unique(username)` |

---

## 6. Key flows

### 6.1 Sign up, log in and lockout (FR001-LS001 to FR011-LS011)

```mermaid
flowchart TD
    A([Visit /login or /register]) --> B{Has account?}
    B -- No --> C["Register form:<br/>first, last, email, password, confirm, terms"]
    C --> D{"Validation passes?<br/>names letters only, unique email,<br/>8+ chars, upper, lower, number, symbol"}
    D -- No --> C
    D -- Yes --> E["Create user (hashed password)<br/>+ default user_settings<br/>+ copy starter pieces"]
    E --> H
    B -- Yes --> F["Login form: email, password, remember me"]
    F --> G{"Throttle: 5 failures<br/>in 15 minutes?"}
    G -- Yes --> L["Locked for 15 minutes"]
    G -- No --> I{Credentials valid?}
    I -- No --> J["Show: Email or password is incorrect."] --> F
    I -- Yes --> H["Start session (30 min idle)"]
    H --> K(["Redirect to Closet"])
```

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

| # | Decision | Why | Trade-off |
|---|---|---|---|
| D1 | Keep **Inertia + React** (proposal said HTML, Tailwind, JS) | Mirror is an interactive canvas with drag, resize, touch and mouse. That is far less error-prone in components than hand-rolled DOM code. Inertia gives server-side routing and auth with no separate API. | Deviates from the proposal text. Team and instructor should agree; it is the same Laravel backend. |
| D2 | **One Laravel app** serves pages and API; no separate front-end host | Inertia pages are rendered by Laravel controllers, so there is nothing to host separately. Same-origin cookies keep sessions, CSRF and the PWA simple. | Front end and back end deploy together. |
| D3 | **PostgreSQL** in dev, CI and production | Proposal specifies it. Matching engines avoids "works on SQLite, breaks on Postgres" (for example the `lower(name)` index and decimal handling). | Local Postgres install needed. |
| D4 | Unit tests still run on **in-memory SQLite** locally; CI overrides to Postgres | Fast feedback locally, production parity in CI. | Slight local/CI divergence; CI is the source of truth. |
| D5 | Keep `users.name` and add `first_name`, `last_name`, `username` | The starter kit's settings pages and tests use `name`. Registration will set `name = first + last`, so nothing breaks while we migrate the UI. | One derived field to keep in sync. |
| D6 | Settings live in a **`user_settings` table with typed boolean columns**, not a JSON blob | Reminder jobs need to query "who has this on". Booleans are validated by the database and map 1:1 to the Settings toggles. A row is created for every user in `User::booted`. | One extra table and a created-hook. |
| D7 | **Storage group derived from category** (enum method), not stored | A stored group could disagree with its category. Deriving makes that impossible. | Changing the mapping is a code change, not data. |
| D8 | **Starter catalogue is global**; items copy by reference (`starter_piece_id`, `image_path` null) | Images are shared files. If each user had their own copy of the path, deleting an account (NFR-9) could delete a file others still use. | Reading an item's image needs a fallback to the catalogue. |
| D9 | **Calendar entries snapshot their pieces** in `calendar_entry_items` | FR003-C003 and Profile insights (most worn) need history. If entries only pointed at an outfit, editing or deleting the outfit would rewrite the past. `outfit_id` is nullable and `nullOnDelete`. | Pieces are stored twice (outfit and entry). |
| D10 | Canvas placement as **percent of canvas** | Spec requirement so outfits look the same on any screen. | Needs a fixed canvas aspect ratio. |
| D11 | `status` (planned or logged) is stored | A past planned day is ambiguous (worn or not?). Storing it lets the user decide. | One more field to keep consistent. |
| D12 | Google tokens **encrypted** (`encrypted` cast) and hidden from serialisation | Tokens grant calendar access. NFR-8 and NFR-9. | Rotating `APP_KEY` invalidates stored tokens. |
| D13 | **`google_accounts` row exists only while connected** | The Settings switch is simply "does a row exist". Expiry deletes the row and the switch turns off, matching the spec. | Re-connect requires the OAuth flow again. |
| D14 | Events from Google are **fetched live, not stored** | Avoids a second source of truth and stale copies. Only Veste-created events are stored, with `google_event_id` for later updates (FR010-C010). | Needs a live API call when the month loads. Cache briefly. |
| D15 | **Hard deletes**, no soft deletes | NFR-9 and FR009-SP009 require data to be gone. | No undo for deleted items. |
| D16 | **Database queue** first, Redis later | One fewer service to run while the team learns the stack. Sessions, cache and queue already default to the database driver. | Slower than Redis at scale. Revisit if NFR-10 (500 concurrent users) is at risk. |
| D17 | **Fortify** for auth | Already installed, secure defaults, headless so the UI is ours. | Lockout needs a custom rate limiter (task below). |
| D18 | Separate **rembg service** | rembg is Python. Running it as its own container keeps PHP deployment simple and isolates its memory use. | One more service to deploy. |
| D19 | **Policies on every model** (to be added with the controllers) | NFR-8 says hiding a button is never the only safeguard. | Boilerplate, but cheap and testable. |

---

## 8. Deployment plan

Recommendation: **deploy the whole app on Railway, and skip Vercel.**

Why not Vercel for the front end: with Inertia, React pages are returned by Laravel controllers and share its session and CSRF cookies. There is no standalone front-end build that talks to an API. Putting React on Vercel would mean rebuilding auth as a token-based API, adding CORS and cross-site cookies, and losing Inertia's routing, which costs weeks the schedule does not have. It also gives no benefit, because Vite already builds the assets into `public/build` and Laravel serves them.

Railway project layout:

| Service | What | Notes |
|---|---|---|
| `web` | Laravel app | Build runs `composer install --no-dev` and `npm ci && npm run build`. Start runs migrations then serves. Needs PHP extensions `pdo_pgsql`, `gd`. |
| `worker` | Same repo, `php artisan queue:work` | Photo analysis, Google sync, reminders. |
| `postgres` | Railway PostgreSQL | Provides a connection string; set it as `DB_URL`. |
| `rembg` | Small Python container | Added in Sprint 2 when the Add page is built. |
| storage | S3-compatible bucket | Railway bucket, Cloudflare R2 or AWS S3. Set `FILESYSTEM_DISK=s3`. |

Laravel's own hosted option is **Laravel Cloud**. It is the lowest-effort route for Laravel specifically, but I have not verified its current pricing or plan limits, so check before choosing. Railway is a fine choice here mainly because we need several services (web, worker, Python sidecar, Postgres) in one project.

Production environment checklist: `APP_ENV=production`, `APP_DEBUG=false`, generated `APP_KEY`, `DB_URL`, `SESSION_LIFETIME=30`, `SESSION_SECURE_COOKIE=true`, `APP_URL` as the HTTPS domain, real mail provider, `FILESYSTEM_DISK=s3`.

Get a staging deploy up as soon as login works. Deploying for the first time in the final sprint is the most common way to lose a demo.

---

## 9. Packages

Nothing is installed yet beyond what the starter kit ships. This is what we will need and when.

Needed for the baseline (now): none. Run `composer install` and `npm install`.

Composer (PHP):

| Package | When | Why |
|---|---|---|
| `laravel/socialite` | Sprint 3 | Google OAuth for Calendar connect. The plain HTTP client handles the Calendar REST calls, so the very large `google/apiclient` is not needed. |
| `league/flysystem-aws-s3-v3` | Sprint 2 | S3-compatible storage driver for images. |
| `intervention/image-laravel` | Sprint 2 | Crop detected garments from the photo and resize thumbnails (needs the `gd` PHP extension). |
| Google Cloud Vision | Sprint 2 | Either `google/cloud-vision` or call the REST API with the HTTP client. Decide when building Add. |
| `pestphp/pest-plugin-browser` | optional | Real-browser end-to-end tests that follow user paths. Check it supports the installed Pest version first. |

npm (front end):

| Package | When | Why |
|---|---|---|
| `vite-plugin-pwa` | Sprint 2 | Web manifest and service worker so Veste is installable. Confirm compatibility with Vite 8 and `vite-plus` first. |
| `@dnd-kit/core` | Sprint 2 | Drag a piece from the tray onto the canvas, with touch and mouse. |
| `colord` | Sprint 2 | Colour maths (hex to HSL) for Style Me colour matching. Small and has no dependencies. |
| `date-fns` | Sprint 3 | Calendar grid and date handling. |

Move and resize of pieces on the canvas can be built with pointer events directly. If that gets fiddly, `react-rnd` is the usual shortcut; check React 19 support before adding.

PHP extensions needed locally and in deployment: `pdo_pgsql`, `gd`, `mbstring`, `openssl`.

---

## 10. Local setup baseline

Chosen for low memory use: bare PHP CLI and Composer, no Herd, no Docker, no web server. The app runs with `php artisan serve` and the PostgreSQL 18 service that is already installed.

Installed on 2026-10-13 (Windows):

- PHP 8.4.25 via `winget install PHP.PHP.8.4`, with `php.ini` created and `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `zip` enabled.
- Composer 2.10.3 as `%USERPROFILE%\composer-bin\composer.phar` plus a `composer.bat` wrapper, on the user PATH. Open a new terminal for PATH changes to apply.
- `composer install`, `npm install`, `.env` created from `.env.example`, app key generated, Wayfinder routes generated.

Verified without a database: `pint --test` passes, PHPStan passes (run with `--memory-limit=768M`, the 128M default crashes), `tsc --noEmit` passes.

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

Run the app with `composer dev`.

Status of the Sprint 1 schema work: migrated and tested on both engines. Sprint 1 task 2 is done.

---

## 11. To-do list and why

Order matters. Each item says why it is where it is.

### Sprint 1 (Oct 1 to Oct 15): foundation

| # | Task | Why |
|---|---|---|
| 1 | ~~Install PHP and Composer, run `composer setup`~~ Done | Nothing can be verified until it runs. |
| 2 | ~~Run the new migrations on local Postgres, fix any issues, run `composer test`~~ Done: migrations and 42 tests pass on SQLite and Postgres | The schema was written without being executed. |
| 3 | Seed the starter catalogue (10 pieces) and its images | FR002-AP002 and the Settings "show starter pieces" toggle need real data. Needs 10 image assets from design. |
| 4 | Auth to spec: first and last name, username, terms checkbox, password rules and live checklist, exact error copy | FR001 to FR005-LS. Current form has a single name field. |
| 5 | Lockout: 5 failures then 15 minutes | FR010-LS010. The starter limiter is 5 per minute. Replace with a 15 minute window limiter. |
| 6 | Session lifetime 30 minutes idle | NFR-8. Done in `.env.example`; also set in production. |
| 7 | Redirect to Closet after login and sign up; add a Closet route stub | FR011-LS011. Dashboard is a placeholder today. |
| 8 | Decide about email verification | Currently blocks the dashboard. The spec lands users in Closet right after sign up. |
| 9 | Update `resources/js/types/auth.ts` and the shared Inertia user props for the new fields | The front end types lag the new columns. |
| 10 | Veste theme and app shell: colours, serif and mono fonts, pill bottom navigation | Every later page builds on this shell. Doing it once avoids rework. |
| 11 | End-to-end tests for register, login, lockout, reset | Matches the proposal's TDD plan and the team rule to test as a user would. |
| 12 | Staging deploy on Railway | Surfaces environment problems early. |
| 13 | Rename the repo's package metadata and remove `laravel_default.tsx` when no longer useful | Housekeeping. |

### Sprint 2 (Oct 16 to Oct 29): wardrobe

| # | Task | Why |
|---|---|---|
| 14 | `ClothingItemPolicy`, Closet controller (list, filter, search, empty states) | Closet is the landing page and the base for Mirror and Add. NFR-2: results under 1 second at 10,000 items; the `(user_id, category)` index supports it, add a trigram index if search is slow. |
| 15 | Mirror: canvas, tray, save, load, delete, Style Me | Core feature. Browser-side placement, server-side ownership check. |
| 16 | Add, manual path first: upload, validation, review, save | Gets the page working end to end without external services. |
| 17 | Add, automatic path: Vision detection, cropping, rembg, progress indicator | Highest risk item. Built after the manual path so a failure here does not block the demo. NFR-3 target is 15 seconds. |
| 18 | PWA manifest and service worker | The app is specified as a PWA; do it before the pages multiply. |

### Sprint 3 (Oct 30 to Nov 13): calendar and profile

| # | Task | Why |
|---|---|---|
| 19 | Calendar: plan and log, one per day, recent logs | FR001 to FR006-C. |
| 20 | Weather with short cache and "Forecast not available yet" fallback | FR007-C007; caching limits API calls. |
| 21 | Google OAuth, event read, create, update, delete | FR008 to FR010-C. Start the Google Cloud project and consent screen early; approval can stall. |
| 22 | Profile: stats, insights, grid, favourites | Insights read from `calendar_entry_items`. |

### Sprint 4 (Nov 14 to Nov 28): settings, hardening, demo

| # | Task | Why |
|---|---|---|
| 23 | Settings: autosave toggles with "Saved" toast and rollback on failure | FR011-SP011 and the error handling table. |
| 24 | Reminders (outfit of the day, planner) via scheduled queue jobs and web push | FR006-SP006. Needs a push subscription table (not modelled yet). |
| 25 | Account deletion including stored image files | The database cascade removes rows, but files in object storage need an explicit delete (NFR-9). |
| 26 | Accessibility pass to WCAG 2.1 AA | NFR-5. |
| 27 | Coverage gate at 70% in CI | NFR-11. |
| 28 | Production deploy, HTTPS, mail provider, demo data | Final delivery. |

---

## 12. Open questions

These come from gaps or ambiguities in the proposal. Each affects the schema or scope.

1. **Profile "likes" and "shares".** The Profile mockup shows "132 shares" and FR006-PP006 says "likes". Likes imply other users can see and like looks, which needs a public profile route, follow or visibility rules, and an `outfit_likes` table. Is this in scope for the semester?
2. **Highlights** (FR009-PP009). Is a highlight a saved group of outfits per category, like Instagram highlights? Needs a table if yes.
3. **Private vs shared profile.** If "Share profile" exists, what does a visitor see, and do they need an account?
4. **Storage group mapping.** I mapped Tops, Dresses, Outerwear to Hanger; Bottoms, Accessories to Drawer; Shoes to Shoe Rack. The proposal names the groups but not the mapping. Confirm.
5. **Email verification.** Keep it (safer, matches the starter kit) or remove it (matches the spec's immediate landing on Closet)?
6. **Two-factor authentication.** Not in the proposal. Leave disabled?
7. **React/Inertia vs plain JS** (D1). Needs agreement with the team and instructor.
8. **Recognition provider.** Google Cloud Vision is named as an example. It needs a billing-enabled Google account. Acceptable?
9. **Starter piece artwork.** Who supplies the 10 images?
10. **Coverage target.** NFR-11 says 70% unit-test coverage, while our working rule favours end-to-end tests. Feature tests that exercise the real routes count toward coverage, so this is compatible, but confirm how the course measures it.
