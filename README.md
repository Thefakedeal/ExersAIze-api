# Exersaize API

This Laravel application serves a public welcome screen, a personalized home screen for signed-in users, and a permission-gated dashboard, alongside responsive web login and registration pages. It now includes a reusable Exercise Management catalog: an authenticated read-only exercise API for mobile clients and a Livewire 4 dashboard CRUD for authorized users. Web authentication uses Laravel's session guard, while mobile clients use token-based API authentication backed by Laravel Sanctum. Role-based access control is backed by Spatie Laravel Permission, with the `dashboard` permission controlling dashboard access and granular `exercises.*` permissions controlling exercise management.

## Technology

Versions below are taken from the committed lockfiles:

- PHP `^8.3` (CI runs PHP 8.5)
- Laravel Framework `13.44.1`
- Spatie Laravel Permission `8.5.1`
- Livewire `4.4.10` and Livewire Blaze `1.0.21`
- Pest `5.3.7`
- Node.js 22 in CI
- Vite Plus `1.4.0` (provides the `vite` package alias), Laravel Vite Plugin `3.2.1`, and Tailwind CSS `4.3.5`
- SQLite by default; Laravel also has MySQL, MariaDB, PostgreSQL, and SQL Server connections configured

## Requirements

- PHP 8.3 or newer within the `^8.3` constraint, with the PHP extensions required by Laravel and the selected database driver
- Composer 2
- Node.js and npm (CI uses Node.js 22)

## Installation and setup

From the repository root, run:

```sh
composer setup
```

The Composer `setup` script installs PHP dependencies, creates `.env` from `.env.example` if needed, generates the application key, runs migrations, installs JavaScript dependencies, and builds frontend assets. Review `.env` and configure the database before setup if you do not want to use the default SQLite connection.

The default database connection is SQLite, using `database/database.sqlite` unless `DB_DATABASE` is set. To use another configured driver, set `DB_CONNECTION` and the relevant `DB_*` settings in `.env`. Do not commit `.env` or publish secret values.

To run database migrations after setup or after changing them:

```sh
php artisan migrate
```

Then seed the roles, permissions, and demo accounts:

```sh
php artisan db:seed
```

The seeder is idempotent. It creates the `dashboard` permission, the `superuser`, `admin`, and `moderator` roles, and demo users (`superadmin@example.com` and `test@example.com`, both with the development password `password`). Only the seeded superuser has dashboard access until a role is assigned to another account.

## Run the application

The repository defines a Composer development script:

```sh
composer dev
```

For frontend asset development or a production build, the package scripts are:

```sh
npm run dev
npm run build
```

## Tests and checks

Run the project test script:

```sh
composer test
```

It clears configuration, checks formatting with Pint, runs PHPStan, and runs the Laravel test suite. The CI workflow calls:

```sh
composer ci:check
```

The tests use Pest. Feature tests are configured to use `RefreshDatabase` and an in-memory SQLite database.

## Useful commands

```sh
php artisan serve
php artisan route:list
php artisan migrate:status
php artisan db:seed
php artisan test
php artisan users:create-superuser
```

## Documentation

- [API reference](docs/API.md) — API endpoints, authentication, request parameters, and response examples
- [Roles and permissions](docs/AUTHORIZATION.md) — RBAC, superuser behavior, and the CLI command
- [Architecture](docs/ARCHITECTURE.md) — application structure and data model
- [Development guide](docs/DEVELOPMENT.md) — current conventions and workflow
- [Changelog](docs/CHANGELOG.md) — meaningful project changes
- [Feature documentation](docs/features/README.md) — feature records, template, and maintenance lifecycle
- [Web authentication pages](docs/features/web-authentication-pages.md) — login, registration, and home-page logout
- [Role-based home routing](docs/features/role-based-home-routing.md) — welcome, user home, and permission-gated dashboard access
