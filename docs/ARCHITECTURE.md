# Architecture

## Overview

The application is a small Laravel 13 project. Its HTTP functionality includes a public welcome screen, a personalized user home, a permission-gated dashboard, responsive web login and registration pages, token-based authentication endpoints for mobile clients, public read-only exercise and routine APIs, and Livewire-based exercise and routine management CRUD. Role-based access control is provided by Spatie Laravel Permission.

## Request and application flow

- `bootstrap/app.php` configures the `web`, `api`, and `console` route files and registers the `/up` health route. The `api` route file is loaded under the `/api` prefix.
- `routes/web.php` maps `GET /` to `HomeController`, named `home`, which renders the public welcome view for guests, redirects users with dashboard access to `/dashboard`, and renders the user home otherwise. It maps `GET /dashboard` to `DashboardController` behind the `auth` and `permission_redirect:dashboard` middleware, and maps `GET /login` and `GET /register` to the authentication views. `POST /login`, `POST /register`, and `POST /logout` are handled by `WebAuthController` using Laravel's session guard. It also maps the exercise and routine CRUD pages, each behind `auth` and a `permission_redirect` middleware for its action.
- `routes/api.php` maps registration and login endpoints, public read-only exercise and routine endpoints, plus logout and current-user endpoints protected by `auth:sanctum`. The routine API only exposes `GET /api/routines` and `GET /api/routines/{routine}`; it has no API create, update, or delete routes.
- `routes/console.php` defines the `inspire` Artisan command. `app/Console/Commands/CreateSuperuser.php` defines the `users:create-superuser` command.
- The application registers the Spatie `permission`, `role`, and `role_or_permission` middleware aliases in `bootstrap/app.php`, plus the project's `permission_redirect` alias for `App\Http\Middleware\EnsureUserHasPermission`. Authenticated visitors of the login and registration pages are redirected to `route($user->homeRoute())` through the configured `redirectUsersTo` callback.
- Exception handling requests JSON rendering for `/api/*` paths or requests Laravel recognizes as expecting JSON. Validation errors use Laravel's default JSON error structure; authentication failures return a JSON `message`.

The welcome and authentication views are rendered by Blade. Vite is configured to build `resources/css/app.css` and `resources/js/app.js`; the CSS imports Tailwind CSS and defines the shared color tokens. `resources/js/app.js` initializes progressive enhancements for the authentication pages. `resources/js/auth/forms.js` owns password visibility toggles and the forgot-password placeholder note; form submission and validation are handled server-side.

## Application components

| Area | Current responsibility |
| --- | --- |
| `app/Http/Controllers` | Laravel's base controller, `HomeController` for guest and authenticated home routing, `DashboardController` for the permission-gated dashboard, `AuthController` for Sanctum token-based API authentication, `WebAuthController` for session-based web authentication, `ExerciseApiController` and `RoutineApiController` for public read-only API endpoints, `ExerciseController` for rendering exercise CRUD pages, and `RoutineController` for rendering routine CRUD pages |
| `app/Http/Middleware` | `EnsureUserHasPermission` redirects web requests or returns 403 for JSON requests when the authenticated user lacks a required gate ability |
| `database/seeders` | `RolesAndPermissionsSeeder` creates permissions and assigns them to roles; `DatabaseSeeder` seeds permissions, demo users, sample exercises, and sample routines |
| `app/Http/Requests` | `RegisterRequest` and `LoginRequest` define validation for API requests; `StoreRoutineRequest` and `UpdateRoutineRequest` contain routine write validation but are not connected to API routes |
| `app/Http/Resources` | `UserResource` limits serialized users to `id`, `name`, and `email`; `ExerciseResource` serializes exercise catalog data; `RoutineResource` serializes routines and includes exercises only when they are loaded |
| `app/Console/Commands` | `CreateSuperuser` creates and maintains the CLI-created superuser account and role |
| `app/Enums` | `RoleName` defines role identifiers; `ExerciseType`, `ExerciseCategory`, and `ExerciseTrackOption` define the exercise vocabulary |
| `app/Models/User.php` | Laravel authenticatable user model using Sanctum's `HasApiTokens` and Spatie's `HasRoles`; fillable fields are `name`, `email`, and `password`; password and remember token are hidden; password is hashed and email verification timestamp cast to datetime |
| `app/Models/Exercise.php` | Exercise catalog model; casts `exercise_type` to enum and `categories`/`track_options` to arrays; exposes a `routines()` belongs-to-many relation |
| `app/Models/Routine.php` | Routine model with fillable `name` and `description`; exposes an `exercises()` belongs-to-many relation |
| `app/Providers/AppServiceProvider.php` | Uses immutable Carbon dates, prevents destructive database commands in production, configures a stronger default password rule in production, and registers the superuser gate bypass |
| `routes/` | Web, API, and console routes |
| `resources/views/` | Contains the public welcome page, user home, dashboard, authentication pages, exercise and routine CRUD pages, Livewire SFC components, and shared app, dashboard, and authentication components |
| `resources/css/`, `resources/js/` | Vite frontend entry points; CSS uses Tailwind, and JavaScript provides reusable authentication API, form, and navigation behavior |

There are no policies, domain services, event listeners, or job classes in the current source tree; `EnsureUserHasPermission` is the only custom middleware. Livewire 4 SFC components under `resources/views/components/exercises/` and `resources/views/components/routines/` handle the interactive exercise and routine CRUD UIs.

