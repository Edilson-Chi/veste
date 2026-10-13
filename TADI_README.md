# Veste — Technical Infrastructure & Plan (Tadi's notes)

> COMP 3520-02 · Group 6 · Written 2026-10-13 against `main` @ `3c431fa`
> Purpose: describe what is **actually in the repo today**, where it differs from the
> proposal (Assignment 1, Oct 4), and a proposed plan for the remaining sprints.

---

## 1. TL;DR

- `main` is the **official Laravel React starter kit** (Laravel 13 + Inertia 3 + React 19 +
  TypeScript + Tailwind 4 + Fortify auth). Apart from a "Hello World" welcome page, **no
  Veste-specific code exists yet**.
- The stack **does not match the proposal** (proposal says Laravel 11 / PHP 8.2 / plain
  HTML + JS / Tailwind 3 / PHPUnit). We should either update the proposal wording or the
  code — I recommend **keeping the code** (React is a much better fit for the Mirror
  drag-and-drop canvas) and noting the change in the next deliverable.
- Auth is ~70% done for free (login, register, forgot/reset password, email verification,
  profile + password settings, delete account) but needs customising to meet
  `FR-LS001…011` (first/last name, stricter password rules, 15-minute lockout, redirect to
  Closet).
- **PostgreSQL is not wired in the shared config** — `.env.example` still says `sqlite`.
  The "database connected" commit only connected someone's local `.env` (which is
  gitignored).
- `welcome.tsx` currently has an unused import and double quotes, so **CI's
  `vp check` (lint with `denyWarnings`) will likely fail** on the next PR.
- Biggest technical risk: the **Add page AI pipeline** (Cloud Vision + rembg, which is
  Python). Spike it early in Sprint 2, not at the end.

---

## 2. What is in the repo today

### 2.1 Git

| Item | Value |
|---|---|
| Remote | `https://github.com/Edilson-Chi/veste.git` |
| Branches | `main` only (plus `tadi`, this branch) |
| History | `46233ba` "Fist commint, database connected" (starter kit import) → `3c431fa` "First welcome" (welcome page replaced with Hello World, original kept as `laravel_default.tsx`) |

### 2.2 Runtime stack (actual vs proposal)

| Layer | Proposal (§2.5) | **Actual in repo** | Notes |
|---|---|---|---|
| Language | PHP 8.2 | **PHP ^8.3** (CI runs **8.5**) | Laravel 13 needs ≥ 8.3 |
| Framework | Laravel 11 | **Laravel 13.17** | |
| Auth backend | — | **Laravel Fortify 1.37** | Headless auth: login, register, reset, verify |
| Frontend | HTML5 + JS (ES6) | **React 19 + TypeScript 5.7** via **Inertia.js 3** | Server-side routing, React pages, no separate API needed |
| Styling | Tailwind 3 | **Tailwind 4** (+ shadcn/ui on Radix primitives) | `components.json` = shadcn config |
| Build | Node 20, Vite | **Vite 8 via `vite-plus`** (`vp`), Node **22** in CI | React Compiler (babel) enabled |
| Typed routes | — | **Laravel Wayfinder** | Generates TS route helpers into `resources/js/routes` & `actions` (gitignored, generated on build) |
| DB | PostgreSQL 16 | **SQLite by default** (`.env.example`) | `config/database.php` has a `pgsql` connection ready |
| Session / cache / queue | — | `database` driver for all three | Queue on DB is fine for image jobs at our scale |
| File storage | Cloud object storage | `local` disk | S3 config keys exist in `.env.example` |
| Mail | — | `log` driver | Reset/verify emails go to `storage/logs/laravel.log` locally |
| Tests | PHPUnit + Postman | **Pest 5** (runs on PHPUnit) | 10 feature tests from the kit |
| Static analysis | — | **Larastan (PHPStan)**, **Pint** (PHP fmt), `vp check` (TS lint+fmt), `tsc` | |
| AI tooling | — | **Laravel Boost** (dev) | Generates `CLAUDE.md` / `.mcp.json` / `.claude` — that is why those are gitignored |
| CI | GitHub Actions | `.github/workflows/tests.yml` | Runs on push to `main` + all PRs |

### 2.3 Directory map (what matters)

