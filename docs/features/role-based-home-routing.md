# Role-Based Home Screen Routing and Access Control

## Status

Completed

## Overview

The application will route visitors to one of three home experiences based on authentication state and the `dashboard` permission: a public welcome screen for guests, a personalized user home screen for authenticated users without dashboard access, and a dashboard skeleton for authenticated users with the `dashboard` permission. Authorization is enforced on the backend through middleware and the gate, using the existing Spatie Laravel Permission setup and the `superuser` role bypass.

## Motivation

The current home page is a single starter screen for every visitor. There is no authenticated landing area beyond the home-page logout control and no permission-protected area of the application. Dashboard access must be a permission decision, not an assumption that every authenticated user is an administrator, and it must be enforced on the backend rather than hidden in the frontend.

## Objectives

- Give guests a welcoming public entry point with clear login and registration paths.
- Give authenticated users without the `dashboard` permission a simple, personalized home screen.
- Give users with the `dashboard` permission an extensible dashboard skeleton.
- Keep permissions the source of truth: the `dashboard` permission decides access, checked through the gate so the `superuser` role bypass applies.
- Enforce authorization on the backend with middleware; frontend visibility only mirrors backend decisions.
- Reuse the existing authentication, roles/permissions system, design tokens, and components without new dependencies.

## Requirements

### Functional

- Guest home screen: brief application introduction, Login button, Register button.
- User home screen: welcome message using the user's name and a logout button.
- Dashboard: simple layout with sidebar navigation, header showing the user's name, placeholder sections for future features, and a logout option.
- A `dashboard` permission created via seeder and granted to the `superuser`, `admin`, and `moderator` roles so future admin and moderator users receive dashboard access through role assignment.
- Regular (role-less) users never receive the `dashboard` permission by default.
- Dashboard routes reject direct access by unauthorized users with a redirect to the user home screen.
- Authenticated users visiting login or registration are redirected appropriately (dashboard if permitted, otherwise the user home screen).
- Post-login and post-registration redirects follow the same destination rule while preserving the originally requested URL.
- Expired or invalid web sessions redirect to the login page; invalid or expired API tokens return 401 JSON.
- Logout invalidates the session, regenerates the CSRF token, and redirects to the public home screen.

### Non-functional

- Responsive, polished, and consistent with the existing design system (Tailwind 4 theme tokens, `x-auth` components).
- No new dependencies; no unrelated refactoring.
- Authentication and authorization logic stays separate from presentation.
- Permission checks are not duplicated: a single decision point drives all redirects and visibility.

## Expected Behaviour

| User state | Destination |
| --- | --- |
| Guest | Public home screen at `/` |
| Authenticated without `dashboard` permission | User home screen at `/` |
| Authenticated with `dashboard` permission | Dashboard at `/dashboard` |

- `GET /` renders the public welcome view for guests; renders the user home view for authenticated users who lack the `dashboard` permission; redirects to `/dashboard` for users who have it.
- `GET /dashboard` requires an authenticated session (`auth` middleware) and the `dashboard` permission (custom middleware). Guests are redirected to login; authenticated users without the permission are redirected to the user home screen; permitted users get the dashboard.
- `superuser`-role users reach the dashboard through the gate bypass registered in `AppServiceProvider`, even with zero permission rows.
- `admin`- and `moderator`-role users reach the dashboard through their role's `dashboard` permission.
- Authenticated visitors of `GET /login` and `GET /register` are redirected: permitted users to `/dashboard`, others to `/`.
- Logging out posts to `POST /logout`, invalidates the session, regenerates the CSRF token, and redirects to `/`.
- Invalid or expired API tokens on `auth:sanctum` routes return 401 JSON for `/api/*` paths.

## Acceptance Criteria

- Guests see the welcome screen with working login and registration links and no logout control.
- Authenticated users without the `dashboard` permission see the personalized user home screen and cannot reach `/dashboard` (backend-enforced redirect, not CSS-hidden).
- Users with the `dashboard` permission (directly, via `admin`/`moderator` roles, or via the `superuser` bypass) see the dashboard skeleton with sidebar, name in the header, placeholder sections, and a working logout.
- The seeder is idempotent: `dashboard` exists on the `web` guard and is assigned only to `superuser`, `admin`, and `moderator`; role-less users never receive it.
- All redirect rules above are covered by feature tests and pass.
- Pint and PHPStan pass; no new composer or npm dependencies.

