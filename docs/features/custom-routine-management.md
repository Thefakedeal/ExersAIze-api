# Custom Routine Management

## Status

Implemented

## Overview

Add user-created custom routines. Custom routines exist beside system routines.

A system routine has no owner. A system routine is managed by staff through the existing dashboard.

A custom routine has one owner. A custom routine is visible and manageable only by its owner.

A custom routine can contain system exercises and the owner's custom exercises. A custom routine cannot contain another user's custom exercises.

Both kinds use the same `routines` table and the same `exercise_routine` pivot table.

## Motivation

Users need to build their own routines from system exercises and their own custom exercises. A user must not be able to see or change another user's routines. Staff must keep managing system routines without seeing user content.

## Objectives

- Let any authenticated user create a custom routine.
- Let a user view, update, and delete only their own custom routines.
- Keep system routines separate from custom routines in the admin dashboard.
- Do not let one user access another user's custom routines.
- Validate exercise ownership when a user adds exercises to a routine.
- Keep the public API read-only for system routines.

## Requirements

### Functional

- A custom routine is owned by one user.
- A system routine has no owner (`user_id` is NULL).
- A user can create a custom routine.
- A user can list only their own custom routines.
- A user can update only their own custom routines.
- A user can delete only their own custom routines.
- A user cannot access, update, or delete another user's custom routines.
- The admin dashboard shows only system routines.
- Staff manage system routines through the existing `/routines` pages.
- The public API exposes only system routines.
- A custom routine can contain system exercises.
- A custom routine can contain the owner's custom exercises.
- A custom routine cannot contain another user's custom exercises.
- A system routine can contain only system exercises.

### Non-functional

- Ownership is enforced on the backend. The frontend only mirrors it.
- Never accept a client-supplied `user_id`.
- Return `404 Not Found` for a custom routine the requester does not own.
- Validate exercise ownership when a user adds exercises to a routine.
- Keep the existing permission model for system routines.

## Current Structure

These facts come from direct inspection of the repository.

- The `routines` table has `id`, `name` (unique), `description`, and timestamps. It has no `user_id`.
- The pivot table is named `exercise_routine`. It has `routine_id` (foreign key, cascade delete), `exercise_id` (foreign key, cascade delete), `position` (unsigned integer, default 0), and a unique index on `(routine_id, exercise_id)`.
- `App\Models\Routine` is fillable with `name`, `description`. It has an `exercises()` relation and a `syncExercises()` method. It has no owner.
- The routine API is read-only and public: `GET /api/routines` and `GET /api/routines/{routine}` in `app/Http/Controllers/RoutineApiController.php`.
- The routine web pages use `auth` and `permission_redirect`. The permissions are `routines.view`, `routines.create`, `routines.update`, `routines.delete`.
- The Livewire routine components are `resources/views/components/routines/⚡routine-index.blade.php` and `resources/views/components/routines/⚡routine-form.blade.php`.
- `app/Http/Requests/StoreRoutineRequest.php` and `app/Http/Requests/UpdateRoutineRequest.php` exist but are not wired to any API route.
- The project has no policy classes.

## Database Changes

Create two migrations: `add_user_id_to_routines_table` and `add_uuid_to_routines_table`.

`up()`:

```php
Schema::table('routines', function (Blueprint $table) {
    $table->dropUnique(['name']);
    $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
    $table->unique(['user_id', 'name']);
});
```

`down()`:

```php
Schema::table('routines', function (Blueprint $table) {
    $table->dropUnique(['user_id', 'name']);
    $table->dropConstrainedForeignId('user_id');
    $table->unique('name');
});
```

Rules:

- `user_id` is nullable.
- `user_id` NULL means a system routine.
- `user_id` set means a custom routine owned by that user.
- `foreignId()` creates an index on `user_id`.
- `cascadeOnDelete` deletes a user's custom routines when the user is deleted.
- Existing rows keep NULL `user_id`. They stay system routines. No backfill is required.

