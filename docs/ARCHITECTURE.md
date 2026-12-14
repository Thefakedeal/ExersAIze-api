# Architecture

## Overview

The application is a small Laravel 13 project. Its HTTP functionality includes a public welcome screen, a personalized user home, a permission-gated dashboard, responsive web login and registration pages, token-based authentication endpoints for mobile clients, public read-only system exercise and routine APIs, authenticated custom exercise and routine CRUD, and Livewire-based system exercise and routine management. Custom exercises are API-only; their web UI was removed. Role-based access control is provided by Spatie Laravel Permission, with explicit ownership for custom exercises and routines.

## Request and application flow

- `bootstrap/app.php` configures the `web`, `api`, and `console` route files and registers the `/up` health route. The `api` route file is loaded under the `/api` prefix.
- `routes/web.php` maps `GET /` to `HomeController`, named `home`, which renders the public welcome view for guests, redirects users with dashboard access to `/dashboard`, and renders the user home otherwise. It maps `GET /dashboard` to `DashboardController` behind the `auth` and `permission_redirect:dashboard` middleware, and maps `GET /login` and `GET /register` to the authentication views. `POST /login`, `POST /register`, and `POST /logout` are handled by `WebAuthController` using Laravel's session guard. System exercise and routine pages retain action-specific `permission_redirect` middleware and system-only queries. Custom routine pages require only `auth`, with detail/edit ownership enforced by their controllers. Custom exercises have no web pages; they are managed only through the authenticated API.
- `routes/api.php` maps registration and login endpoints, public read-only system exercise and routine endpoints, authenticated custom exercise and routine CRUD, plus logout and current-user endpoints protected by `auth:sanctum`. The system routine API only exposes `GET /api/routines` and `GET /api/routines/{routine}`; it has no system create, update, or delete routes. Custom exercise and routine member routes resolve by UUID and return `404` outside the requester's ownership.
- `routes/console.php` defines the `inspire` Artisan command. `app/Console/Commands/CreateSuperuser.php` defines the `users:create-superuser` command.
- The application registers the Spatie `permission`, `role`, and `role_or_permission` middleware aliases in `bootstrap/app.php`, plus the project's `permission_redirect` alias for `App\Http\Middleware\EnsureUserHasPermission`. Authenticated visitors of the login and registration pages are redirected to `route($user->homeRoute())` through the configured `redirectUsersTo` callback.
- Exception handling requests JSON rendering for `/api/*` paths or requests Laravel recognizes as expecting JSON. Validation errors use Laravel's default JSON error structure; authentication failures return a JSON `message`.

The welcome and authentication views are rendered by Blade. Vite is configured to build `resources/css/app.css` and `resources/js/app.js`; the CSS imports Tailwind CSS and defines the shared color tokens. `resources/js/app.js` initializes progressive enhancements for the authentication pages. `resources/js/auth/forms.js` owns password visibility toggles and the forgot-password placeholder note; form submission and validation are handled server-side.

## Application components

