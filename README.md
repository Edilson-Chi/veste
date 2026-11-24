# Veste

Veste uses Laravel Blade views, Fortify authentication, Alpine.js, Tailwind CSS, and Vite.
The landing page is login, registration lives at `/signup`, and signed-in users
continue to `/closet`.
Pages and shared components live in `resources/views`; browser interactions live
in `resources/js/app.js`.

## Authentication

Fortify provides login, registration, logout, password reset, and verification
routes and controllers. `FortifyServiceProvider` connects those endpoints to
the Blade views and registration/reset actions. The home route uses Fortify's
login controller; `/signup` is a Blade view, and `/register` redirects there.
Settings routes use Laravel middleware and form requests.

The app extends Fortify responses only to add welcome toasts. Custom rules
remain for usernames, accepted terms, password strength, the 15-minute login
lockout, remember-cookie duration, and optional email verification.

## Frontend tooling

Pages render on the server with Blade. Alpine.js handles form interactions;
there is no React, Inertia, or TypeScript frontend. Vite builds Tailwind CSS
and JavaScript using `package.json` and `package-lock.json`. The ignored
`node_modules` directory contains those build dependencies, just as `vendor`
contains Composer dependencies. Node is used for asset builds and the local
Vite server; Laravel serves the application through PHP.

The signed-in Closet page displays saved clothing pieces with category filters
and search. New closets show a clearly labeled sample edit until pieces are
added.

## Local setup

Use the PHP and Node versions supported by `composer.json` and `package.json`.
Run `composer setup` for a new installation, then `composer dev` to start the
application and asset server. SQLite installations use `database/database.sqlite`.
Setup creates this file only when absent and runs pending migrations.

For an existing installation, run `composer install`, `npm install`, and
`npm run build`. Keep the existing `.env` application key and database files.
Use `php artisan migrate --database=sqlite` only if pending migrations exist.

## Verification

- `composer test` runs formatting checks, PHPStan, and the test suite.
- `npm run check` checks JavaScript syntax.
- `npm run build` builds production assets.
- `php artisan view:cache` checks Blade compilation.

Tests use an in-memory SQLite database, separate from local application data.

## Database configuration

The database connection is controlled by `.env`. The example environment uses
PostgreSQL; Laravel's fallback connection is SQLite. Keep the existing database
settings and application key when updating an installation. Tests use in-memory
SQLite and do not require changing the application database.
