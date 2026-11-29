# Development Guide

This guide distinguishes conventions visible in the current code from recommendations for functionality that does not exist yet.

## Project structure

- `app/Console/Commands/` — Artisan commands, including `CreateSuperuser`.
- `app/Enums/` — application enums, including `RoleName`.
- `app/Http/Controllers/` — HTTP controllers, including `HomeController`, `DashboardController`, and the API `AuthController`.
- `app/Http/Middleware/` — request middleware, including `EnsureUserHasPermission`.
- `app/Http/Requests/` — API form requests, including registration and login validation.
- `app/Http/Resources/` — API resources, including the authentication user resource.
- `app/Models/` — Eloquent models; currently contains `User`.
- `app/Providers/` — application service providers.
- `bootstrap/` — application bootstrap, middleware aliases, and provider registration.
- `config/` — Laravel configuration, including the published Spatie permission configuration.
- `database/migrations/`, `database/factories/`, `database/seeders/` — schema, factories, and seed data, including the roles-and-permissions seeder.
- `resources/views/` — Blade views for the welcome, user home, dashboard, and authentication pages, with reusable app, dashboard, and authentication components; `resources/css/` and `resources/js/` contain the Vite assets, including the authentication form behavior.
- `routes/api.php`, `routes/web.php`, `routes/console.php` — API, web, and Artisan command routes.
- `tests/Feature/`, `tests/Unit/` — Pest feature and unit tests.
- `docs/` — project and API documentation; `docs/features/` holds substantial feature records.

## Established conventions

- The project uses Laravel's default directory layout and the Laravel Pint preset (`pint.json`).
- PHP dependencies and scripts are managed by Composer; frontend dependencies and scripts are managed by npm.
- Pest is the test framework. Feature tests extend the Laravel test case and are configured with `RefreshDatabase`.
- The `User` model uses model attributes for fillable and hidden fields, casts its password as hashed, and uses Sanctum's `HasApiTokens` and Spatie's `HasRoles` traits.
- The application service provider centralizes date, production password-default, destructive-command, and superuser gate behavior.
- Existing migrations use Laravel's anonymous migration classes and schema builder. The Spatie permission migration is published into `database/migrations/`.
- API authentication follows the existing pattern: a controller handles the action, a form request validates input and authorizes the request, an API resource controls user serialization, and `routes/api.php` applies `auth:sanctum` to protected endpoints.
- Authorization uses Spatie Laravel Permission. Assign permissions to roles, assign roles to users, and prefer `$user->can()` or policies for checks so the superuser gate bypass applies. See [Roles and permissions](AUTHORIZATION.md).
- The web dashboard is protected by the `dashboard` permission through the `permission_redirect` middleware. Home routing decisions use `User::canAccessDashboard()` and `User::homeRoute()` so the permission check is not duplicated.
- Web pages use plain Blade with Tailwind CSS and progressive-enhancement JavaScript; no Livewire component is used for the current static screens.

## Conventions for API work

These reflect the implemented API authentication feature and apply to future API work:

- Check the current routes and package versions before choosing framework APIs.
- API routes are registered in `routes/api.php` and therefore live under the `/api` prefix. No API version prefix is currently used; follow that convention unless a versioning decision is made.
- Use Eloquent API Resources when an endpoint returns model data, so internal fields cannot leak into responses.
- Keep validation, authorization, and HTTP response behavior explicit and cover them with feature tests.
- Document endpoint paths, validation, response shape, authentication, and error behavior in [API.md](API.md) after verifying the implementation.

## Models, migrations, and seeders

- Put Eloquent models in `app/Models/` and migrations in `database/migrations/`.
- Keep schema changes in migrations; do not rely on manual database changes for shared project state.
- Add or update factories and seeders when model setup needs repeatable test or development data.
- `RolesAndPermissionsSeeder` creates the `dashboard` permission and the `superuser`, `admin`, and `moderator` roles. `DatabaseSeeder` calls it and seeds demo users. Run `php artisan db:seed` in a fresh environment; the seeder is idempotent. Seeded accounts use known development passwords and are not production accounts.
- Review migration reversibility and data impact before applying schema changes.

## Middleware and errors

`bootstrap/app.php` registers the Spatie `permission`, `role`, and `role_or_permission` aliases plus the project's `permission_redirect` alias (`App\Http\Middleware\EnsureUserHasPermission`). That middleware checks a gate ability (so the superuser bypass applies) and either redirects web requests to the home route with a warning flash or returns a `403` JSON response. The `guest` redirect target is also configured there so authenticated users land on `route($user->homeRoute())`. Middleware changes should be made through Laravel's application bootstrap configuration and documented when they affect request behavior.

There is no custom application exception mapping. Bootstrap requests JSON exception rendering for `/api/*` or JSON-expected requests. Authentication endpoints return Laravel's default `message` and `errors` structure for validation failures, a JSON `message` for incorrect credentials, and the framework's `Unauthenticated.` message for missing or invalid tokens. Define and test any additional error contract when introducing API behavior.

## Testing

- Put HTTP/application behavior tests in `tests/Feature/`; unit tests belong in `tests/Unit/`.
- Feature tests use `RefreshDatabase` and the test configuration selects in-memory SQLite.
- `tests/Feature/ApiAuthenticationTest.php` covers API registration, login, logout, validation, token issuance, token revocation, and invalid-token responses.
- `tests/Feature/WebAuthenticationTest.php` covers session login, registration, logout, validation, and role-aware redirect destinations.
- `tests/Feature/HomeRoutingTest.php` covers guest, user-home, and dashboard routes plus role-based dashboard access.
- `tests/Feature/Seeders/RolesAndPermissionsSeederTest.php` covers dashboard permission seeding, role grants, and idempotency.
- `tests/Feature/Models/UserTest.php` covers role assignment, permission checks, and the superuser gate bypass.
- `tests/Feature/Console/Commands/CreateSuperuserTest.php` covers command arguments, interactive prompts, validation, duplicate handling, and permission synchronization.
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
php artisan db:seed
php artisan users:create-superuser
```

These commands are defined by Composer/package scripts or are standard Laravel Artisan commands in this project. They were inspected in configuration, not executed as part of this documentation task.

## Documentation maintenance

Documentation is part of feature work:

1. Before implementation, review relevant docs and create or update a feature record with intent, expected behavior, acceptance criteria, dependencies, and anticipated API/database changes.
2. During implementation, record significant decisions and deviations without presenting plans as completed functionality.
3. After implementation, verify the docs against source and tests; update the feature record and affected API, architecture, development, README, or changelog pages.
4. Keep documentation concise, avoid duplicating details, and do not claim tests passed unless they were run successfully.

See [the feature documentation guide](features/README.md) for the feature template.
