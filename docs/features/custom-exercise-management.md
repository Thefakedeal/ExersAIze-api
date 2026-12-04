# Custom Exercise Management

## Status

Completed

## Overview

Add user-created custom exercises. Custom exercises exist beside system exercises.

A system exercise has no owner. A system exercise is managed by staff through the existing dashboard.

A custom exercise has one owner. A custom exercise is visible and manageable only by its owner.

Both kinds use the same `exercises` table.

## Motivation

Users need to create their own exercises. A user must not be able to see or change another user's exercises. Staff must keep managing system exercises without seeing user content.

## Objectives

- Let any authenticated user create a custom exercise.
- Let a user view, update, and delete only their own custom exercises.
- Keep system exercises separate from custom exercises in the admin dashboard.
- Do not let one user access another user's custom exercises.
- Keep the public API read-only for system exercises.

## Requirements

### Functional

- A custom exercise is owned by one user.
- A system exercise has no owner (`user_id` is NULL).
- A user can create a custom exercise.
- A user can list only their own custom exercises.
- A user can update only their own custom exercises.
- A user can delete only their own custom exercises.
- A user cannot access, update, or delete another user's custom exercises.
- The admin dashboard shows only system exercises.
- Staff manage system exercises through the existing `/exercises` pages.
- The public API exposes only system exercises.

### Non-functional

- Ownership is enforced on the backend. The frontend only mirrors it.
- Never accept a client-supplied `user_id`.
- Return `404 Not Found` for a custom exercise the requester does not own.
- Keep the existing permission model for system exercises.

## Current Structure

These facts come from direct inspection of the repository.

- The `exercises` table has `id`, `name` (unique), `description`, `exercise_type`, `categories`, `track_options`, and timestamps. It has no `user_id`.
- `App\Models\Exercise` is fillable with `name`, `description`, `exercise_type`, `categories`, `track_options`. It has a `routines()` relation. It has no owner.
- The exercise API is read-only and public: `GET /api/exercises` and `GET /api/exercises/{exercise}` in `app/Http/Controllers/ExerciseApiController.php`.
- The exercise web pages use `auth` and `permission_redirect`. The permissions are `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete`.
- The Livewire exercise components are `resources/views/components/exercises/⚡exercise-index.blade.php` and `resources/views/components/exercises/⚡exercise-form.blade.php`.
- The exercise validation rules live only in the Livewire form. There is no exercise `FormRequest`.
- The project has no policy classes.

## Database Changes

Create two migrations: `add_user_id_to_exercises_table` and `add_uuid_to_exercises_table`.

`up()`:

```php
Schema::table('exercises', function (Blueprint $table) {
    $table->dropUnique(['name']);
    $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
    $table->unique(['user_id', 'name']);
});
```

`down()`:

```php
Schema::table('exercises', function (Blueprint $table) {
    $table->dropUnique(['user_id', 'name']);
    $table->dropConstrainedForeignId('user_id');
    $table->unique('name');
});
```

Rules:

- `user_id` is nullable.
- `user_id` NULL means a system exercise.
- `user_id` set means a custom exercise owned by that user.
- `foreignId()` creates an index on `user_id`.
- `cascadeOnDelete` deletes a user's custom exercises when the user is deleted.
- Existing rows keep NULL `user_id`. They stay system exercises. No backfill is required.

Name uniqueness changes:

- Drop the global unique `name` index.
- Add a composite unique index on `(user_id, name)`.
- A custom exercise name is unique per owner. Different users can create exercises with the same name.
- One user cannot create two custom exercises with the same name.
- System exercises have `user_id` NULL. SQLite and MySQL treat NULL values as distinct in a unique index. The composite index does not enforce unique names for system exercises.
- Enforce system exercise name uniqueness in the admin form validation only.

### Migration: `add_uuid_to_exercises_table` (new)

`up()`:

```php
Schema::table('exercises', function (Blueprint $table) {
    $table->uuid('uuid')->nullable()->unique();
});

foreach (DB::table('exercises')->whereNull('uuid')->pluck('id') as $id) {
    DB::table('exercises')->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
}
```

`down()`:

```php
Schema::table('exercises', function (Blueprint $table) {
    $table->dropColumn('uuid');
});
```

Add the imports `Illuminate\Support\Facades\DB` and `Illuminate\Support\Str`.

Rules:

- The `uuid` column is unique and indexed.
- The backfill gives every existing exercise a UUID.
- New exercises receive a UUID from the `HasUuids` trait.

## Model Changes

### `App\Models\Exercise` (modify)

Add `user_id` to the fillable attribute.

Add the `HasUuids` trait. This trait generates a UUID for every new exercise:

```php
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Exercise extends Model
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
public function exercises(): HasMany
{
    return $this->hasMany(Exercise::class);
}
```

Add the imports `Illuminate\Database\Eloquent\Relations\HasMany` and `App\Models\Exercise`.

### `Database\Factories\ExerciseFactory` (modify)

Add a state for custom exercises:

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

Create one policy: `app/Policies/ExercisePolicy.php`.

Laravel auto-discovers this policy. The model name and the policy name match the convention.

```php
class ExercisePolicy
{
    public function view(User $user, Exercise $exercise): bool
    {
        if ($exercise->isSystem()) {
            return true;
        }

        return $user->id === $exercise->user_id;
    }

    public function update(User $user, Exercise $exercise): bool
    {
        if ($exercise->isSystem()) {
            return $user->can('exercises.update');
        }

        return $user->id === $exercise->user_id;
    }

    public function delete(User $user, Exercise $exercise): bool
    {
        if ($exercise->isSystem()) {
            return $user->can('exercises.delete');
        }

        return $user->id === $exercise->user_id;
    }
}
```

Rules:

- System exercises are visible to everyone.
- A user updates or deletes only their own custom exercise.
- Staff update or delete system exercises with the matching permission.
- Staff do not manage a user's custom exercises.
- The superuser gate bypass applies to this policy. A superuser passes every check.

## Routes

### Web routes

Add these routes to `routes/web.php`. They use `auth` only. No permission is required.

```php
Route::middleware('auth')->group(function () {
    Route::get('/custom-exercises', [CustomExerciseController::class, 'index'])->name('custom-exercises.index');
    Route::get('/custom-exercises/create', [CustomExerciseController::class, 'create'])->name('custom-exercises.create');
    Route::get('/custom-exercises/{exercise}', [CustomExerciseController::class, 'show'])->name('custom-exercises.show');
    Route::get('/custom-exercises/{exercise}/edit', [CustomExerciseController::class, 'edit'])->name('custom-exercises.edit');
});
```

Register the `create` route before the `{exercise}` route.

The existing `/exercises` routes do not change. They keep their `permission_redirect` middleware. They now show only system exercises because the index and detail are scoped to system content.

### API routes

Add these routes to `routes/api.php`:

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/custom-exercises', [CustomExerciseApiController::class, 'index'])->name('api.custom-exercises.index');
    Route::post('/custom-exercises', [CustomExerciseApiController::class, 'store'])->name('api.custom-exercises.store');
    Route::get('/custom-exercises/{exercise}', [CustomExerciseApiController::class, 'show'])->name('api.custom-exercises.show');
    Route::put('/custom-exercises/{exercise}', [CustomExerciseApiController::class, 'update'])->name('api.custom-exercises.update');
    Route::delete('/custom-exercises/{exercise}', [CustomExerciseApiController::class, 'destroy'])->name('api.custom-exercises.destroy');
});
```

The existing public routes do not change their paths. Their behavior changes to system-only.

Route model binding: `getRouteKeyName()` returns `uuid`. Every `{exercise}` route parameter now resolves the exercise by UUID instead of ID. This applies to the web routes and the API routes.

### Endpoint summary

| Method | Path | Authentication | Owner control | Purpose |
| --- | --- | --- | --- | --- |
| `GET` | `/api/exercises` | None | No | Return system exercises only. |
| `GET` | `/api/exercises/{uuid}` | None | No | Return one system exercise by UUID. `404` for a custom exercise. |
| `GET` | `/api/custom-exercises` | Bearer token | Yes | Return the user's custom exercises, paginated. |
| `POST` | `/api/custom-exercises` | Bearer token | Yes | Create a custom exercise owned by the user. |
| `GET` | `/api/custom-exercises/{uuid}` | Bearer token | Yes | Return one of the user's custom exercises by UUID. |
| `PUT` | `/api/custom-exercises/{uuid}` | Bearer token | Yes | Update one of the user's custom exercises by UUID. |
| `DELETE` | `/api/custom-exercises/{uuid}` | Bearer token | Yes | Delete one of the user's custom exercises by UUID. |

## Controllers

### `ExerciseApiController` (modify)

Change `index()` to return system exercises only:

```php
$exercises = Exercise::query()
    ->system()
    ->orderBy('name')
    ->get();