```
app/
  Actions/Fortify/CreateNewUser.php     # registration logic  ← customise for first/last name
  Actions/Fortify/ResetUserPassword.php
  Concerns/PasswordValidationRules.php  # password rules      ← FR-LS004
  Concerns/ProfileValidationRules.php   # name/email rules    ← FR-LS002/003, FR-SP002
  Http/Controllers/Settings/            # ProfileController, SecurityController
  Http/Middleware/HandleInertiaRequests.php  # shared props (auth.user, app name)
  Models/User.php                       # only model; implements MustVerifyEmail
  Providers/AppServiceProvider.php      # Password::defaults(), CarbonImmutable
  Providers/FortifyServiceProvider.php  # maps Fortify views → Inertia pages, login rate limit
bootstrap/app.php                       # middleware + routing registration
config/fortify.php                      # features: registration, resetPasswords, emailVerification; home = /dashboard
database/migrations/                    # users, password_reset_tokens, sessions, cache, jobs
resources/js/
  app.tsx                               # Inertia bootstrap
  pages/                                # one file per Inertia page (auth/*, settings/*, dashboard, welcome)
  layouts/                              # app (sidebar/header), auth, settings
  components/ui/                        # shadcn components (don't hand-edit; regenerate)
  components/                           # app-level components (sidebar, header, nav…)
  hooks/ lib/ types/
routes/web.php                          # '/', 'dashboard'
routes/settings.php                     # settings/profile, settings/security, settings/password, settings/appearance
tests/Feature/                          # Pest tests: Auth/*, Settings/*, Dashboard
```

### 2.4 Request flow (how a page works)

```
Browser ──GET /closet──▶ routes/web.php ──▶ ClosetController@index
                                              │ queries Postgres (Eloquent)
                                              ▼
                                   Inertia::render('closet/index', [...props])
                                              │ first visit: full HTML (resources/views/app.blade.php)
                                              │ later visits: JSON props only (XHR)
                                              ▼
                       resources/js/pages/closet/index.tsx (React) renders with props
```

Forms use Inertia's `<Form>` / `useForm` and post back to Laravel routes; validation errors
come back as props automatically. **No separate REST API is needed** for page data. A few
JSON endpoints (Style Me, weather, scan status polling) can live under `routes/web.php`
with `->expectsJson()` responses — `bootstrap/app.php` already renders JSON errors for
those.

### 2.5 Auth today vs requirements

| Req | Requirement | Status today | Work needed |
|---|---|---|---|
| FR-LS001 | First name, last name, email, password, confirm, accept Terms | Single `name` field, no Terms | Migration: `first_name`, `last_name` (+ `username`); add `terms` checkbox (`accepted` rule) |
| FR-LS002 | Names letters only | `required|string|max:255` | Add regex `/^[\pL\s'\-]+$/u` |
| FR-LS003 | Valid, unique email | ✅ done | — |
| FR-LS004 | ≥8 chars, number, upper, lower, special + live checklist | Dev: Laravel default (min 8 only). Prod: min **12** + uncompromised | Set `Password::min(8)->mixedCase()->numbers()->symbols()` in **all** envs; build checklist component |
| FR-LS005 | Confirm matches | ✅ `confirmed` rule | — |
| FR-LS006 | Generic "Incorrect email or password" | ✅ Fortify default is generic | Optionally customise text |
| FR-LS007 | Show/hide password | ✅ `components/password-input.tsx` has an eye toggle | Restyle to "SHOW" text per mockup |
| FR-LS008 | Keep me logged in | ✅ `remember` checkbox exists | — |
| FR-LS009 | Reset link by email | ✅ (mail = log locally) | Configure a real mailer for demo (Mailtrap / Resend / Gmail SMTP) |
| FR-LS010 | Lock 15 min after 5 consecutive fails | ❌ Current limiter: 5/minute per email+IP | Custom `RateLimiter::for('login')` with `Limit::perMinutes(15, 5)` or a `failed_logins`/`locked_until` column |
| FR-LS011 | Redirect to Closet | ❌ `home` = `/dashboard` | Set `fortify.home` → `/closet` |
| NFR-8 | Session expires after 30 min idle | ❌ 120 min | `SESSION_LIFETIME=30` |
| — | Email verification | Enabled (routes need `verified`) | **Decide**: keep (needs real mail for demo) or disable for MVP |

Already provided by the kit and reusable for the Settings page: profile edit
(name/email), change password (with current-password check), delete account, appearance
(light/dark). 2FA scaffolding exists in `SecurityController` but the Fortify feature is
**not enabled** — leave it off.

---

## 3. Gaps & issues to fix now