## Dependencies

- Spatie Laravel Permission (`spatie/laravel-permission` 8.5) with `permission`, `role`, and `role_or_permission` middleware aliases already registered in `bootstrap/app.php`.
- `App\Models\User` using `Spatie\Permission\Traits\HasRoles` and the `web` guard for roles/permissions.
- `AppServiceProvider` `Gate::before` superuser bypass and `App\Enums\RoleName`.
- `App\Http\Controllers\WebAuthController` and the existing `guest`/`auth` route middleware.
- Tailwind CSS 4 theme tokens and existing Blade components (`x-auth.logo`); Vite asset pipeline.

## Implementation Plan

1. Create an idempotent `RolesAndPermissionsSeeder`: create the `dashboard` permission on the `web` guard, ensure the `superuser`, `admin`, and `moderator` roles exist, grant `dashboard` to all three (syncing all permissions to `superuser` as the CLI command does), flush the Spatie permission cache, and wire it into `DatabaseSeeder` with a demo `superuser` user. Run `php artisan db:seed` locally.
2. Add `User::canAccessDashboard(): bool` (wraps `$this->can('dashboard')`) and `User::homeRoute(): string` (`dashboard` or `home`) as the single decision point for all redirects and visibility.
3. Create `App\Http\Middleware\EnsureUserHasPermission` (checks via the gate so the superuser bypass applies; redirects web requests to `route('home')`, returns 403 for JSON requests) and register the alias `permission_redirect` in `bootstrap/app.php`.
4. Create `HomeController` and `DashboardController` (invokable). Update `routes/web.php`: `GET /` becomes `HomeController` (keeps the `home` name); add `GET /dashboard` named `dashboard` behind `auth` and `permission_redirect:dashboard`.
5. Build the views: rewrite `welcome.blade.php` as the public guest home; add `home.blade.php` for the user home; add `dashboard.blade.php` with a `components/dashboard/layout.blade.php` component (sidebar navigation array, header with logo, user name, initials avatar, and logout form, placeholder section cards).
6. Wire redirects: configure `$middleware->redirectUsersTo(...)` in `bootstrap/app.php` so the `guest` middleware sends authenticated users to `route($user->homeRoute())`; update `WebAuthController` login and registration to `redirect()->intended(route($user->homeRoute()))`.
7. Optional (pending confirmation): expose permission names in `UserResource` so mobile clients can route dynamically without hardcoding role names.
8. Add/adjust tests (see Testing) and run the narrowest suites first, then the full suite plus Pint and PHPStan.
9. Update `docs/AUTHORIZATION.md` and `docs/ARCHITECTURE.md` after implementation is verified.

## API Changes

None required. The existing `POST /api/register`, `POST /api/login`, `POST /api/logout`, and `GET /api/user` endpoints are unchanged; invalid or expired tokens already return 401 JSON for `/api/*`.

Proposed (optional, not yet confirmed): add a `permissions` list to `UserResource` so mobile clients can make dynamic, permission-based routing decisions.

New web routes: `GET /` (behavior change, same `home` name) and `GET /dashboard`.

## Database Changes

No schema changes. The seeder creates data rows only: the `dashboard` permission, the `admin` and `moderator` role records (the `superuser` role is already created by the CLI command), and role-permission assignments.

## Technical Decisions

- **Permission as source of truth:** Dashboard access checks `$user->can('dashboard')`, never role names. The `superuser` role receives unrestricted power through the existing `Gate::before` hook rather than a new mechanism.
- **Custom middleware over Spatie's `permission:dashboard`:** Spatie's middleware returns 403; the routing table calls for redirecting unauthorized authenticated users to the user home screen. The custom `EnsureUserHasPermission` middleware checks through the gate (preserving the superuser bypass) and redirects web requests, keeping JSON behavior for API usage.
- **Single decision point on the model:** `canAccessDashboard()` and `homeRoute()` centralize the "which home screen for this user" decision, avoiding duplicated permission checks across the controller, middleware, and redirect configuration. Blade visibility uses `@can('dashboard')`, which resolves through the same gate.
- **Explicit `redirectUsersTo` configuration:** Laravel's default guest redirect silently prefers a route named `dashboard` once it exists. Configuring the redirect explicitly keeps behavior deterministic and testable instead of relying on implicit framework route sniffing.
- **Seeder over migrations for permissions:** Roles and permissions are data, and the project's permission tables are managed by the package. An idempotent seeder keeps `migrate` free of data concerns and mirrors how `users:create-superuser` already syncs permissions. Roles use the `web` guard per `docs/AUTHORIZATION.md`.
- **Grant `dashboard` to `admin` and `moderator` now:** The roles do not exist yet and no user-assignment workflow exists, but creating the roles with the permission ensures future role assignment grants dashboard access without another migration or seeder change.
- **Plain Blade views:** The existing web pages are Blade with progressive-enhancement JavaScript; no Livewire component is needed for static home screens and a placeholder dashboard.
- **Separation of concerns:** Authorization lives in middleware and the gate; controllers only render views or redirect; views only mirror decisions with `@can` for visibility.