```

Change `show()` to return only system exercises. The exercise resolves by UUID through `getRouteKeyName()`. Return `404` for a custom exercise:

```php
public function show(Exercise $exercise): ExerciseResource
{
    abort_unless($exercise->isSystem(), Response::HTTP_NOT_FOUND);

    return new ExerciseResource($exercise);
}
```

### `CustomExerciseApiController` (new)

File: `app/Http/Controllers/CustomExerciseApiController.php`.

Methods:

- `index()` — return the authenticated user's custom exercises, paginated, ordered by name. Use `Exercise::ownedBy($request->user())`.
- `store(StoreExerciseRequest $request)` — create a custom exercise. Set `user_id` to `$request->user()->id`. Return `201`.
- `show(Request $request, Exercise $exercise)` — return the exercise. The exercise resolves by UUID. Return `404` when it is not the user's custom exercise.
- `update(UpdateExerciseRequest $request, Exercise $exercise)` — update the exercise. Return `404` when it is not the user's custom exercise.
- `destroy(Request $request, Exercise $exercise)` — delete the exercise. Return `204`.

Use this ownership check in `show`, `update`, and `destroy`:

```php
abort_unless($exercise->isCustom() && $exercise->user_id === $request->user()->id, 404);
```

This returns `404` for a system exercise or another user's custom exercise. The exercise resolves by UUID through `getRouteKeyName()`.

### `CustomExerciseController` (new)

File: `app/Http/Controllers/CustomExerciseController.php`.

Methods (page rendering only):

- `index()` — render `custom-exercises.index`.
- `create()` — render `custom-exercises.create`.
- `show(Request $request, Exercise $exercise)` — return `404` when it is not the user's custom exercise, then render `custom-exercises.show`.
- `edit(Request $request, Exercise $exercise)` — return `404` when it is not the user's custom exercise, then render `custom-exercises.edit`.

Use the same ownership check as the API controller in `show` and `edit`.

## Validation Rules

The custom exercise API needs `FormRequest` classes. The system exercise validation lives only in the Livewire form today.

### `StoreExerciseRequest` (new)

File: `app/Http/Requests/StoreExerciseRequest.php`.

Rules:

| Field | Rules |
| --- | --- |
| `name` | required, string, max 255, unique among the owner's exercises: `Rule::unique('exercises', 'name')->where('user_id', $this->user()->id)` |
| `description` | nullable, string |
| `exercise_type` | required, `Rule::enum(ExerciseType::class)` |
| `categories` | required, array, min 1, no duplicate values, each `Rule::enum(ExerciseCategory::class)` |
| `track_options` | required, array, min 1, no duplicate values, each `Rule::enum(ExerciseTrackOption::class)` |

`authorize()` returns `true`. Ownership is enforced by the controller.

### `UpdateExerciseRequest` (new)

File: `app/Http/Requests/UpdateExerciseRequest.php`.

Extend `StoreExerciseRequest`. Ignore the current exercise ID in the unique `name` check, keeping the `where('user_id', $this->user()->id)` scope.

## Resource

### `ExerciseResource` (modify)

File: `app/Http/Resources/ExerciseResource.php`.

Add two fields to the array:

```php
'uuid' => $this->uuid,
'is_custom' => $this->isCustom(),
```

Do not expose `user_id`.

## Frontend

### Livewire components

#### Existing `exercise-index` (modify)

File: `resources/views/components/exercises/⚡exercise-index.blade.php`.

Change the `exercises()` computed method to return system exercises only:

```php
return Exercise::query()
    ->system()
    ->when($this->search, ...)
    ->when($this->type, ...)
    ->orderBy('name')
    ->paginate(10)
    ->withQueryString();