1. **CI will probably fail.** `resources/js/pages/welcome.tsx` imports `Head` but doesn't
   use it, and uses double quotes (formatter expects single). `vp check` runs with
   `denyWarnings: true`. Fix: remove import, run `npm run check:fix`.
2. **Postgres isn't shared.** Update `.env.example` to:
   ```
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=veste
   DB_USERNAME=postgres
   DB_PASSWORD=
   ```
   and add a Postgres service to CI (currently CI runs on SQLite — fine for speed, but we
   should run at least once against Postgres because of JSON/ILIKE differences).
3. **Version mismatch with the proposal** (see §2.2). Either update the proposal doc or
   note it in the next deliverable. Laravel 13 / PHP 8.3+ / React+TS / Tailwind 4 / Pest.
4. **Coverage not measured.** NFR-11 says 70% backend coverage, CI has `coverage: none`.
   Switch to `coverage: pcov` and run `php artisan test --coverage --min=70` (turn on the
   threshold once we have real code).
5. **CI only on `main` + PRs.** Personal branches won't run CI until a PR is opened —
   that's fine, just open PRs early (draft PRs).
6. **`APP_NAME=Laravel`** → change to `Veste` in `.env.example`.
7. **Branding**: replace the starter-kit sidebar layout with the Veste bottom nav
   (Closet · Mirror · + · Calendar · Profile) and the beige editorial theme from the mockups.
8. **No PWA yet**: needs `manifest.webmanifest`, icons, and a service worker (e.g.
   `vite-plugin-pwa`). Low effort, do it in Sprint 4.
9. Proposal doc nits for the next submission: §2.3 says "four roles" but lists one;
   Profile shows "likes/shares" but no social/like feature is specified anywhere; Settings
   page appears in Sprint 4 with copy-pasted tasks ("see the saved outfits").

---

## 4. Proposed target architecture

```
                    ┌──────────────────────────── Browser (PWA) ────────────────────────────┐
                    │ React 19 + Inertia pages · Tailwind 4 · Mirror canvas (pointer events) │
                    └───────────────▲───────────────────────────────┬───────────────────────┘
                                    │ Inertia props / JSON           │ multipart upload
                    ┌───────────────┴───────────────────────────────▼───────────────────────┐
                    │                  Laravel 13 (Nginx + PHP-FPM)                          │
                    │ Controllers · Policies (owner-only) · Form Requests · Fortify auth    │
                    │ Services: StyleMe, Weather, GoogleCalendar, ClothingRecognition       │
                    └──┬───────────────┬───────────────────┬──────────────────────┬─────────┘
                       │               │                   │ dispatch job          │ HTTP
               ┌───────▼──────┐ ┌──────▼───────┐  ┌────────▼─────────┐   ┌─────────▼─────────┐
               │ PostgreSQL 16│ │ Object store │  │ Queue worker     │   │ External APIs     │
               │ (data, jobs, │ │ (S3 / R2 /   │  │ ProcessScanJob   │   │ OpenWeatherMap    │
               │  sessions)   │ │  local disk) │  │  ├─ Cloud Vision │   │ Google Calendar   │
               └──────────────┘ └──────────────┘  │  └─ rembg (HTTP) │   │ (OAuth 2.0)       │
                                                  └──────────────────┘   └───────────────────┘
```

### 4.1 Key decisions

- **Ownership enforcement (NFR-8/9):** every model has `user_id`; use Laravel Policies +
  route model binding scoped to the user (`$request->user()->clothingItems()->findOrFail()`).
  Never trust IDs from the client (Mirror save sends item IDs → validate each belongs to user).
- **Image recognition runs in a queued job (NFR-10).** Upload returns immediately with a
  `scan_id`; the Add page polls `GET /scans/{id}` (or uses Inertia polling) and shows a
  progress indicator (NFR-3). Run `php artisan queue:work` in production.
- **rembg is Python.** Run it as a tiny sidecar: `docker run -p 7000:7000 danielgatis/rembg s`
  and call its HTTP API from the job. Locally, anyone without Docker can skip background
  removal (feature flag `VESTE_REMBG_URL` empty → keep the crop as-is).
- **Recognition provider behind an interface** (`ClothingRecognizer`) so we can swap
  Google Cloud Vision (object localization + label + dominant colour) for a fake in tests
  and for another provider if Vision quality/cost is poor. A `FakeClothingRecognizer`
  returning fixed boxes lets the whole Add flow be built and tested before the AI works.