## Authentication and authorization

`config/auth.php` defines a session-based `web` guard and an Eloquent provider using `App\Models\User`. The application's API uses Sanctum personal access tokens instead of session authentication:

- `App\Models\User` uses `Laravel\Sanctum\HasApiTokens`, allowing the controller to issue tokens with `createToken`.
- `config/sanctum.php` sets `stateful` to an empty array and `guard` to an empty array, so API requests authenticate with bearer tokens only and do not fall back to the session-based web guard or SPA cookie authentication.
- Registration and login return a plain-text token. Tokens are stored hashed in `personal_access_tokens`.
- The web login and registration pages use Laravel's session-based `web` guard through `WebAuthController`. Submitting the forms creates a server-side session and a remember cookie when "Remember me" is selected. They do not store bearer tokens in browser storage.
- The user home page shows a logout control when a session exists; guests see the public welcome page. Logging out posts to `POST /logout`, invalidates the session, regenerates the CSRF token, and redirects to the home route.
- API logout deletes the token used for the current request and leaves other device tokens valid.
- The web dashboard and CRUD page routes require an authenticated session and the relevant permission. The exercise and routine read API endpoints are public; the remaining protected JSON API endpoints require a valid Sanctum token.
- A `login` rate limiter allows five attempts per minute per IP and is applied to the web `POST /login` and `POST /register` routes.

Role-based authorization uses Spatie Laravel Permission:

- `App\Models\User` uses `Spatie\Permission\Traits\HasRoles`. Users can receive multiple roles, and roles can receive multiple permissions.
- Roles and permissions use the `web` guard because the `User` model is the `web` guard's Eloquent provider. Sanctum authenticates that same model, so role and permission checks work for bearer-token API requests.
- `App\Enums\RoleName` defines role identifiers. The `users:create-superuser` command creates the `superuser` role, assigns it to the new user, and syncs all current permissions to it.
- `AppServiceProvider` registers a `Gate::before` callback that returns `true` for every ability when the user is a superuser and `null` otherwise. This grants unrestricted access through gates, policies, and `can()` authorization, including permissions added later.
- The `permission`, `role`, and `role_or_permission` middleware aliases are registered, along with the project's `permission_redirect` middleware. The `dashboard` permission, seeded by `RolesAndPermissionsSeeder`, gates the web dashboard; `superuser`, `admin`, and `moderator` receive it. The same seeder creates `exercises.*` and `routines.*` permissions for the web management UI; `admin` receives both full sets, `moderator` receives view and update for both, and `superuser` receives all permissions. Routine API reads do not check these permissions.

See [Roles and permissions](AUTHORIZATION.md) for usage and command documentation.

## Data model

The migrations define:

- `users`: identity, unique email, optional email verification time, password, remember token, and timestamps.
- `exercises`: reusable exercise catalog with unique name, optional description, `exercise_type`, JSON `categories` and `track_options`, and timestamps.
- `routines`: global routine content with unique name, optional description, and timestamps. Routines have no owner column.
- `exercise_routine`: many-to-many pivot between exercises and routines with cascading foreign keys, a unique `(routine_id, exercise_id)` index, and an ordered `position` column; it has no pivot timestamps.
- `password_reset_tokens`: email-keyed token records.
- `sessions`: session payloads with an optional indexed `user_id`; the migration does not declare a foreign-key constraint.
- `personal_access_tokens`: Sanctum API token records, including the polymorphic tokenable user, hashed token, abilities, usage timestamps, and optional expiration.
- `roles` and `permissions`: role and permission definitions with guard names.
- `model_has_roles` and `model_has_permissions`: polymorphic assignments from users to roles and direct permissions.
- `role_has_permissions`: permissions assigned to each role.
- `cache` and `cache_locks`: database cache storage.
- `jobs`, `job_batches`, and `failed_jobs`: database queue support.

Models include `User`, `Exercise`, and `Routine`. `User` relationships come from Sanctum's `HasApiTokens` trait (`tokens`) and Spatie's `HasRoles` trait (`roles`, `permissions`). `Exercise` uses `HasFactory`, casts `exercise_type` to a backed enum and `categories`/`track_options` to arrays, and belongs to many routines. `Routine` uses `HasFactory` and belongs to many exercises. Pivot tables handle role and permission assignments and the exercise-routine link.

## Queues and integrations

Laravel queue configuration includes supported drivers and the database queue tables, but no application job classes or asynchronous workflows are present. Cache, session, mail, filesystem, and third-party service settings are framework configuration; the codebase does not currently implement a domain integration using them.

## Important decisions visible in code

- The database connection defaults to SQLite, with `database/database.sqlite` as the fallback database path.
- Production default password validation requires at least 12 characters, mixed case, letters, numbers, symbols, and an uncompromised password. Outside production, the default password rule is a minimum of 8 characters.
- API authentication is intentionally token-only: Sanctum stateful domains and session guard fallback are disabled.
- Password hashing relies on the `User` model's `hashed` cast; controllers and the superuser command pass plain-text passwords only during creation.
- Authorization uses Spatie Laravel Permission rather than custom RBAC tables or logic.
- The superuser role receives all current permissions, and `Gate::before` grants superusers every future ability.
- The CLI command refuses to elevate an existing non-superuser automatically; an existing superuser is handled idempotently.
- The application timezone is UTC.
- The CI workflow uses an in-memory SQLite database for tests.