Name uniqueness changes:

- Drop the global unique `name` index.
- Add a composite unique index on `(user_id, name)`.
- A custom routine name is unique per owner. Different users can create routines with the same name.
- One user cannot create two custom routines with the same name.
- System routines have `user_id` NULL. SQLite and MySQL treat NULL values as distinct in a unique index. The composite index does not enforce unique names for system routines.
- Enforce system routine name uniqueness in the admin form validation only.

No pivot table change is required. The `exercise_routine` table already supports every combination:

- System routine + system exercise.
- Custom routine + system exercise.
- Custom routine + custom exercise (owned by the same user).

### Migration: `add_uuid_to_routines_table` (new)

`up()`:

```php
Schema::table('routines', function (Blueprint $table) {
    $table->uuid('uuid')->nullable()->unique();
});

foreach (DB::table('routines')->whereNull('uuid')->pluck('id') as $id) {
    DB::table('routines')->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
}
```

`down()`:

```php
Schema::table('routines', function (Blueprint $table) {
    $table->dropColumn('uuid');
});
```

Add the imports `Illuminate\Support\Facades\DB` and `Illuminate\Support\Str`.

Rules:

- The `uuid` column is unique and indexed.
- The backfill gives every existing routine a UUID.
- New routines receive a UUID from the `HasUuids` trait.

## Model Changes

### `App\Models\Routine` (modify)

Add `user_id` to the fillable attribute.

Add the `HasUuids` trait. This trait generates a UUID for every new routine:

```php
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Routine extends Model
{
    use HasFactory, HasUuids;
}
```

Override the route key so implicit route model binding resolves by UUID:

```php
public function getRouteKeyName(): string
{
    return 'uuid';
}
```

Do not add `uuid` to the fillable attribute. The UUID is generated automatically and is not mass-assignable.

Add these methods:

```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

public function isSystem(): bool
{
    return $this->user_id === null;
}

public function isCustom(): bool
{
    return $this->user_id !== null;
}
```

Add these query scopes:

```php
public function scopeSystem(Builder $query): Builder
{
    return $query->whereNull('user_id');
}

public function scopeOwnedBy(Builder $query, User $user): Builder
{
    return $query->where('user_id', $user->id);
}
```

Add the imports `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Database\Eloquent\Builder`, and `App\Models\User`.

### `App\Models\User` (modify)

Add one relation:

```php
public function routines(): HasMany
{
    return $this->hasMany(Routine::class);
}
```

Add the imports `Illuminate\Database\Eloquent\Relations\HasMany` and `App\Models\Routine`.

### `Database\Factories\RoutineFactory` (modify)

Add a state for custom routines:

```php
public function custom(User $user): static
{
    return $this->state(fn (): array => [
        'user_id' => $user->id,
    ]);
}
```

Add the import `App\Models\User`.

The default factory state stays system. It has no `user_id`.

## Authorization

Create one policy: `app/Policies/RoutinePolicy.php`.

Laravel auto-discovers this policy. The model name and the policy name match the convention.

```php
class RoutinePolicy
{
    public function view(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return true;
        }

        return $user->id === $routine->user_id;
    }

    public function update(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return $user->can('routines.update');
        }

        return $user->id === $routine->user_id;
    }

    public function delete(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return $user->can('routines.delete');
        }

        return $user->id === $routine->user_id;
    }
}
```

Rules:

- System routines are visible to everyone.
- A user updates or deletes only their own custom routine.
- Staff update or delete system routines with the matching permission.
- Staff do not manage a user's custom routines.
- The superuser gate bypass applies to this policy. A superuser passes every check.

## Routes

### Web routes

Add these routes to `routes/web.php`. They use `auth` only. No permission is required.