- **Colour matching (Style Me)** is pure PHP: store `colour_hex` + a named `colour_family`
  per item, use a small rules table (neutrals go with everything; complementary/analogous
  hue ranges). Easy to unit-test — good for the 70% coverage target.
- **Mirror canvas** is client-only state; positions saved as **percentages** (0–100) per
  the proposal. Use pointer events (covers touch + mouse, FR-MP009).
- **Weather** cached per (lat, lon, date) for ~30 min (`Cache::remember`).
- **Google tokens** stored encrypted (`encrypted` cast). Core Closet/Mirror must work if
  Google/Weather/Vision are down (NFR-7) → wrap calls, catch, show friendly message.

### 4.2 Proposed data model (PostgreSQL)

```
users                 (+) first_name, last_name, username UNIQUE, bio, avatar_path,
                          is_private bool, settings jsonb, locked_until timestamp NULL
clothing_items         id, user_id FK, name, colour_name, colour_hex, colour_family,
                          category enum(tops,bottoms,dresses,outerwear,shoes,accessories),
                          zone enum(hanger,drawer,shoe_rack), image_path, is_starter bool,
                          wear_count int, timestamps            INDEX(user_id, category)
scans                  id, user_id, original_path, status enum(pending,processing,done,failed),
                          detections jsonb, error text, timestamps
outfits                id, user_id, name, is_favourite, thumbnail_path, timestamps
                          UNIQUE(user_id, name)
outfit_items           id, outfit_id FK cascade, clothing_item_id FK cascade,
                          x, y, width, height (decimal %), z_index
calendar_entries       id, user_id, date, outfit_id, name, kind enum(planned,logged)
                          UNIQUE(user_id, date)                 ← FR-C005 one per day
events                 id, user_id, title, starts_at, location, lat, lon, outfit_id NULL,
                          google_event_id NULL, timestamps
google_accounts        id, user_id UNIQUE, access_token (encrypted), refresh_token (encrypted),
                          expires_at
highlights             id, user_id, title, category, cover_item_id   (Profile "stories")
```

All child tables use `foreignId('user_id')->constrained()->cascadeOnDelete()` so deleting
an account removes everything (FR-SP009, NFR-9); delete the files from storage in a
`User::deleting` observer.

**Search (NFR-2, 10k items < 1s):** `ILIKE` on name/colour/category with the composite
index is enough at that size; add a `pg_trgm` GIN index on `name` if needed.

### 4.3 Proposed routes / pages

| Route | Controller | Inertia page | FRs |
|---|---|---|---|
| `GET /closet` | `ClosetController@index` (`?category=&q=`) | `closet/index` | CP001–008 |
| `GET /mirror` | `MirrorController@index` (`?item=` preload) | `mirror/index` | MP001–009 |
| `POST /outfits` · `DELETE /outfits/{outfit}` | `OutfitController` | — | MP006–007 |
| `POST /style-me` (JSON) | `StyleMeController` | — | MP004 |
| `GET /add` | `ScanController@create` | `add/index` | AP001–002 |
| `POST /scans` · `GET /scans/{scan}` | `ScanController` | `add/review` | AP003–009, 012 |
| `POST /clothing-items` (bulk) | `ClothingItemController@store` | — | AP010–011 |
| `GET /calendar?month=` | `CalendarController@index` | `calendar/index` | C001–003 |
| `PUT /calendar/{date}` · `DELETE` | `CalendarEntryController` | — | C004–006 |
| `GET /weather?date=&lat=&lon=` (JSON) | `WeatherController` | — | C007 |
| `GET /google/redirect` · `/google/callback` | `GoogleCalendarController` | — | C008, SP007 |
| `POST/PUT/DELETE /events` | `EventController` | — | C009–010 |
| `GET /profile` · `GET /u/{username}` | `ProfileController` | `profile/show` | PP001–009 |
| `GET /settings` (existing, extend) | `Settings\*` | `settings/*` | SP001–011 |

Bottom nav replaces the sidebar: Closet · Mirror · **+** (Add) · Calendar · Profile.

---

## 5. Proposed plan

Today is **Oct 13**; Sprint 1 (Oct 1–15) ends in 2 days. Sprint 2 is planned to jump from
15% → 55% which is a lot — I suggest moving Settings forward (most of it already exists)
and pulling the AI spike to the start of Sprint 2.

