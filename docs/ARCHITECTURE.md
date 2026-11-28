# Architecture

## Overview

The application is a small Laravel 13 starter project. Its current HTTP functionality is a Blade welcome page, token-based authentication endpoints for mobile clients, and Laravel's bootstrap health route. No exercise-domain feature or application service layer is implemented.

## Request and application flow

- `bootstrap/app.php` configures the `web`, `api`, and `console` route files and registers the `/up` health route. The `api` route file is loaded under the `/api` prefix.
- `routes/web.php` maps `GET /` to the `welcome` view, named `home`.
- `routes/api.php` maps registration and login endpoints, plus logout and current-user endpoints protected by `auth:sanctum`.
- `routes/console.php` defines the `inspire` Artisan command.
- No custom middleware is registered in the application's middleware configuration.
- Exception handling requests JSON rendering for `/api/*` paths or requests Laravel recognizes as expecting JSON. Validation errors use Laravel's default JSON error structure; authentication failures return a JSON `message`.

The welcome view is rendered by Blade. Vite is configured to build `resources/css/app.css` and `resources/js/app.js`; the CSS imports Tailwind CSS. There is no application JavaScript behavior in `resources/js/app.js`.

## Application components

| Area | Current responsibility |
| --- | --- |
| `app/Http/Controllers` | Laravel's base controller and `AuthController`, which handles registration, login, and logout |
| `app/Http/Requests` | `RegisterRequest` and `LoginRequest` define API request validation and authorization |
| `app/Http/Resources` | `UserResource` limits serialized users to `id`, `name`, and `email` for authentication responses |
| `app/Models/User.php` | Laravel authenticatable user model using Sanctum's `HasApiTokens`; fillable fields are `name`, `email`, and `password`; password and remember token are hidden; password is hashed and email verification timestamp cast to datetime |
| `app/Providers/AppServiceProvider.php` | Uses immutable Carbon dates, prevents destructive database commands in production, and configures a stronger default password rule in production |
| `routes/` | Web, API, and console routes |
| `resources/views/` | Contains the starter welcome page |
| `resources/css/`, `resources/js/` | Vite frontend entry points; CSS uses Tailwind, JavaScript entry point is empty |

There are no policies, domain services, custom middleware, event listeners, or job classes in the current source tree.

## Authentication and authorization

`config/auth.php` defines a session-based `web` guard and an Eloquent provider using `App\Models\User`. The application's API uses Sanctum personal access tokens instead of session authentication:

- `App\Models\User` uses `Laravel\Sanctum\HasApiTokens`, allowing the controller to issue tokens with `createToken`.
- `config/sanctum.php` sets `stateful` to an empty array and `guard` to an empty array, so API requests authenticate with bearer tokens only and do not fall back to the session-based web guard or SPA cookie authentication.
- Registration and login return a plain-text token. Tokens are stored hashed in `personal_access_tokens`.
- Logout deletes the token used for the current request and leaves other device tokens valid.
- There are no authorization policies or role checks; authenticated routes require only a valid token.

## Data model

The initial migrations define:

- `users`: identity, unique email, optional email verification time, password, remember token, and timestamps.
- `password_reset_tokens`: email-keyed token records.
- `sessions`: session payloads with an optional indexed `user_id`; the migration does not declare a foreign-key constraint.
- `personal_access_tokens`: Sanctum API token records, including the polymorphic tokenable user, hashed token, abilities, usage timestamps, and optional expiration.
- `cache` and `cache_locks`: database cache storage.
- `jobs`, `job_batches`, and `failed_jobs`: database queue support.

The application has only the `User` model. Its only declared relationships come from Sanctum's `HasApiTokens` trait (`tokens`). No exercise-related tables or relationships exist.

## Queues and integrations

Laravel queue configuration includes supported drivers and the database queue tables, but no application job classes or asynchronous workflows are present. Cache, session, mail, filesystem, and third-party service settings are framework configuration; the codebase does not currently implement a domain integration using them.

## Important decisions visible in code

- The database connection defaults to SQLite, with `database/database.sqlite` as the fallback database path.
- Production default password validation requires at least 12 characters, mixed case, letters, numbers, symbols, and an uncompromised password. Outside production, the default password rule is a minimum of 8 characters.
- API authentication is intentionally token-only: Sanctum stateful domains and session guard fallback are disabled.
- Password hashing relies on the `User` model's `hashed` cast; controllers accept the validated plain-text password only during creation.
- The application timezone is UTC.
- The CI workflow uses an in-memory SQLite database for tests.
