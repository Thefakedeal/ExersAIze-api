# Development Guide

This guide distinguishes conventions visible in the current code from recommendations for functionality that does not exist yet.

## Project structure

- `app/Http/Controllers/` — HTTP controllers; currently only the empty base controller exists.
- `app/Models/` — Eloquent models; currently contains `User`.
- `app/Providers/` — application service providers.
- `bootstrap/` — application bootstrap and provider registration.
- `config/` — Laravel configuration.
- `database/migrations/`, `database/factories/`, `database/seeders/` — schema, factories, and seed data.
- `resources/views/`, `resources/css/`, `resources/js/` — Blade view and Vite assets.
- `routes/web.php`, `routes/console.php` — web and Artisan command routes; there is no API route file.
- `tests/Feature/`, `tests/Unit/` — Pest feature and unit tests.
- `docs/` — project and API documentation; `docs/features/` holds substantial feature records.

## Established conventions

- The project uses Laravel's default directory layout and the Laravel Pint preset (`pint.json`).
- PHP dependencies and scripts are managed by Composer; frontend dependencies and scripts are managed by npm.
- Pest is the test framework. Feature tests extend the Laravel test case and are configured with `RefreshDatabase`.
- The `User` model uses model attributes for fillable and hidden fields and casts its password as hashed.
- The application service provider centralizes date, production password-default, and destructive-command behavior.
- Existing migrations use Laravel's anonymous migration classes and schema builder.

The application is still a starter: it has no application controller patterns, request validation patterns, API response patterns, or authorization policies established by implemented features.

## Recommended conventions for new API work

These are project-level guidance for future implementation, not descriptions of existing code:

- Check the current routes and package versions before choosing framework APIs.
- Follow existing application patterns when they appear. For new API work, the repository's agent guidance recommends API versioning and Eloquent API Resources unless existing routes establish a different convention.
- Keep validation, authorization, and HTTP response behavior explicit and cover them with feature tests.
- Document endpoint paths, validation, response shape, authentication, and error behavior in [API.md](API.md) after verifying the implementation.

There are currently no Form Requests, API Resources, custom middleware, endpoint authorization rules, or API validation rules to copy.

## Models, migrations, and seeders

- Put Eloquent models in `app/Models/` and migrations in `database/migrations/`.
- Keep schema changes in migrations; do not rely on manual database changes for shared project state.
- Add or update factories and seeders when model setup needs repeatable test or development data.
- `DatabaseSeeder` currently creates one starter user. Do not treat this as a production account or change its behavior without a feature requirement.
- Review migration reversibility and data impact before applying schema changes.

## Middleware and errors

No custom middleware is registered in `bootstrap/app.php`. Middleware changes should be made through Laravel's application bootstrap configuration and documented when they affect request behavior.

There is no application-specific exception mapping or API error envelope. Bootstrap requests JSON exception rendering for `/api/*` or JSON-expected requests. Define and test any additional error contract when introducing API behavior.

## Testing

- Put HTTP/application behavior tests in `tests/Feature/`; unit tests belong in `tests/Unit/`.
- Feature tests use `RefreshDatabase` and the test configuration selects in-memory SQLite.
- Existing tests are starter smoke/example tests; they do not establish broad domain coverage.
- Use `php artisan test` for the test suite or `composer test` for the configured formatting, static-analysis, and test checks.
- The CI workflow runs `composer ci:check` on pushes to `main` and pull requests. It installs PHP 8.5, Composer 2, and Node 22 before setup and CI checks.

## Dependencies and useful commands

Add PHP dependencies through Composer and JavaScript dependencies through npm, and commit the corresponding lockfile changes when dependencies change. Do not add packages without a requirement.

```sh
composer setup
composer dev
composer test
composer ci:check
npm run dev
npm run build
php artisan route:list
php artisan migrate
php artisan migrate:status
```

These commands are defined by Composer/package scripts or are standard Laravel Artisan commands in this project. They were inspected in configuration, not executed as part of this documentation task.

## Documentation maintenance

Documentation is part of feature work:

1. Before implementation, review relevant docs and create or update a feature record with intent, expected behavior, acceptance criteria, dependencies, and anticipated API/database changes.
2. During implementation, record significant decisions and deviations without presenting plans as completed functionality.
3. After implementation, verify the docs against source and tests; update the feature record and affected API, architecture, development, README, or changelog pages.
4. Keep documentation concise, avoid duplicating details, and do not claim tests passed unless they were run successfully.

See [the feature documentation guide](features/README.md) for the feature template.
