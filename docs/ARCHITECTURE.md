# Architecture

## Overview

The application is a small Laravel 13 starter project. Its current HTTP functionality is a Blade welcome page and Laravel's bootstrap health route. No exercise-domain feature, API module, or application service layer is implemented.

## Request and application flow

- `bootstrap/app.php` configures the `web` and `console` route files and registers the `/up` health route.
- `routes/web.php` maps `GET /` to the `welcome` view, named `home`.
- `routes/console.php` defines the `inspire` Artisan command.
- No custom middleware is registered in the application's middleware configuration.
- Exception handling requests JSON rendering for `/api/*` paths or requests Laravel recognizes as expecting JSON. No API-specific exception schema is implemented.

The welcome view is rendered by Blade. Vite is configured to build `resources/css/app.css` and `resources/js/app.js`; the CSS imports Tailwind CSS. There is no application JavaScript behavior in `resources/js/app.js`.

## Application components

| Area | Current responsibility |
| --- | --- |
| `app/Http/Controllers` | Contains only Laravel's empty base controller |
| `app/Models/User.php` | Laravel authenticatable user model; fillable fields are `name`, `email`, and `password`; password and remember token are hidden; password is hashed and email verification timestamp cast to datetime |
| `app/Providers/AppServiceProvider.php` | Uses immutable Carbon dates, prevents destructive database commands in production, and configures a stronger default password rule in production |
| `routes/` | Web and console routes only; there is no API routes file |
| `resources/views/` | Contains the starter welcome page |
| `resources/css/`, `resources/js/` | Vite frontend entry points; CSS uses Tailwind, JavaScript entry point is empty |

There are no application Form Requests, API Resources, policies, domain services, custom middleware, event listeners, or job classes in the current source tree.

## Authentication and authorization

`config/auth.php` defines a session-based `web` guard and an Eloquent provider using `App\Models\User`. This is configuration, not a complete authentication workflow: there are no login, registration, password-reset, API-token, or authorization routes implemented in the application.

## Data model

The initial migrations define:

- `users`: identity, unique email, optional email verification time, password, remember token, and timestamps.
- `password_reset_tokens`: email-keyed token records.
- `sessions`: session payloads with an optional indexed `user_id`; the migration does not declare a foreign-key constraint.
- `cache` and `cache_locks`: database cache storage.
- `jobs`, `job_batches`, and `failed_jobs`: database queue support.

The application has only the `User` model and no declared Eloquent relationships. No exercise-related tables or relationships exist.

## Queues and integrations

Laravel queue configuration includes supported drivers and the database queue tables, but no application job classes or asynchronous workflows are present. Cache, session, mail, filesystem, and third-party service settings are framework configuration; the codebase does not currently implement a domain integration using them.

## Important decisions visible in code

- The database connection defaults to SQLite, with `database/database.sqlite` as the fallback database path.
- Production default password validation requires at least 12 characters, mixed case, letters, numbers, symbols, and an uncompromised password. Outside production, this provider does not add a default rule.
- The application timezone is UTC.
- The CI workflow uses an in-memory SQLite database for tests.
