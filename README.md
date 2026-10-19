# Veste

Veste uses Laravel Blade views, Fortify authentication, Tailwind CSS, and Vite.
Pages and shared components live in `resources/views`; browser interactions live
in `resources/js/app.js`.

## Local setup

Use the PHP and Node versions supported by `composer.json` and `package.json`.
Run `composer setup` for a new installation, then `composer dev` to start the
application and asset server. The default database is `database/database.sqlite`.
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

## Database transition

The local connection now uses Laravel's default SQLite configuration. The
existing SQLite file is retained. PostgreSQL has not been modified, and its
records have not been copied into SQLite. PostgreSQL connection settings are
retained as comments in the ignored local `.env` file. PostgreSQL users and
other records remain in that database; only records already in SQLite are
available through the new default connection. No reset, fresh migration, or
seeding is required for this transition.