### Sprint 1 — finish by Oct 15 (foundation)
- [ ] Fix CI (welcome.tsx lint) and confirm green on a PR
- [ ] `.env.example` → `pgsql`, `APP_NAME=Veste`, `SESSION_LIFETIME=30`; everyone runs
      Postgres locally (or Docker: `docker run -e POSTGRES_PASSWORD=postgres -p 5432:5432 postgres:16`)
- [ ] Agree branch workflow: `feature/<page>-<thing>` → PR → 1 review → merge to `main`
- [ ] Database design: write all migrations from §4.2 + factories + seeder with the
      10 starter pieces (images in `storage/app/public/starter`)
- [ ] Auth customisation (§2.5 table): first/last name, password rules, terms, lockout,
      redirect to `/closet`, decide on email verification
- [ ] Veste theme tokens in `resources/css/app.css` + bottom-nav app layout

### Sprint 2 — Oct 16–29 (core wardrobe loop)
- [ ] **Day 1–3 spike:** Google Cloud Vision object localization on 5 real photos + rembg
      container. Decide go/no-go; fallback = manual crop box only (FR-AP009 already covers it)
- [ ] Closet page: grid, category chips, search, empty states, count (CP001–008)
- [ ] Add page with `FakeClothingRecognizer` first: upload/camera, validation (JPG/PNG ≤10MB),
      review list, manual box, bulk save → then swap in the real recognizer job
- [ ] Mirror page: canvas (pointer events), tray, tap-to-place, move/resize/remove, z-order,
      save/load/delete outfits (MP001–009 minus Style Me)
- [ ] Policies + feature tests for ownership on every controller

### Sprint 3 — Oct 30–Nov 13 (planning + profile)
- [ ] Style Me colour-matching service + unit tests (MP004)
- [ ] Calendar: month grid, plan/log, one-per-day, recent logs (C001–006)
- [ ] Weather service + cache (C007)
- [ ] Google OAuth + Calendar read/write/update/delete (C008–010) — needs a Google Cloud
      project with test users added (app stays in "testing" mode)
- [ ] Profile page: stats, insights (most worn colour/category from `calendar_entries`),
      grid, favourites, highlights, share link (PP001–009)

### Sprint 4 — Nov 14–28 (polish, NFRs, deploy)
- [ ] Settings extensions: username, toggles saved instantly with "Saved" toast, privacy,
      Google connect toggle, DELETE confirmation (SP001–011)
- [ ] PWA manifest + service worker + icons
- [ ] Accessibility pass (contrast 4.5:1, alt text, keyboard nav) — Lighthouse in CI optional
- [ ] Coverage ≥ 70% gate in CI, Postgres service in CI
- [ ] Deploy: e.g. Laravel Cloud / Render / Railway / a VPS with Nginx + PHP-FPM + Postgres
      + queue worker + rembg container; S3-compatible storage (Cloudflare R2 free tier)
- [ ] Demo script + seeded demo account

### Suggested ownership (5 people, adjust as a team)
| Area | Owner |
|---|---|
| Auth + Settings + CI/deploy | ? |
| Closet + Add page UI | ? |
| Add page AI pipeline (Vision, rembg, job) | ? |
| Mirror canvas + Style Me | ? |
| Calendar + Weather + Google + Profile | ? |

---

## 6. Local setup (current state)

Requirements: PHP ≥ 8.3 (with `pdo_pgsql`, `gd`/`imagick`), Composer 2, Node 22, PostgreSQL 16, Git.

```bash
git clone https://github.com/Edilson-Chi/veste.git && cd veste
cp .env.example .env            # then set DB_* for Postgres
composer setup                  # composer install, key:generate, migrate, npm install, build
composer dev                    # runs server + vite + queue + logs together
```

Useful commands:

| Command | What it does |
|---|---|
| `composer test` | Pint check + PHPStan + Pest |
| `composer ci:check` | Everything CI runs (TS lint, `tsc`, PHP tests) |
| `npm run check:fix` | Auto-fix TS lint + formatting |
| `composer lint` | Auto-format PHP with Pint |
| `php artisan migrate:fresh --seed` | Rebuild DB with seed data |
| `php artisan test --filter=Closet` | Run a subset of tests |

> Windows note: on the lab machines `git` is not on PATH — it lives at
> `%LOCALAPPDATA%\Programs\Git\cmd\git.exe`. PHP/Composer/Node are also not installed
> there; use Laravel Herd (herd.laravel.com) on personal machines — it ships PHP + Composer + Node.