## Implementation Summary

- Added `Database\Seeders\RolesAndPermissionsSeeder`, which creates the `dashboard` permission on the `web` guard, ensures the `superuser`, `admin`, and `moderator` roles exist, assigns `dashboard` to all three, syncs every existing permission to `superuser`, and flushes the permission cache. `DatabaseSeeder` calls it and idempotently seeds a demo superuser (`superadmin@example.com`) and the existing test user.
- Added `User::canAccessDashboard()` and `User::homeRoute()` as the single decision point for redirects and visibility.
- Added `App\Http\Middleware\EnsureUserHasPermission`, registered with the `permission_redirect` alias. It checks abilities through the gate (so the superuser bypass applies), redirects web requests to the home route with a `warning` flash, and returns `403` for JSON requests.
- Replaced the `/` view route with `HomeController`: guests receive the `welcome` view, users with dashboard access are redirected to the dashboard, and remaining users receive the `home` view.
- Added `DashboardController` and the `GET /dashboard` route behind `auth` and `permission_redirect:dashboard`.
- Configured `redirectUsersTo` in `bootstrap/app.php` so authenticated visitors of the login and registration pages go to `route($user->homeRoute())`. `WebAuthController` uses the same destination for post-login and post-registration redirects while preserving the intended URL.
- Rebuilt `resources/views/welcome.blade.php` as the public guest home; added `resources/views/home.blade.php` for authenticated users without dashboard access; added `resources/views/dashboard.blade.php` plus `resources/views/components/dashboard/layout.blade.php`; added the shared `resources/views/components/app/layout.blade.php` shell.
- Added `tests/Feature/HomeRoutingTest.php` and `tests/Feature/Seeders/RolesAndPermissionsSeederTest.php`, extended `tests/Feature/WebAuthenticationTest.php` with dashboard redirect cases, and added an invalid-token case to `tests/Feature/ApiAuthenticationTest.php`.

## Testing

Executed verification:

- `php artisan test --compact`: **50 tests passing, 212 assertions**.
- Targeted run of the affected suites (`HomeRoutingTest`, `RolesAndPermissionsSeederTest`, `WebAuthenticationTest`, `AuthPagesTest`, `ApiAuthenticationTest`): 40 tests passing, 175 assertions.
- `vendor/bin/phpstan analyse`: no errors.
- `vendor/bin/pint --format agent`: no formatting issues.
- `npm run build`: completed successfully.
- `php artisan db:seed`: the local database contains the `superuser`, `admin`, and `moderator` roles with the `dashboard` permission, plus the demo superuser.

Covered behavior:

- Guest welcome screen, user home screen, and dashboard rendering with the logout control.
- Redirects across `/`, `/dashboard`, `/login`, and `/register` for guests, users without dashboard access, and users with dashboard access, including post-login redirects.
- The `superuser` gate bypass works without any permission rows assigned.
- Seeder guard assignment, role grants, role-less users lacking access, and seeder idempotency.
- Invalid API tokens return `401` JSON.

## Known Limitations

- No workflow exists yet to assign the `admin` or `moderator` roles to users; the seeder prepares the roles and permission only. Local users other than the seeded superuser have no roles until one is assigned.
- The dashboard is a skeleton with placeholder sections; no dashboard features are implemented.
- The optional `UserResource` permissions exposure is not confirmed and is not part of the committed scope.

## Future Improvements

- Add role-assignment tooling (admin UI or artisan command) for `admin` and `moderator` users.
- Populate dashboard placeholder sections with real features.
- Expose permissions to mobile clients and align mobile routing with the permission model.
- Add browser tests if the project adds a browser testing dependency.
