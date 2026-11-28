# Roles and Permissions

## Overview

The application uses [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission) for role-based access control (RBAC). Users receive roles, roles receive permissions, and application code checks permissions rather than hard-coding role names.

- Package: `spatie/laravel-permission` `8.5.1`
- User integration: `App\Models\User` uses `Spatie\Permission\Traits\HasRoles`
- Role names: `App\Enums\RoleName`
- Superuser role: `superuser`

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

No existing API endpoint currently enforces a specific role or permission. The current API authentication endpoints only require a valid Sanctum token. Add permission middleware or policy checks when permission-protected endpoints are introduced.
