# Roles and Permissions

## Overview

The application uses [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission) for role-based access control (RBAC). Users receive roles, roles receive permissions, and application code checks permissions rather than hard-coding role names.

- Package: `spatie/laravel-permission` `8.5.1`
- User integration: `App\Models\User` uses `Spatie\Permission\Traits\HasRoles`
- Role names: `App\Enums\RoleName`
- Superuser role: `superuser`
- Dashboard permission: `dashboard`, assigned to `superuser`, `admin`, and `moderator` by `RolesAndPermissionsSeeder`
- Exercise permissions: `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete`; these apply to system exercises, not custom exercise ownership
- Custom exercise authorization: `ExercisePolicy` plus owner-scoped API controller queries (the web UI was removed)
- Routine permissions: `routines.view`, `routines.create`, `routines.update`, `routines.delete`; these apply to system routines, not custom routine ownership
- Custom routine authorization: `RoutinePolicy` plus owner-scoped controllers, form requests, and Livewire queries

## Data model

The package migration creates these tables:

- `roles`: role name and guard.
- `permissions`: permission name and guard.
- `role_has_permissions`: permissions assigned to each role.
- `model_has_roles`: roles assigned to users.
- `model_has_permissions`: reserved for direct user permissions.

Roles and permissions use the `web` guard because `App\Models\User` is provided by the `web` authentication provider. Sanctum authenticates the same `User` model from a bearer token, so role and permission checks work on authenticated API requests without a separate role guard.

The project convention is to assign permissions to roles, then assign roles to users. Direct per-user permissions are available through the package but should be avoided unless a specific exception is justified.

## Checking roles and permissions

Prefer `can()` or Laravel policies for authorization because they honor the superuser bypass in `AppServiceProvider`:

```php
use App\Enums\RoleName;

$user->isSuperuser();

$user->can('users.manage');
$user->canAny(['users.manage', 'roles.manage']);

$user->hasRole(RoleName::Admin);
$user->hasAnyRole([RoleName::Admin, RoleName::Moderator]);

$user->hasPermissionTo('users.manage');
$user->getAllPermissions();
$user->getRoleNames();
```

`hasPermissionTo()` checks the permissions assigned through roles and does not apply the superuser bypass. Use `can()` for application authorization decisions. Use the role and permission inspection methods when displaying assigned access.

The `User` model exposes `canAccessDashboard()` and `homeRoute()` for routing decisions. Both call `can('dashboard')`, so they honor the superuser bypass.

## Custom exercise ownership

Custom exercises require authentication but no staff role or permission. `App\Policies\ExercisePolicy` defines the model-level rules:

| Exercise kind | View | Update | Delete |
| --- | --- | --- | --- |
| System (`user_id` is `NULL`) | Allowed | Requires `exercises.update` | Requires `exercises.delete` |
| Custom (`user_id` is set) | Owner only | Owner only | Owner only |

The public system exercise API is available without a user and therefore does not invoke the policy. Staff exercise pages and actions retain their existing `exercises.*` middleware and policy checks. Custom exercise API routes use authentication only, then apply owner checks.

The `CustomExerciseApiController` constrains custom exercise lookup to the authenticated owner and returns `404 Not Found` for a system exercise or another user's custom exercise. Update form requests repeat this check before validation so invalid input cannot reveal a hidden record through a `422` response. Client-supplied `user_id` values are never persisted.

The superuser `Gate::before` bypass applies to direct `ExercisePolicy` checks. API endpoints still apply their explicit owner scope first, so staff accounts, including superusers, do not browse or mutate other users' custom content through these channels.

## Custom routine ownership

Custom routines require authentication but no staff role or permission. `App\Policies\RoutinePolicy` defines the model-level rules:

| Routine kind | View | Update | Delete |
| --- | --- | --- | --- |
| System (`user_id` is `NULL`) | Allowed | Requires `routines.update` | Requires `routines.delete` |
| Custom (`user_id` is set) | Owner only | Owner only | Owner only |

The public system routine API is available without a user and therefore does not invoke the policy. Staff routine pages and actions retain their existing `routines.*` middleware and policy checks, and their queries are restricted to system routines and system exercises. Custom routine web and API routes use authentication only, then apply owner checks and policy authorization.

Controllers and Livewire components return `404 Not Found` for a system routine or another user's custom routine. `UpdateRoutineRequest` repeats this check before validation so invalid input cannot reveal a hidden record through a `422` response. Custom routine names are unique per owner, and exercise validation permits system exercises and the requester's custom exercises only. Client-supplied `user_id` values are never persisted.

The superuser `Gate::before` bypass applies to direct `RoutinePolicy` checks. HTTP endpoints and Livewire actions still apply their explicit owner scope first, so staff accounts, including superusers, do not browse or mutate other users' custom routines through these channels.

## Exercise liking

Exercise likes are personal preferences rather than staff-managed content. The reusable Livewire like button requires an authenticated user and returns `403 Forbidden` for guests. It does not require an `exercises.*` or `routines.*` permission. The public system routine API remains readable without authentication and does not expose like mutations.

## Assigning roles and permissions

