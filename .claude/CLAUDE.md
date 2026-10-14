# Veste — project context for Claude Code

Committed on purpose (force-added past `.gitignore`) so it travels to every machine.
Root `CLAUDE.md` is gitignored because Laravel Boost regenerates it — keep shared
project context HERE instead. Full write-up: `TADI_README.md` (branch `tadi`).

## What this is
Veste: a digital wardrobe / styling PWA. COMP 3520-02 (Software Engineering) Group 6 project,
TRU, Fall 2026, instructor Dr. Sukhchandan. Team: Akshana Leninrajah, Harmony Kuzipa,
Edilson Chi (repo owner), Tadiwanashe Munyanyi (Tadi), Thamalee Dasanayake.
Remote: https://github.com/Edilson-Chi/veste.git

Pages (from the proposal): Login/Sign Up, Closet (default after login), Mirror (outfit
canvas + Style Me), Add (photo → AI detect → cut out → review → save), Calendar (plan/log
outfits, weather, Google Calendar sync), Profile (stats, insights, highlights, grid),
Settings. Requirement IDs look like `FR001-CP001` (CP=Closet, MP=Mirror, AP=Add,
C=Calendar, PP=Profile, LS=Login/Sign up, SP=Settings) and `NFR-1..11`.

## Actual stack (differs from the proposal doc — trust the code)
- Laravel 13, PHP ^8.3 (CI uses 8.5), Fortify for auth
- Inertia.js 3 + React 19 + TypeScript, Tailwind 4, shadcn/ui (Radix) in `resources/js/components/ui` (generated — don't hand-edit)
- Vite 8 via `vite-plus` (`vp`), React Compiler, Laravel Wayfinder (typed routes generated into `resources/js/routes|actions`, gitignored)
- Pest 5 tests, Larastan, Pint; CI = `.github/workflows/tests.yml` running `composer setup && composer ci:check`
- DB target is PostgreSQL 16 (`.env.example` still says sqlite — fix pending)
- Planned: Google Cloud Vision (clothing detection), rembg sidecar (background removal, Python/Docker), OpenWeatherMap, Google Calendar API (OAuth 2.0), S3-compatible storage, DB queue for image jobs

## Conventions
- Pages live in `resources/js/pages/<area>/<name>.tsx`; render from controllers with `Inertia::render('<area>/<name>', [...])`
- Validation in Form Requests / `app/Concerns/*ValidationRules.php`; reuse the traits
- Every user-owned table has `user_id` with `cascadeOnDelete()`; enforce ownership with Policies / scoped queries — never trust client IDs (NFR-8/9)
- Mirror canvas positions stored as percentages (0–100)
- External services behind interfaces with fakes for tests; core Closet/Mirror must work if they're down (NFR-7)
- TS: single quotes, 4-space indent, lint runs with `denyWarnings` — run `npm run check:fix` before committing
- PHP: run `composer lint` (Pint) before committing
- Workflow: feature branches → PR → peer review → merge to `main`. Never commit directly to `main`.

## Commands
- `composer setup` · `composer dev` · `composer test` · `composer ci:check`
- `npm run check:fix` · `php artisan migrate:fresh --seed` · `php artisan test --filter=X`

## Environment gotchas
- TRU lab Windows machines: `git` not on PATH → `%LOCALAPPDATA%\Programs\Git\cmd\git.exe`; PHP/Composer/Node not installed there
- Shell on lab machines is Windows PowerShell 5.1 (no `&&`)

## Sprint plan (Agile/Scrum, Jira, bi-weekly)
1. Oct 1–15: auth, DB design, CI, Laravel setup, UI prototypes
2. Oct 16–29: Closet, Mirror, Add page (+ AI spike early)
3. Oct 30–Nov 13: Profile, Calendar, Weather, Google Calendar
4. Nov 14–28: Settings, testing, PWA, deployment, demo