| Area | Current responsibility |
| --- | --- |
| `app/Http/Controllers` | Laravel's base controller, home/dashboard/authentication controllers, `ExerciseApiController` and `RoutineApiController` for public read-only endpoints, `CustomExerciseApiController` and `CustomRoutineApiController` for authenticated owner CRUD, and thin page controllers for system routines and custom routines |
| `app/Http/Middleware` | `EnsureUserHasPermission` redirects web requests or returns 403 for JSON requests when the authenticated user lacks a required gate ability |
| `app/Policies` | `ExercisePolicy` and `RoutinePolicy` grant system content management by permission and custom content access by ownership; the existing superuser gate bypass applies to policy checks |
| `database/seeders` | `RolesAndPermissionsSeeder` creates permissions and assigns them to roles; `EquipmentSeeder` seeds the equipment catalog; `DatabaseSeeder` seeds permissions, the equipment catalog, demo users, sample exercises, and sample routines |
| `app/Http/Requests` | `RegisterRequest` and `LoginRequest` define authentication validation; exercise and routine store/update requests validate owner-scoped custom writes, per-owner names, and allowed exercise ownership |
| `app/Http/Resources` | `UserResource` limits serialized users to `id`, `name`, and `email`; `ExerciseResource` serializes `uuid`, `is_custom`, and exercise catalog data (including `category`, `primary_muscle`, `secondary_muscles`, and loaded `equipment`) without numeric IDs or `user_id`; `EquipmentResource` serializes an equipment item as `id` and `name`; `RoutineResource` serializes `uuid`, `is_custom`, and routine data without `user_id`, including exercise counts when counted and exercises only when loaded |
| `app/Console/Commands` | `CreateSuperuser` creates and maintains the CLI-created superuser account and role |
| `app/Enums` | `RoleName` defines role identifiers; `ExerciseType` (`bodyweight`, `weighted`, `assisted`), `ExerciseCategory` (`cardio`, `stretching`, `strength`), `ExerciseTrackOption`, and `Muscle` define the exercise vocabulary |
| `app/Models/User.php` | Laravel authenticatable user model using Sanctum's `HasApiTokens` and Spatie's `HasRoles`; fillable fields are `name`, `email`, and `password`; password and remember token are hidden; password is hashed and email verification timestamp cast to datetime; owns custom exercises and routines through `exercises()` and `routines()`, and tracks preferences through `likedExercises()` |
| `app/Models/Exercise.php` | System/custom exercise model with nullable `user_id` and a unique secondary `uuid`; retains integer primary keys, binds routes by UUID, casts enum/array attributes (`exercise_type`, `category`, `track_options`, `primary_muscle`, `secondary_muscles`), exposes `user()`, `routines()`, `likers()`, and `equipment()` relations plus `syncEquipment()`, and provides `system()` and `ownedBy()` scopes |
| `app/Models/Equipment.php` | Equipment catalog model with a unique `name`; exposes an `exercises()` belongs-to-many relation and a factory |
| `app/Models/Routine.php` | System/custom routine model with nullable `user_id` and unique secondary `uuid`; binds routes by UUID, exposes `user()` and ordered `exercises()` relations, and provides `system()` and `ownedBy()` scopes |
| `app/Providers/AppServiceProvider.php` | Uses immutable Carbon dates, prevents destructive database commands in production, configures a stronger default password rule in production, and registers the superuser gate bypass |
| `routes/` | Web, API, and console routes |
| `resources/views/` | Contains the public welcome page, user home, dashboard, authentication pages, system exercise and routine CRUD pages, custom routine CRUD pages, Livewire SFC components, and shared app, dashboard, and authentication components |
| `resources/css/`, `resources/js/` | Vite frontend entry points; CSS uses Tailwind, and JavaScript provides reusable authentication API, form, and navigation behavior |

There are no domain services, event listeners, or job classes in the current source tree; `EnsureUserHasPermission` is the only custom middleware. Livewire 4 SFC components under `resources/views/components/exercises/`, `resources/views/components/routines/`, and `resources/views/components/custom-routines/` handle the interactive management UIs; custom exercises have no web components. Staff exercise forms let staff pick a single category, a required primary muscle, optional secondary muscles, and equipment from the seeded catalog. Staff components query system content only; custom routine components query the authenticated owner and authorize mutations through their model policies. Custom routine forms combine system exercises with the owner's custom exercises and preserve drag-and-drop ordering. The reusable exercise like button stores likes independently from routine selections, while the staff routine form uses count and existence aggregates for initial like state.

## Authentication and authorization

`config/auth.php` defines a session-based `web` guard and an Eloquent provider using `App\Models\User`. The application's API uses Sanctum personal access tokens instead of session authentication:

- `App\Models\User` uses `Laravel\Sanctum\HasApiTokens`, allowing the controller to issue tokens with `createToken`.
- `config/sanctum.php` sets `stateful` to an empty array and `guard` to an empty array, so API requests authenticate with bearer tokens only and do not fall back to the session-based web guard or SPA cookie authentication.
- Registration and login return a plain-text token. Tokens are stored hashed in `personal_access_tokens`.
- The web login and registration pages use Laravel's session-based `web` guard through `WebAuthController`. Submitting the forms creates a server-side session and a remember cookie when "Remember me" is selected. They do not store bearer tokens in browser storage.
- The user home page shows a logout control when a session exists; guests see the public welcome page. Logging out posts to `POST /logout`, invalidates the session, regenerates the CSRF token, and redirects to the home route.
- API logout deletes the token used for the current request and leaves other device tokens valid.
- The web dashboard and system management pages require an authenticated session and the relevant permission. Custom exercise and routine pages require a session without a staff permission and enforce ownership in controllers/Livewire. System exercise and routine read API endpoints are public; custom exercise and routine CRUD and the remaining protected JSON API endpoints require a valid Sanctum token.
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
- `exercises`: reusable system and user-owned exercise catalog with a nullable cascading `user_id`, a unique `uuid`, optional description, `exercise_type`, a single `category`, JSON `track_options`, `primary_muscle`, JSON `secondary_muscles`, and timestamps. A composite unique `(user_id, name)` index enforces custom names per owner; system name uniqueness is enforced by staff form validation because SQL unique indexes treat `NULL` values as distinct.
- `equipment`: seeded equipment catalog with a unique `name` and timestamps.
- `equipment_exercise`: many-to-many pivot between exercises and equipment with cascading foreign keys, a unique `(exercise_id, equipment_id)` index, and timestamps.
- `routines`: system and user-owned routine content with a nullable cascading `user_id`, a unique `uuid`, optional description, and timestamps. A composite unique `(user_id, name)` index enforces custom names per owner; system name uniqueness is enforced by staff form validation because SQL unique indexes treat `NULL` values as distinct.
- `exercise_routine`: many-to-many pivot between exercises and routines with cascading foreign keys, a unique `(routine_id, exercise_id)` index, and an ordered `position` column; it has no pivot timestamps.
- `exercise_likes`: many-to-many pivot between users and exercises with cascading foreign keys and a unique `(user_id, exercise_id)` index; it has no timestamps or surrogate ID.
- `password_reset_tokens`: email-keyed token records.
- `sessions`: session payloads with an optional indexed `user_id`; the migration does not declare a foreign-key constraint.
- `personal_access_tokens`: Sanctum API token records, including the polymorphic tokenable user, hashed token, abilities, usage timestamps, and optional expiration.
- `roles` and `permissions`: role and permission definitions with guard names.
- `model_has_roles` and `model_has_permissions`: polymorphic assignments from users to roles and direct permissions.
- `role_has_permissions`: permissions assigned to each role.
- `cache` and `cache_locks`: database cache storage.
- `jobs`, `job_batches`, and `failed_jobs`: database queue support.

Models include `User`, `Exercise`, `Equipment`, and `Routine`. `User` relationships come from Sanctum's `HasApiTokens` trait (`tokens`), Spatie's `HasRoles` trait (`roles`, `permissions`), its `exercises()` and `routines()` custom content relations, and `likedExercises()`. `Exercise` and `Equipment` belong to each other through a many-to-many relation; `Routine` and `Exercise` do as well. `Exercise` and `Routine` use `HasFactory` and `HasUuids`; their `uniqueIds()` overrides generate only the secondary `uuid`, preserving auto-incrementing integer IDs used by existing pivots. Exercises cast their enum and array attributes, while both content models optionally belong to a user and expose system/owner scopes. Exercises expose likers and equipment, and routines belong to many exercises with saved pivot ordering. Pivot tables handle role and permission assignments, exercise likes, the exercise-routine link, and the exercise-equipment link.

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