```php
Route::middleware('auth')->group(function () {
    Route::get('/custom-routines', [CustomRoutineController::class, 'index'])->name('custom-routines.index');
    Route::get('/custom-routines/create', [CustomRoutineController::class, 'create'])->name('custom-routines.create');
    Route::get('/custom-routines/{routine}', [CustomRoutineController::class, 'show'])->name('custom-routines.show');
    Route::get('/custom-routines/{routine}/edit', [CustomRoutineController::class, 'edit'])->name('custom-routines.edit');
});
```

Register the `create` route before the `{routine}` route.

The existing `/routines` routes do not change. They keep their `permission_redirect` middleware. They now show only system routines because the index and detail are scoped to system content.

### API routes

Add these routes to `routes/api.php`:

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/custom-routines', [CustomRoutineApiController::class, 'index'])->name('api.custom-routines.index');
    Route::post('/custom-routines', [CustomRoutineApiController::class, 'store'])->name('api.custom-routines.store');
    Route::get('/custom-routines/{routine}', [CustomRoutineApiController::class, 'show'])->name('api.custom-routines.show');
    Route::put('/custom-routines/{routine}', [CustomRoutineApiController::class, 'update'])->name('api.custom-routines.update');
    Route::delete('/custom-routines/{routine}', [CustomRoutineApiController::class, 'destroy'])->name('api.custom-routines.destroy');
});
```

The existing public routes do not change their paths. Their behavior changes to system-only.

Route model binding: `getRouteKeyName()` returns `uuid`. Every `{routine}` route parameter now resolves the routine by UUID instead of ID. This applies to the web routes and the API routes.

### Endpoint summary

| Method | Path | Authentication | Owner control | Purpose |
| --- | --- | --- | --- | --- |
| `GET` | `/api/routines` | None | No | Return system routines only, paginated. |
| `GET` | `/api/routines/{uuid}` | None | No | Return one system routine by UUID. `404` for a custom routine. |
| `GET` | `/api/custom-routines` | Bearer token | Yes | Return the user's custom routines, paginated. |
| `POST` | `/api/custom-routines` | Bearer token | Yes | Create a custom routine owned by the user. |
| `GET` | `/api/custom-routines/{uuid}` | Bearer token | Yes | Return one of the user's custom routines by UUID. |
| `PUT` | `/api/custom-routines/{uuid}` | Bearer token | Yes | Update one of the user's custom routines by UUID. |
| `DELETE` | `/api/custom-routines/{uuid}` | Bearer token | Yes | Delete one of the user's custom routines by UUID. |

## Controllers

### `RoutineApiController` (modify)

Change `index()` to return system routines only:

```php
$routines = Routine::query()
    ->system()
    ->orderBy('name')
    ->paginate();