```php
use App\Enums\RoleName;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

$permission = Permission::create(['name' => 'users.manage']);

$role = Role::create(['name' => RoleName::Admin->value]);
$role->givePermissionTo($permission);

$user->assignRole($role);
$user->syncRoles([RoleName::Admin, RoleName::Moderator]);
```

Future roles such as `admin`, `moderator`, and `user` already have names in `App\Enums\RoleName`. Add a new enum case for any new role, then create it with the package.

`Database\Seeders\RolesAndPermissionsSeeder` creates the `dashboard` permission on the `web` guard and grants it to the `superuser`, `admin`, and `moderator` roles. It also creates the `exercises.*` and `routines.*` permissions, granting full CRUD for both resources to `admin`, view + update for both to `moderator`, and syncing every existing permission to `superuser`. It is safe to run more than once. Run it with `php artisan db:seed`; `DatabaseSeeder` calls it and seeds the equipment catalog, a demo superuser, sample exercises, and sample routines.

The public API registration endpoint does not assign a default role. A newly registered user has no roles or permissions until a role is assigned through application code or an administrative workflow.

## Superuser access

The `superuser` role has two layers of unrestricted access:

1. The `users:create-superuser` command syncs every current permission to the `superuser` role.
2. `AppServiceProvider` registers `Gate::before` and returns `true` for every ability when the user is a superuser.

The gate hook means permissions created after the command run, new policies, and future abilities are automatically granted to the superuser without updating the role. For non-superusers the hook returns `null`, so normal role and permission checks apply.

Always use gates, policies, `can()` middleware, or `$user->can()` for authorization so the superuser bypass is applied. Do not rely on `hasPermissionTo()` alone for superuser access.

## Creating a superuser

```sh
php artisan users:create-superuser
```

The command prompts for any value that is not provided.

### Arguments

| Argument | Required | Description |
| --- | --- | --- |
| `name` | No | The user's display name. Prompted when omitted. |
| `email` | No | The user's unique email address. Prompted when omitted. |
| `password` | No | The user's password. Prompted with hidden input when omitted. |

### Examples

Interactive prompts for all values:

```sh
php artisan users:create-superuser
```

Provide the name and email, then enter the password securely at the prompt:

```sh
php artisan users:create-superuser "Jane Doe" jane@example.com
```

Provide all values as arguments:

```sh
php artisan users:create-superuser "Jane Doe" jane@example.com "correct-horse-battery"
```

Supplying the password as an argument may record it in shell history or expose it to other system users. Prefer omitting it so the command can use a hidden prompt.

### Behavior

- Validates the name, email, and password. The password uses the application's default password rule: at least 8 characters outside production, and the stronger production policy configured in `AppServiceProvider`.
- Creates the `superuser` role if it does not exist.
- Syncs all current permissions to the `superuser` role.
- Creates the user with `Hash::make()`; the model's `hashed` cast also prevents double hashing.
- Assigns the `superuser` role.
- Never prints the password.
- Refuses to create a duplicate when the email belongs to an existing user without the superuser role. No user, role, or permission changes are made in that case.
- Returns success when the email already belongs to a superuser and refreshes the role's permission assignments instead of creating another user.
- Runs user creation and role assignment in a database transaction.

## Middleware and policies

The Spatie middleware aliases are registered in `bootstrap/app.php`:

- `permission`
- `role`
- `role_or_permission`

The project also registers `permission_redirect`, which maps to `App\Http\Middleware\EnsureUserHasPermission`. It checks the ability through the gate and, when access is denied, redirects web requests to the home route with a warning flash instead of returning a 403. Use it for HTML routes where a redirect is the expected experience; use `permission`, `can`, or a policy for JSON/API routes.

Example web route:

```php
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'permission_redirect:dashboard'])
    ->name('dashboard');
```

Example future API routes:

```php
Route::middleware(['auth:sanctum', 'permission:users.manage'])->group(function () {
    // ...
});

Route::middleware(['auth:sanctum', 'role:superuser'])->group(function () {
    // ...
});

Route::middleware(['auth:sanctum', 'can:users.manage'])->group(function () {
    // ...
});
```

Use `permission`, `can`, or policy checks for authorization. Spatie's `permission` middleware and Laravel's `can` middleware use the gate, so the superuser bypass applies. The `role` middleware checks actual role membership and does not use the superuser gate bypass; use it only when a route genuinely requires a specific role rather than a permission.

Example policy method:

```php
public function update(User $user, Exercise $exercise): bool
{
    return $user->can('exercises.update');
}
```

The system routine API exposes public read-only index and detail endpoints; they require neither authentication nor a permission. System routine creation, update, and deletion are not available through the API. Staff system routine pages use `auth` and `permission_redirect` with the relevant `routines.*` permission. Custom routine API and web endpoints require authentication and ownership rather than staff permissions. The API authentication endpoints require only a valid Sanctum token.

Example routine web route:

```php
Route::get('/routines', [RoutineController::class, 'index'])
    ->middleware(['auth', 'permission_redirect:routines.view'])
    ->name('routines.index');
```

Add permission middleware or policy checks when other protected endpoints are introduced.