```

This keeps the admin dashboard showing only system exercises.

#### Existing `exercise-form` (modify)

The existing form creates and edits system exercises. It is permission-gated. It does not set `user_id`, so the column stays NULL.

Change the `name` validation rule to scope to system exercises only:

```php
Rule::unique('exercises', 'name')->whereNull('user_id')->ignore($this->exercise?->id)
```

This stops a user's custom exercise from blocking a system exercise with the same name.

#### New `custom-exercise-index` (new)

File: `resources/views/components/custom-exercises/⚡custom-exercise-index.blade.php`.

Lists the authenticated user's custom exercises only. Add search, pagination, and a delete action. Use `Exercise::ownedBy(auth()->user())`.

The `delete()` method authorizes ownership:

```php
public function delete(int $id): void
{
    $exercise = Exercise::query()
        ->ownedBy(auth()->user())
        ->findOrFail($id);

    $this->authorize('delete', $exercise);

    $exercise->delete();

    $this->dispatch('custom-exercise-deleted');
}
```

#### New `custom-exercise-form` (new)

File: `resources/views/components/custom-exercises/⚡custom-exercise-form.blade.php`.

Shares the same fields and rules as the system exercise form. Differences:

- `save()` sets `user_id` to `auth()->id()` on create.
- `save()` authorizes `update` with the model for edit mode.
- On create, no permission is required.
- The `name` rule scopes uniqueness to the owner: `Rule::unique('exercises', 'name')->where('user_id', auth()->id())->ignore($this->exercise?->id)`. This lets different users use the same exercise name.

```php
public function save(): void
{
    if ($this->exercise instanceof Exercise) {
        $this->authorize('update', $this->exercise);
    }

    $validated = $this->validate();

    $attributes = [/* same as system form */];

    if ($this->exercise instanceof Exercise) {
        $this->exercise->update($attributes);
    } else {
        $this->exercise = Exercise::query()->create([
            ...$attributes,
            'user_id' => auth()->id(),
        ]);
    }

    $this->redirectRoute('custom-exercises.index', navigate: true);
}
```

### Blade wrapper pages (new)

- `resources/views/custom-exercises/index.blade.php` — renders `<livewire:custom-exercises.custom-exercise-index />`.
- `resources/views/custom-exercises/create.blade.php` — renders `<livewire:custom-exercises.custom-exercise-form />`.
- `resources/views/custom-exercises/edit.blade.php` — renders `<livewire:custom-exercises.custom-exercise-form :exercise="$exercise" />`.
- `resources/views/custom-exercises/show.blade.php` — shows the exercise details.

### Navigation (modify)

File: `resources/views/components/dashboard/layout.blade.php`.

Add one navigation item for every authenticated user:

```php
$navigation[] = ['label' => 'My Exercises', 'route' => 'custom-exercises.index', 'active' => request()->routeIs('custom-exercises.*')];
```

Place it after the "Exercises" item. This item has no permission check.

## Security

- Never accept a client-supplied `user_id`. Always set `user_id` from `auth()->id()`.
- Resolve custom resources by UUID within `ownedBy()` so a non-owned resource returns `404` and prevents IDOR.
- Enforce ownership with the policy in controllers and Livewire actions.
- Expose the UUID, not the numeric ID, in the API. The UUID hides the sequential ID.
- Keep the composite unique `(user_id, name)` index.
- Keep the unique `uuid` index.
- The `cascadeOnDelete` rule keeps the database consistent.

## Testing Strategy

Create `tests/Feature/CustomExerciseApiTest.php`:

- A user can create a custom exercise.
- `POST /api/custom-exercises` sets the owner and ignores a client-supplied `user_id`.
- Two different users can create custom exercises with the same name.
- One user cannot create two custom exercises with the same name (expect `422`).
- A user can list their own custom exercises.
- A user cannot list or see another user's custom exercises.
- A user can update and delete their own custom exercise.
- A user cannot update or delete another user's custom exercise (expect `404`).
- `GET /api/exercises` returns system exercises only.
- `GET /api/exercises/{uuid}` returns the system exercise by UUID.
- `GET /api/exercises/{uuid}` returns `404` for a custom exercise.
- `GET /api/custom-exercises/{uuid}` returns the user's custom exercise by UUID.

Extend `tests/Feature/Models/ExerciseTest.php`:

- `isSystem()` and `isCustom()` return the correct value.
- `scopeSystem()` returns only system rows.
- `scopeOwnedBy()` returns only the user's rows.
- Every exercise receives a unique `uuid`.
- `getRouteKeyName()` returns `uuid`.

Create `tests/Feature/Policies/ExercisePolicyTest.php`:

- The owner can view, update, and delete their custom exercise.
- A non-owner cannot view, update, or delete another user's custom exercise.
- Staff can update and delete system exercises with the matching permission.

Create `tests/Feature/Livewire/CustomExerciseFormTest.php` and `tests/Feature/Livewire/CustomExerciseIndexTest.php`:

- A user can create, edit, and delete their own custom exercise.
- A user cannot edit or delete another user's custom exercise.

Extend `tests/Feature/ExerciseManagementTest.php`:

- The admin exercise index shows only system exercises.

## Implementation Phases

### Phase 1 — Database

1. Create the `add_user_id_to_exercises_table` migration.
2. Create the `add_uuid_to_exercises_table` migration.
3. Run `php artisan migrate`.

### Phase 2 — Models

1. Update `App\Models\Exercise` with `user_id`, `user()`, `isSystem()`, `isCustom()`, `scopeSystem()`, `scopeOwnedBy()`, the `HasUuids` trait, and `getRouteKeyName()`.
2. Update `App\Models\User` with `exercises()`.
3. Update `ExerciseFactory` with the `custom()` state.

### Phase 3 — Policy

1. Create `app/Policies/ExercisePolicy.php`.

### Phase 4 — Resources and requests

1. Update `ExerciseResource` with `is_custom`.
2. Create `StoreExerciseRequest`.
3. Create `UpdateExerciseRequest`.

### Phase 5 — API

1. Update `ExerciseApiController` to return system only.
2. Create `CustomExerciseApiController`.
3. Update `routes/api.php` with the custom exercise routes.

### Phase 6 — Frontend

1. Update the `exercise-index` component to show system only.
2. Create the `custom-exercise-index` and `custom-exercise-form` components.
3. Create the four Blade wrapper pages.
4. Update the dashboard layout navigation.

### Phase 7 — Web routes

1. Create `CustomExerciseController`.
2. Add the `/custom-exercises` routes to `routes/web.php`.

### Phase 8 — Tests

1. Add and extend the tests listed above.

### Phase 9 — Verification

1. Run `php artisan test --compact`.
2. Run `vendor/bin/pint --dirty --format agent`.
3. Run `vendor/bin/phpstan analyse`.
4. Run `npm run build`.
5. Update `docs/API.md`, `docs/AUTHORIZATION.md`, `docs/ARCHITECTURE.md`, and `docs/CHANGELOG.md`.

## Delivered Acceptance Criteria

- Any authenticated user can create, list, view, update, and delete their own custom exercises through both the web UI and bearer-token API.
- Custom exercise collections and member actions exclude system exercises and every other user's records. Cross-owner and system-resource requests to custom endpoints return `404`.
- The existing staff `/exercises` pages and public `/api/exercises` endpoints expose system exercises only. Staff forms and delete actions also reject custom records when invoked directly.
- The public exercise API remains read-only and resolves system exercises by UUID. It returns `404` for custom exercise UUIDs.
- Custom names are unique per owner, different users may reuse a name, UUIDs are unique, and deleting a user cascades to their custom exercises.
- Client-supplied `user_id` values are ignored and never serialized. Numeric exercise IDs are no longer exposed in exercise API resources.
- Validation covers required fields, supported enum values, non-empty arrays, duplicate array values, and per-owner names for both API and Livewire writes.

## Technical Decisions

- **Secondary UUID generation:** Laravel 13's `HasUuids` trait targets the primary key by default. `Exercise::uniqueIds()` returns only `['uuid']`, so new records receive UUIDs without changing the auto-incrementing integer `id` used by the existing `exercise_routine` pivot. Existing rows are backfilled by the UUID migration.
- **UUID-only public identity:** `getRouteKeyName()` returns `uuid`, and `ExerciseResource` replaces the numeric `id` with `uuid` while adding `is_custom`. This follows the security requirement not to expose sequential exercise IDs. Nested exercise resources in routine responses use the same contract.
- **Ownership before update validation:** `UpdateExerciseRequest::authorize()` returns `404` for non-owned/system exercises before field validation. Controllers repeat the explicit owner check, preventing validation responses from revealing hidden records.
- **Relationship-based creation:** API and Livewire creation use `$user->exercises()->create(...)` with validated attributes. This assigns ownership from the authenticated user rather than request input.
- **System-content guards:** In addition to the planned index/form query changes, staff detail/edit controllers, staff form mounting/saving, and staff deletion explicitly reject custom exercises. This closes direct-request and forged-Livewire-action paths.
- **Consistent UI:** Custom pages reuse the existing dashboard layout, design tokens, responsive tables/forms, dark-mode styles, and delete confirmation. No frontend dependencies were added.

## Implementation Summary

- Added the `user_id` and `uuid` migrations, including the per-owner name index, user-delete cascade, UUID backfill, and rollback definitions. Both migrations ran successfully against the development MySQL database and the in-memory SQLite test database.
- Updated `Exercise` with ownership classification, relations, query scopes, UUID generation/binding, and mass-assignment rules; added `User::exercises()` and `ExerciseFactory::custom()`.
- Added `ExercisePolicy`, owner-scoped custom API/web controllers, `StoreExerciseRequest`, and `UpdateExerciseRequest`.
- Added authenticated custom API CRUD routes and authenticated custom web page routes. Updated public and staff exercise behavior to system-only.
- Added the custom exercise Livewire index and shared create/edit form, four Blade pages, and the "My Exercises" dashboard navigation item.
- Added and updated API, model, policy, Livewire, web-management, and routine-resource integration tests.
- Updated `docs/API.md`, `docs/AUTHORIZATION.md`, `docs/ARCHITECTURE.md`, `docs/CHANGELOG.md`, `docs/features/README.md`, and this feature record.

## Testing

Verification executed:

- `php artisan migrate --no-interaction`: both new migrations completed successfully.
- Database schema/read-only query inspection: confirmed the unique `(user_id, name)` and `uuid` indexes, cascading user foreign key, and **6/6 distinct, non-NULL UUIDs** on existing development exercises.
- Focused custom/system exercise test command covering ten test files: **73 tests passed, 310 assertions**.
- `php artisan test --compact`: **168 of 178 tests passed, 729 assertions**. The remaining **10 failures are pre-existing `RoutineApiTest` failures** for missing routine write routes and expected routine API authentication/permission behavior. The baseline before this feature had the same 10 failures (121 of 131 passing).
- `vendor/bin/pint --dirty --format agent`: completed successfully; Pint normalized method-chaining indentation in `routes/api.php`.
- `vendor/bin/phpstan analyse --memory-limit=1G`: **passed with no errors**. The default 128 MB worker limit was insufficient in this environment; the explicit memory limit resolved it. PHP also emitted a non-fatal warning that the optional PHPStan turbo extension could not be loaded.
- `npm run build`: **completed successfully**. Vite reported only the existing optional `fontaine` fallback-optimization notice.
- `php artisan route:list --path=custom-exercises --except-vendor`: confirmed all **five API and four web routes**.

Coverage added:

- `CustomExerciseApiTest`: authentication, creation and ownership assignment, ignored `user_id`, validation, per-owner names, owner-only pagination/detail/update/delete, system/custom separation, and cross-owner `404` behavior.
- `ExerciseApiTest`: public system-only list/detail, UUID resources, and custom-detail `404` behavior.
- `Models/ExerciseTest`: classification, relations, scopes, UUID generation/uniqueness, retained integer primary keys, and user-delete cascade.
- `Policies/ExercisePolicyTest`: owner/non-owner rules, staff system permissions, staff isolation from custom content, and the superuser policy bypass.
- `Livewire/CustomExerciseFormTest` and `CustomExerciseIndexTest`: create/edit/delete, validation, search, owner isolation, and system-resource rejection.
- `CustomExerciseManagementTest`: authenticated/guest page access, cross-owner/system `404` responses, and escaped user content.
- Existing staff exercise tests now verify custom records are hidden and cannot be edited/deleted through staff components or pages. Routine API resource assertions now expect exercise UUIDs.

Not verified:

- No real-browser interaction test was run; coverage is through HTTP feature tests and Livewire component tests.
- The unrelated pre-existing routine API failures remain unresolved and are outside this feature's scope.

## Risks and Backward Compatibility

- `GET /api/exercises` now returns system exercises only. After the migration every existing exercise is a system exercise, so no data is lost.
- `GET /api/exercises/{uuid}` returns `404` for a custom exercise. Mobile clients must use the custom endpoints for user content.
- Exercise resources no longer expose the sequential numeric `id`, and exercise routes no longer resolve numeric IDs. API and web clients must retain and use the `uuid` field. Nested exercise resources in routine responses follow the same serialization contract.
- The composite unique `(user_id, name)` index lets different users use the same exercise name. It keeps names unique per owner.

## Known Limitations

- System exercise name uniqueness is enforced in the admin form only, not by the database.
- Staff cannot manage user custom exercises. They manage only system exercises.

## Future Improvements

- Database-enforced system exercise name uniqueness via a generated scope column.
- API search and type filters for custom exercises.