```

Change `show()` to return only system routines. The routine resolves by UUID through `getRouteKeyName()`. Return `404` for a custom routine:

```php
public function show(Routine $routine): RoutineResource
{
    abort_unless($routine->isSystem(), Response::HTTP_NOT_FOUND);

    return new RoutineResource($routine->load('exercises'));
}
```

### `CustomRoutineApiController` (new)

File: `app/Http/Controllers/CustomRoutineApiController.php`.

Methods:

- `index()` — return the authenticated user's custom routines, paginated, ordered by name. Use `Routine::ownedBy($request->user())`.
- `store(StoreRoutineRequest $request)` — create a custom routine. Set `user_id` to `$request->user()->id`. Sync the validated exercises. Return `201`.
- `show(Request $request, Routine $routine)` — return the routine with its exercises. The routine resolves by UUID. Return `404` when it is not the user's custom routine.
- `update(UpdateRoutineRequest $request, Routine $routine)` — update the routine and sync its exercises. Return `404` when it is not the user's custom routine.
- `destroy(Request $request, Routine $routine)` — delete the routine. Return `204`.

Use this ownership check in `show`, `update`, and `destroy`:

```php
abort_unless($routine->isCustom() && $routine->user_id === $request->user()->id, 404);
```

This returns `404` for a system routine or another user's custom routine. The routine resolves by UUID through `getRouteKeyName()`.

### `CustomRoutineController` (new)

File: `app/Http/Controllers/CustomRoutineController.php`.

Methods (page rendering only):

- `index()` — render `custom-routines.index`.
- `create()` — render `custom-routines.create`.
- `show(Request $request, Routine $routine)` — return `404` when it is not the user's custom routine, then render `custom-routines.show` with `exercises` loaded.
- `edit(Request $request, Routine $routine)` — return `404` when it is not the user's custom routine, then render `custom-routines.edit`.

Use the same ownership check as the API controller in `show` and `edit`.

## Validation Rules

### `StoreRoutineRequest` (modify)

File: `app/Http/Requests/StoreRoutineRequest.php`.

Scope the `name` uniqueness to the owner: `Rule::unique('routines', 'name')->where('user_id', $this->user()->id)`. This lets different users use the same routine name.

Keep the rules for `description` and the `exercises` array uniqueness. Change the `exercises.*` rule to an ownership-aware rule:

```php
'exercises.*' => [
    'integer',
    Rule::exists('exercises', 'id')->where(function ($query): void {
        $query->whereNull('user_id')
            ->orWhere('user_id', $this->user()?->id);
    }),
],
```

This rule accepts a system exercise or an exercise owned by the current user. It rejects another user's custom exercise.

`authorize()` returns `true`. Ownership is enforced by the controller.

### `UpdateRoutineRequest` (modify)

File: `app/Http/Requests/UpdateRoutineRequest.php`.

Extend `StoreRoutineRequest`. Ignore the current routine ID in the unique `name` check, keeping the `where('user_id', $this->user()->id)` scope. The `exercises.*` rule is inherited.

### Routine exercise rules summary

| Field | Rules |
| --- | --- |
| `name` | required, string, max 255, unique among the owner's routines: `Rule::unique('routines', 'name')->where('user_id', $this->user()->id)` |
| `description` | nullable, string |
| `exercises` | array, no duplicate values |
| `exercises.*` | integer, exists in `exercises.id`, and is a system exercise or owned by the current user |

## Resource

### `RoutineResource` (modify)

File: `app/Http/Resources/RoutineResource.php`.

Add two fields to the array:

```php
'uuid' => $this->uuid,
'is_custom' => $this->isCustom(),
```

Do not expose `user_id`.

## Frontend

### Livewire components

#### Existing `routine-index` (modify)

File: `resources/views/components/routines/⚡routine-index.blade.php`.

Change the `routines()` computed method to return system routines only:

```php
return Routine::query()
    ->system()
    ->when($this->search, ...)
    ->orderBy('name')
    ->paginate(10)
    ->withQueryString();
```

This keeps the admin dashboard showing only system routines.

#### Existing `routine-form` (modify)

File: `resources/views/components/routines/⚡routine-form.blade.php`.

This form creates and edits system routines. Change the `exercises()` computed method to show system exercises only:

```php
return Exercise::query()
    ->system()
    ->when($this->search, ...)
    ->orderBy('name')
    ->paginate(10)
    ->withQueryString();
```

This stops staff from adding a custom exercise to a system routine.

Change the `name` validation rule to scope to system routines only:

```php
Rule::unique('routines', 'name')->whereNull('user_id')->ignore($this->routine?->id)
```

This stops a user's custom routine from blocking a system routine with the same name.

The form does not set `user_id`, so the column stays NULL.

#### New `custom-routine-index` (new)

File: `resources/views/components/custom-routines/⚡custom-routine-index.blade.php`.

Lists the authenticated user's custom routines only. Add search, pagination, and a delete action. Use `Routine::ownedBy(auth()->user())`.

The `delete()` method authorizes ownership:

```php
public function delete(int $id): void
{
    $routine = Routine::query()
        ->ownedBy(auth()->user())
        ->findOrFail($id);

    $this->authorize('delete', $routine);

    $routine->delete();

    $this->dispatch('custom-routine-deleted');
}
```

#### New `custom-routine-form` (new)

File: `resources/views/components/custom-routines/⚡custom-routine-form.blade.php`.

Shares the same fields and drag-and-drop ordering as the system routine form. Differences:

- The exercise picker shows system exercises plus the current user's custom exercises:

```php
return Exercise::query()
    ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', auth()->id()))
    ->when($this->search, ...)
    ->orderBy('name')
    ->paginate(10)
    ->withQueryString();
```

- The `selectedExercises.*` validation rule uses the ownership-aware rule from `StoreRoutineRequest`.
- The `name` rule scopes uniqueness to the owner: `Rule::unique('routines', 'name')->where('user_id', auth()->id())->ignore($this->routine?->id)`. This lets different users use the same routine name.
- `save()` sets `user_id` to `auth()->id()` on create.
- `save()` authorizes `update` with the model for edit mode.

```php
public function save(): void
{
    if ($this->routine instanceof Routine) {
        $this->authorize('update', $this->routine);
    }

    $validated = $this->validate();

    $attributes = [
        'name' => $validated['name'],
        'description' => $validated['description'] ?: null,
    ];

    if ($this->routine instanceof Routine) {
        $this->routine->update($attributes);
    } else {
        $this->routine = Routine::query()->create([
            ...$attributes,
            'user_id' => auth()->id(),
        ]);
    }

    $this->routine->syncExercises($validated['selectedExercises'] ?? []);

    $this->redirectRoute('custom-routines.index', navigate: true);
}
```

### Blade wrapper pages (new)

- `resources/views/custom-routines/index.blade.php` — renders `<livewire:custom-routines.custom-routine-index />`.
- `resources/views/custom-routines/create.blade.php` — renders `<livewire:custom-routines.custom-routine-form />`.
- `resources/views/custom-routines/edit.blade.php` — renders `<livewire:custom-routines.custom-routine-form :routine="$routine" />`.
- `resources/views/custom-routines/show.blade.php` — shows the routine details and its exercises.

### Navigation (modify)

File: `resources/views/components/dashboard/layout.blade.php`.

Add one navigation item for every authenticated user:

```php
$navigation[] = ['label' => 'My Routines', 'route' => 'custom-routines.index', 'active' => request()->routeIs('custom-routines.*')];
```

Place it after the "Routines" item. This item has no permission check.

## Routine Integration

A custom routine links exercises through the existing `exercise_routine` pivot table.

Allowed combinations:

- System exercise in a custom routine: allowed.
- The owner's custom exercise in a custom routine: allowed.
- Another user's custom exercise in a custom routine: rejected.

A system routine links only system exercises. Staff cannot add a custom exercise to a system routine.

Ownership validation is enforced in two places:

- The `exercises.*` validation rule in `StoreRoutineRequest` and `UpdateRoutineRequest`.
- The custom routine form's validation rule.

Existing `exercise_routine` rows stay valid. No pivot data changes.

## Security

- Never accept a client-supplied `user_id`. Always set `user_id` from `auth()->id()`.
- Resolve custom resources by UUID within `ownedBy()` so a non-owned resource returns `404` and prevents IDOR.
- Enforce ownership with the policy in controllers and Livewire actions.
- Validate exercise ownership with the ownership-aware `exists` rule.
- Keep the `exercise_routine` unique index to prevent duplicate links.
- Keep the composite unique `(user_id, name)` index.
- Keep the unique `uuid` index.
- The `cascadeOnDelete` rules keep the database consistent.

## Testing Strategy

Create `tests/Feature/CustomRoutineApiTest.php`:

- A user can create a custom routine with system exercises.
- A user can create a custom routine with their own custom exercises.
- Two different users can create custom routines with the same name.
- One user cannot create two custom routines with the same name (expect `422`).
- A user cannot add another user's custom exercise to their routine (expect `422`).
- A user can list their own custom routines.
- A user can update and delete their own custom routine.
- A user cannot update or delete another user's custom routine (expect `404`).
- `GET /api/routines` returns system routines only.
- `GET /api/routines/{uuid}` returns the system routine by UUID.
- `GET /api/routines/{uuid}` returns `404` for a custom routine.
- `GET /api/custom-routines/{uuid}` returns the user's custom routine by UUID.

Extend `tests/Feature/Models/RoutineTest.php`:

- `isSystem()` and `isCustom()` return the correct value.
- `scopeSystem()` returns only system rows.
- `scopeOwnedBy()` returns only the user's rows.
- Every routine receives a unique `uuid`.
- `getRouteKeyName()` returns `uuid`.

Create `tests/Feature/Policies/RoutinePolicyTest.php`:

- The owner can view, update, and delete their custom routine.
- A non-owner cannot view, update, or delete another user's custom routine.
- Staff can update and delete system routines with the matching permission.

Create `tests/Feature/Livewire/CustomRoutineFormTest.php` and `tests/Feature/Livewire/CustomRoutineIndexTest.php`:

- A user can create, edit, and delete their own custom routine.
- A user cannot edit or delete another user's custom routine.
- The exercise picker shows system exercises and the user's custom exercises.
- The exercise picker hides another user's custom exercises.

Extend `tests/Feature/RoutineManagementTest.php`:

- The admin routine index shows only system routines.

## Implementation Phases

### Phase 1 — Database

1. Create the `add_user_id_to_routines_table` migration.
2. Create the `add_uuid_to_routines_table` migration.
3. Run `php artisan migrate`.

### Phase 2 — Models

1. Update `App\Models\Routine` with `user_id`, `user()`, `isSystem()`, `isCustom()`, `scopeSystem()`, `scopeOwnedBy()`, the `HasUuids` trait, and `getRouteKeyName()`.
2. Update `App\Models\User` with `routines()`.
3. Update `RoutineFactory` with the `custom()` state.

### Phase 3 — Policy

1. Create `app/Policies/RoutinePolicy.php`.

### Phase 4 — Resources and requests

1. Update `RoutineResource` with `is_custom`.
2. Update `StoreRoutineRequest` with the ownership-aware `exercises.*` rule.
3. Update `UpdateRoutineRequest` (inherits the rule).

### Phase 5 — API

1. Update `RoutineApiController` to return system only.
2. Create `CustomRoutineApiController`.
3. Update `routes/api.php` with the custom routine routes.

### Phase 6 — Frontend

1. Update the `routine-index` component to show system only.
2. Update the `routine-form` component to show system exercises only.
3. Create the `custom-routine-index` and `custom-routine-form` components.
4. Create the four Blade wrapper pages.
5. Update the dashboard layout navigation.

### Phase 7 — Web routes

1. Create `CustomRoutineController`.
2. Add the `/custom-routines` routes to `routes/web.php`.

### Phase 8 — Tests

1. Add and extend the tests listed above.

### Phase 9 — Verification

1. Run `php artisan test --compact`.
2. Run `vendor/bin/pint --dirty --format agent`.
3. Run `vendor/bin/phpstan analyse`.
4. Run `npm run build`.
5. Update `docs/API.md`, `docs/AUTHORIZATION.md`, `docs/ARCHITECTURE.md`, and `docs/CHANGELOG.md`.

## Risks and Backward Compatibility

- `GET /api/routines` now returns system routines only. After the migration every existing routine is a system routine, so no data is lost.
- `GET /api/routines/{uuid}` returns `404` for a custom routine. Mobile clients must use the custom endpoints for user content.
- The composite unique `(user_id, name)` index lets different users use the same routine name. It keeps names unique per owner.

## Known Limitations

- System routine name uniqueness is enforced in the admin form only, not by the database.
- Staff cannot manage user custom routines. They manage only system routines.

## Future Improvements

- Database-enforced system routine name uniqueness via a generated scope column.
- API search filters for custom routines.
