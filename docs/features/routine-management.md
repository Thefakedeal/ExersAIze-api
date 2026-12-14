# Routine Management

## Status

**Phase 1 complete — existing implementation inspected; plan prepared; awaiting approval for optional gap closure.**

This document is the Phase 1 deliverable. It records the inspection findings, the current implementation state, and the proposed remaining work. No application code, migrations, routes, or tests were changed during this phase.

**Important finding:** the repository already contains a working Routine module (system routines and user-owned custom routines), including database tables, API endpoints, web pages, permissions, ownership policies, tests, and Exercise liking. The task's core requirements are largely implemented. The plan below therefore focuses on verifying the current behavior and closing the remaining gaps rather than rebuilding the module.

## 1. Feature Overview

A Routine groups reusable Exercises into an ordered many-to-many collection.

The current implementation has two routine types:

- **System routines** (`user_id` is `NULL`): managed by staff through the permission-gated `/routines` pages; exposed through a public, read-only API at `/api/routines`.
- **Custom routines** (`user_id` set): owned by one user; managed through authenticated `/custom-routines` pages and authenticated CRUD API endpoints at `/api/custom-routines`.

Both types use the same `routines` table and `exercise_routine` pivot table.

The feature includes:

- `Routine` and `Exercise` many-to-many relationships.
- Ordered exercises via an `exercise_routine.position` pivot column.
- Duplicate-association prevention through a composite unique index.
- Paginated routine APIs and paginated web indexes.
- Permission-gated system routine management.
- Owner-gated custom routine management.
- Livewire 4 create/edit forms with searchable, paginated exercise pickers, selection/removal, and drag-and-drop ordering.
- Exercise liking/unliking through a shared `exercise_likes` table and reusable Livewire like button.
- UUID route binding and UUID-based API identity for routines and exercises.

## 2. Existing Exercise Module Analysis

### 2.1 Models and database

`App\Models\Exercise` now includes:

- `HasFactory` and `HasUuids`.
- `uniqueIds(): ['uuid']`, so the integer primary key remains while UUIDs are generated.
- `getRouteKeyName(): 'uuid'`.
- Ownership: nullable `user_id`, `isSystem()`, `isCustom()`, `scopeSystem()`, `scopeOwnedBy()`.
- `user()` belongs-to relation.
- `likers(): BelongsToMany` through `exercise_likes`.
- `routines(): BelongsToMany`.
- Existing casts for `exercise_type`, `category`, `track_options`, `primary_muscle`, and `secondary_muscles`.
- `equipment(): BelongsToMany` through `equipment_exercise`, plus `syncEquipment()`.

`Exercise` is fillable for `name`, `description`, `exercise_type`, `category`, `track_options`, `primary_muscle`, `secondary_muscles`, and `user_id`.

The `exercises` table has `id`, `uuid`, nullable `user_id`, `name`, `description`, `exercise_type`, `category`, JSON `track_options`, `primary_muscle`, JSON `secondary_muscles`, and timestamps. Name uniqueness is scoped per owner through `(user_id, name)`; system exercise name uniqueness is enforced in the admin form only. The related `equipment` and `equipment_exercise` tables provide the equipment many-to-many.

`App\Models\User` has:

- `exercises(): HasMany` for custom exercises.
- `likedExercises(): BelongsToMany` through `exercise_likes`.
- `routines(): HasMany` for custom routines.
- Existing Sanctum and Spatie traits.

### 2.2 Exercise API and web

- `GET /api/exercises` returns system exercises only, ordered by name.
- `GET /api/exercises/{uuid}` returns a system exercise; custom exercises return `404`.
- `ExerciseResource` exposes `uuid`, `is_custom`, the category/muscle/equipment fields, and does not expose `user_id`.
- Authenticated custom exercise CRUD exists at `/api/custom-exercises` (API-only; the custom exercise web UI was removed).
- Staff exercise pages remain at `/exercises` with `exercises.*` permissions.
- Livewire components: `⚡exercise-index`, `⚡exercise-form`, and the shared `⚡exercise-like-button`.

### 2.3 Reusable patterns

The Routine module reuses:

- `Illuminate\Database\Eloquent\Attributes\Fillable`.
- `HasUuids` with a secondary `uuid` column.
- Backed enums and `Rule::enum` where applicable.
- Eloquent API Resources and Form Requests.
- Spatie permissions plus `permission_redirect` for staff web routes.
- Owner-scoped policies for custom content.
- Livewire 4 SFC components and existing Tailwind design tokens.
- The existing dashboard layout and navigation.
- The existing `exercise_likes` relation and like button.

### 2.4 Findings that affect the Routine module

1. **Routine module already exists.** System and custom routine models, migrations, controllers, requests, resources, policies, routes, views, components, and tests are present.
2. **The system routine API is intentionally read-only.** Public staff-managed system routines are exposed through `GET /api/routines` and `GET /api/routines/{uuid}` only. CRUD for routines is exposed through the authenticated custom routine API instead.
3. **Custom routine forms do not currently render the like button.** The staff system routine form includes the reusable Exercise like button and eager-loaded like state. The custom routine form's exercise picker shows only a checkbox and the exercise name; it does not show like/unlike controls. This is the clearest task gap if the liking requirement applies to all routine create/edit pages.
4. **System routines use permissions; custom routines use ownership.** System routine web pages are gated by `routines.view`, `routines.create`, `routines.update`, and `routines.delete`. Custom routine routes require authentication and enforce ownership through `RoutinePolicy` plus explicit owner checks. This is a deliberate split.
5. **Routine status is derived from ownership.** `user_id === null` means system; any user ID means custom.
6. **No new architectural layer exists.** Logic remains in controllers and Livewire components; there is no service or repository layer.
7. **The feature documentation is partially stale.** `docs/features/custom-routine-management.md` is marked Implemented but its "Current Structure" section still describes the pre-implementation state (no `user_id`, no policy, read-only API). That documentation should be refreshed during the remaining work.

## 3. Proposed Architecture

The current architecture should be retained. No new pattern or dependency is needed.

For the remaining work, two approaches are possible depending on product intent:

### Option A — Accept the current system/custom split (recommended)

- Keep public `/api/routines` read-only.
- Treat `/api/custom-routines` as the authenticated CRUD API for routine ownership.
- Close the UI gap by adding Exercise like/unlike to the custom routine form so every routine create/edit experience supports selection and liking independently.
- Refresh the stale routine documentation and verify the full suite.

### Option B — Add system routine CRUD to the public API namespace

- Add `POST`, `PUT/PATCH`, and `DELETE` to `RoutineApiController` behind `auth:sanctum` and `routines.create` / `routines.update` / `routines.delete`.
- Keep system routine index/show public.
- Add API tests and update the documented contract.

Option B is a material API/product decision. It should not be implemented without approval because the current design deliberately separates system content (staff web management, public read API) from custom content (authenticated CRUD API).

## 4. Database Schema and Relationships

### 4.1 Current `routines` table

Created by `2026_12_02_203743_create_routines_table.php`, then extended by the user/UUID migrations:

| Column | Type | Notes |
| --- | --- | --- |
| `id` | big integer, primary key | Auto-increment |
| `uuid` | UUID, unique, nullable during backfill | Generated by `HasUuids` for new rows; route key |
| `user_id` | foreign key to `users.id`, nullable, cascade delete | `NULL` = system routine; set = custom routine owner |
| `name` | string(255) | Unique per owner via `(user_id, name)`; system uniqueness enforced in the staff form |
| `description` | text, nullable | Optional |
| `created_at` | timestamp, nullable | Laravel timestamps |
| `updated_at` | timestamp, nullable | Laravel timestamps |

### 4.2 Current `exercise_routine` pivot table

Created by `2026_12_02_203744_create_exercise_routine_table.php` and extended by `2026_12_02_205603_add_position_to_exercise_routine_table.php`:

| Column | Type | Notes |
| --- | --- | --- |
| `routine_id` | foreign key to `routines.id` | Cascade delete |
| `exercise_id` | foreign key to `exercises.id` | Cascade delete |
| `position` | unsigned integer, default 0 | Preserves routine order |

There is a composite unique index on `(routine_id, exercise_id)`, preventing duplicate exercise associations. Deleting a routine cascades to its pivot rows; deleting an exercise cascades to every routine link.

### 4.3 Current `exercise_likes` table

Created by `2026_12_09_063110_create_exercise_likes_table.php`:

| Column | Type | Notes |
| --- | --- | --- |
| `user_id` | foreign key to `users.id` | Cascade delete |
| `exercise_id` | foreign key to `exercises.id` | Cascade delete |

Composite unique index on `(user_id, exercise_id)` prevents duplicate likes.

### 4.4 Relationships

```php
// App\Models\Routine
public function user(): BelongsTo
public function exercises(): BelongsToMany // withPivot('position'), ordered by position then exercise_id
public function syncExercises(array $exerciseIds): void // syncs IDs and writes positions

// App\Models\Exercise
public function user(): BelongsTo
public function routines(): BelongsToMany
public function likers(): BelongsToMany // exercise_likes

// App\Models\User
public function exercises(): HasMany
public function routines(): HasMany
public function likedExercises(): BelongsToMany // exercise_likes
```

### 4.5 Query efficiency

- System routine API index: `Routine::query()->system()->withCount('exercises')->orderBy('name')->paginate(15)`, so exercises are not loaded.
- System routine API show: loads exercises and the exercise count.
- Custom routine API index: `Routine::query()->ownedBy($user)->orderBy('name')->paginate()`, without exercise payloads.
- Custom routine API show/update/create: loads exercises after the write/read.
- Web index: `withCount('exercises')`, pagination, search.
- Web detail: `load('exercises')` before rendering.
- Web form: paginated exercise catalog with `withCount('likers')` and `withExists` for the current user's like state on the staff form, avoiding per-row queries.
- Custom web form: paginated system + owned custom exercise catalog; currently no like state query.

## 5. API Endpoints

### 5.1 Current endpoints

| Method | Path | Controller | Auth | Purpose |
| --- | --- | --- | --- | --- |
| `GET` | `/api/routines` | `RoutineApiController@index` | Public | Paginated system routines, ordered by name, with `exercise_count`, no exercises |
| `GET` | `/api/routines/{routine}` | `RoutineApiController@show` | Public | System routine detail with ordered exercises; `404` for custom routines |
| `GET` | `/api/custom-routines` | `CustomRoutineApiController@index` | `auth:sanctum` | Paginated routines owned by the requester |
| `POST` | `/api/custom-routines` | `CustomRoutineApiController@store` | `auth:sanctum` | Create a custom routine and sync exercises |
| `GET` | `/api/custom-routines/{routine}` | `CustomRoutineApiController@show` | `auth:sanctum` + owner | Custom routine detail with exercises; `404` for non-owned/system |
| `PUT` | `/api/custom-routines/{routine}` | `CustomRoutineApiController@update` | `auth:sanctum` + owner | Update and synchronize exercises |
| `DELETE` | `/api/custom-routines/{routine}` | `CustomRoutineApiController@destroy` | `auth:sanctum` + owner | Delete routine; pivot rows cascade |

Route model binding uses the routine UUID.

### 5.2 Requirement mapping

| Task requirement | Current coverage |
| --- | --- |
| Paginated index without unnecessary exercises | `GET /api/routines` and `GET /api/custom-routines` both paginate; neither loads exercises in the list |
| Show with associated exercises | Both detail endpoints eager-load exercises and preserve order |
| Create with exercise IDs | `POST /api/custom-routines` accepts `exercises` IDs and syncs them |
| Update and synchronize | `PUT /api/custom-routines` updates and `syncExercises()` |
| Delete and handle pivot records | `DELETE /api/custom-routines`; FK cascade removes pivot rows |
| Authentication and authorization | Custom endpoints require Sanctum and ownership; system reads are public by design |

The only ambiguity is whether the task expects write operations on `/api/routines` itself. If so, that is the main API gap; currently writes live under `/api/custom-routines`.

### 5.3 Status codes

| Outcome | Status |
| --- | --- |
| List/show/update success | `200 OK` |
| Create success | `201 Created` |
| Delete success | `204 No Content` |
| Validation failure | `422 Unprocessable Entity` |
| Missing/invalid token | `401 Unauthorized` |
| Non-owned/system routine on custom endpoint | `404 Not Found` |
| Missing system routine | `404 Not Found` |
| Write attempt on system routine API | `405 Method Not Allowed` |

## 6. Request and Response Structures

### 6.1 Current create/update request

`StoreRoutineRequest` and `UpdateRoutineRequest` validate:

| Field | Rules |
| --- | --- |
| `name` | Required string, max 255; unique per owner (`user_id` scope); update ignores the current routine |
| `description` | Nullable string |
| `exercises` | Array; closure rejects duplicate values |
| `exercises.*` | Integer; `exists:exercises,id` limited to system exercises or exercises owned by the requester |

`UpdateRoutineRequest::authorize()` returns `404` before validation when the bound routine is not a custom routine owned by the requester. The controllers also call `ensureOwned()` and `Gate::authorize()`.

### 6.2 Current routine resource

`RoutineResource` returns:

```json
{
  "id": 1,
  "uuid": "01930f4b-...",
  "is_custom": true,
  "name": "Morning Strength",
  "description": "A user-created routine.",
  "exercise_count": 2,
  "created_at": "2026-12-13T10:00:00.000000Z",
  "updated_at": "2026-12-13T10:00:00.000000Z",
  "exercises": [
    {
      "uuid": "01930f4c-...",
      "is_custom": false,
      "name": "Bench Press",
      "description": "Barbell horizontal press on a flat bench.",
      "exercise_type": "weighted",
      "category": "strength",
      "track_options": ["reps"],
      "primary_muscle": "chest",
      "secondary_muscles": ["triceps", "shoulders"],
      "equipment": [
        { "id": 2, "name": "Barbell" },
        { "id": 8, "name": "Bench" }
      ],
      "created_at": "2026-11-29T10:00:00.000000Z",
      "updated_at": "2026-11-29T10:00:00.000000Z"
    }
  ]
}
```

- `exercise_count` uses `whenCounted('exercises')`.
- `exercises` uses `whenLoaded('exercises')`; list responses omit the key.
- Nested exercises use the existing `ExerciseResource` shape (UUID-based, no numeric `id`, no `user_id`).
- `RoutineResource` currently still exposes the numeric routine `id` alongside `uuid`. This differs from the exercise resource, which hides the numeric ID. It is documented current behavior, but it is a potential consistency/security decision to confirm.

### 6.3 Status/response examples

- Create request: `POST /api/custom-routines` with `name`, optional `description`, and `exercises` array.
- Create response: `201 Created` with the routine resource including ordered exercises.
- Update request: `PUT /api/custom-routines/{uuid}` with the same fields; `exercises` replaces the entire association set and order.
- Delete response: `204 No Content`.

## 7. Authentication and Authorization

### 7.1 System routines

- Web routes `/routines` use `auth` plus `permission_redirect:routines.view/create/update` as appropriate.
- Livewire actions call `$this->authorize(...)` and reject non-system routines with `404`.
- `RoutinePolicy` handles system visibility/update/delete through `routines.*` permissions.
- The `superuser` gate bypass applies.

### 7.2 Custom routines

- Web routes `/custom-routines` use `auth` only.
- API routes use `auth:sanctum`.
- Ownership is enforced by `RoutinePolicy` plus explicit `ensureOwned()` checks:
  - System routine: `404` on custom endpoints.
  - Another user's custom routine: `404` to avoid resource disclosure.
- `user_id` is never accepted from request input; creation uses `$user->routines()->create(...)`.
- A user can attach only system exercises or their own custom exercises.

### 7.3 Permissions

`RolesAndPermissionsSeeder` creates:

- `routines.view`
- `routines.create`
- `routines.update`
- `routines.delete`

Role grants:

| Role | Routines |
| --- | --- |
| `admin` | View, create, update, delete |
| `moderator` | View, update |
| `superuser` | All current permissions via sync and gate bypass |
| Role-less user | No system routine access; custom routines remain available through authentication |

## 8. Web Pages and Components

### 8.1 Current system routine pages

- `GET /routines` → `resources/views/routines/index.blade.php` → `livewire:routines.routine-index`
  - Search, pagination (10 per page), exercise count, permission-gated view/edit/delete.
- `GET /routines/create` → `resources/views/routines/create.blade.php` → `livewire:routines.routine-form`
- `GET /routines/{routine}` → `resources/views/routines/show.blade.php`
  - Description, ordered exercises linked to `exercises.show`, edit action.
- `GET /routines/{routine}/edit` → `resources/views/routines/edit.blade.php` → `livewire:routines.routine-form :routine`

### 8.2 Current custom routine pages

- `GET /custom-routines` → `livewire:custom-routines.custom-routine-index`
  - Owner-only list, search, pagination, views/edit/delete.
- `GET /custom-routines/create` → `livewire:custom-routines.custom-routine-form`
- `GET /custom-routines/{routine}` → `resources/views/custom-routines/show.blade.php`
  - Description, ordered exercises, edit action.
- `GET /custom-routines/{routine}/edit` → `livewire:custom-routines.custom-routine-form :routine`

### 8.3 Current form behavior

Both forms:

- Prefill name, description, and selected exercise IDs on edit.
- Paginate and search the exercise picker.
- Preserve selections when the search filter changes.
- Support removing selected exercises.
- Use `wire:sort` for drag-and-drop order.
- Reject duplicate/unknown exercise IDs.
- Use owner-scoped or system-scoped name uniqueness as appropriate.
- Open a database transaction in the staff form for routine + exercise synchronization.

### 8.4 Navigation

The dashboard layout currently includes:

- `Exercises` when `exercises.view` is granted.
- `Routines` when `routines.view` is granted.
- `My Routines` for every authenticated user.
- `Home`.

(The former `My Exercises` item was removed with the custom exercise web UI.)

## 9. Exercise Selection and Liking

### 9.1 Current selection behavior

Selection state is the `selectedExercises` array in the form component. Checkboxes and removal actions mutate only that array. On save, `syncExercises()` writes the pivot rows and positions.

- Staff system form: available exercises are system exercises only.
- Custom routine form: available exercises are system exercises plus the current user's custom exercises.
- Staff cannot add custom exercises to a system routine.
- A user cannot add another user's custom exercise to a custom routine.

### 9.2 Current liking behavior

- `exercise_likes` stores user/exercise likes with a unique composite index.
- `User::likedExercises()` and `Exercise::likers()` share the relation.
- `resources/views/components/exercises/⚡exercise-like-button.blade.php` handles toggle, count updates, guest `403`, unknown exercise `404`, and an `exercise-like-toggled` event.
- The staff routine form renders the like button for each available exercise with eager-loaded `likers_count` and `liked_by_current_user`, so initial rendering avoids per-row queries.
- Like state and selection state are independent; tests cover both directions.

### 9.3 Gap

The **custom routine form does not render the Exercise like button**. Its picker shows only a checkbox and exercise name. If the requirement "On both the Create and Edit Routine pages ... allow users to like and unlike exercises" applies to the user-facing custom routine pages, the remaining implementation is:

1. Add `withCount('likers')` and `withExists(['likers as liked_by_current_user' => ...])` to the custom form's exercise query.
2. Render `<livewire:exercises.exercise-like-button ...>` beside each available exercise.
3. Add custom routine form tests asserting like toggle, initial liked state, and selection/like independence.

No backend, database, or like-component change is needed; the existing Exercise liking functionality can be reused directly.

## 10. Validation and Error Handling

### 10.1 Current API validation

- `name` required on create and update; max 255; unique per owner.
- `description` nullable string.
- `exercises` optional array; duplicate values rejected with a custom message.
- `exercises.*` integer and ownership-aware `exists` rule.
- Non-owned custom routine: `404` before validation, preventing existence disclosure.
- System routine on custom endpoint: `404`.
- Missing token: `401` with Laravel's `Unauthenticated.` message.
- Duplicate names: `422` with a field error.
- Database unique indexes back up the validation.

### 10.2 Current web validation

The Livewire forms mirror the request rules with `Rule::unique` scoped to the owner or system content, `Rule::exists` for exercise IDs, duplicate-array rejection, and `$this->authorize()` / ownership checks in save/delete actions.

### 10.3 Empty and error states

- Empty routine lists show an empty-state row.
- Routine detail pages show "No exercises linked to this routine."
- Exercise pickers show "No exercises available" or "No exercises match your search."
- Delete actions use `wire:confirm`.
- Staff pages redirect unauthorized users home; custom and API resources return `404` for non-owned records.

## 11. Testing Requirements

### 11.1 Existing coverage

The repository already contains:

- `tests/Feature/RoutineApiTest.php` — public system routine index/show, pagination, ordering, exercise counts, ordered exercises, empty exercise lists, 404s, and 405 write attempts.
- `tests/Feature/CustomRoutineApiTest.php` — authentication, create/update/delete, ownership, per-owner names, duplicate exercise rejection, cross-owner `404`, system/custom separation, ordered exercises, and UUID binding.
- `tests/Feature/RoutineManagementTest.php` — admin/moderator/role-less/guest access, ordered exercises, nav visibility, and custom routine isolation.
- `tests/Feature/CustomRoutineManagementTest.php` — authenticated custom pages, guest redirects, cross-owner/system `404`, ordered exercises, and escaped content.
- `tests/Feature/Models/RoutineTest.php` — factory, both many-to-many directions, order persistence, duplicate stopping, system/custom classification, scopes, UUIDs, owner relation, and user-delete cascade.
- `tests/Feature/Policies/RoutinePolicyTest.php` — owner, non-owner, staff, and superuser policy behavior.
- `tests/Feature/Livewire/RoutineFormTest.php` — create/update, empty routines, search/pagination, selection persistence, removal, ordering, validation, permissions, and custom isolation.
- `tests/Feature/Livewire/RoutineIndexTest.php` — pagination, search, delete confirmation, authorization, and action visibility.
- `tests/Feature/Livewire/ExerciseLikeTest.php` — like/unlike counts, shared relations, guest/unknown handling, and selection/like independence.

The existing custom-routine documentation records a previous full-suite result of **178 tests passing with 752 assertions**. That result was not re-run during this Phase 1 inspection.

### 11.2 Tests required for the remaining gap

If the custom form like gap is approved:

- Extend `tests/Feature/Livewire/CustomRoutineFormTest.php` with:
  - A custom routine form renders the current user's liked state.
  - Toggling a like updates `exercise_likes` without changing `selectedExercises`.
  - Selecting/removing exercises does not change likes.

### 11.3 Verification commands for the implementation phase

```sh
php artisan test --compact tests/Feature/CustomRoutineApiTest.php
php artisan test --compact tests/Feature/RoutineApiTest.php
php artisan test --compact tests/Feature/Livewire/RoutineFormTest.php
php artisan test --compact tests/Feature/Livewire/CustomRoutineFormTest.php
php artisan test --compact tests/Feature/Livewire/ExerciseLikeTest.php
php artisan test --compact
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
npm run build
```

## 12. Implementation Sequence

### Option A — close the custom-form liking gap (recommended)

1. Update `resources/views/components/custom-routines/⚡custom-routine-form.blade.php`:
   - Add like count and current-user like state to the exercise query.
   - Render the existing `exercises.exercise-like-button` component beside each available exercise.
2. Extend `tests/Feature/Livewire/CustomRoutineFormTest.php` with like/unlike and independence tests.
3. Update `docs/features/custom-routine-management.md` to reflect the actual implemented structure (ownership, policies, API, UUIDs, likes) and remove stale pre-implementation statements.
4. Run the targeted tests, full suite, Pint, PHPStan, and `npm run build`.
5. Record the exact commands and outcomes in the implementation report.

### Option B — add system routine write API endpoints

1. Add `store`, `update`, and `destroy` to `RoutineApiController` using `StoreRoutineRequest`, `UpdateRoutineRequest`, and `$this->authorize(...)`/`Gate::authorize(...)` with `routines.create/update/delete`.
2. Register authenticated, permission-protected `POST`/`PUT/PATCH`/`DELETE` routes for `/api/routines` while leaving the public read endpoints unchanged.
3. Add API tests for permissions, validation, synchronization, deletion, and `404`/`403` behavior.
4. Update `docs/API.md` and `docs/AUTHORIZATION.md`.

Option B changes the public API contract and should only proceed after explicit approval.

### Option C — no code changes

Accept the current system/custom split and the staff-only like integration. Refresh documentation and run verification only.

## 13. Risks and Unresolved Decisions

1. **System routine API scope.** Public `/api/routines` is read-only; routine CRUD is only available through `/api/custom-routines`. If the task requires CRUD on `/api/routines`, this is a gap and requires approval.
2. **Likes on custom routine pages.** The staff system routine form supports likes; the custom routine form does not. If the requirement applies to every routine create/edit page, the custom form needs the shared like button.
3. **Permission model for custom routines.** Custom routines are governed by authentication and ownership, not Spatie `routines.*` permissions. This is intentional but should be confirmed against the task's "permission rules" wording.
4. **Numeric routine IDs in API responses.** `RoutineResource` returns both `id` and `uuid`, while `ExerciseResource` hides the numeric ID. If numeric IDs should not be exposed, remove `id` from `RoutineResource`.
5. **System routine name uniqueness.** The database composite index treats `NULL` owners as distinct, so system routine names are not database-enforced. The staff form enforces uniqueness. This matches the exercise approach but is a known limitation.
6. **Documentation drift.** `docs/features/custom-routine-management.md` contains stale "Current Structure" text. The remaining work should update it.
7. **Verification not executed in Phase 1.** The existing test count is reported by prior feature documentation, not re-run in this phase.
8. **No new dependencies or architecture.** The current implementation uses the existing Laravel, Livewire, Spatie, and Tailwind stack.

## 14. Assumptions

1. The existing system/custom routine split is intentional and should be preserved unless the user requests otherwise.
2. The task's Routine CRUD API requirement is satisfied by the authenticated `/api/custom-routines` endpoints for user-owned routines.
3. The task's Exercise liking requirement applies to the staff `/routines/create` and `/routines/{routine}/edit` pages, which already support liking. If it applies to custom routine pages too, the custom form gap should be closed.
4. System routines are staff-managed catalog content; custom routines are user-owned content.
5. No new database migration is required for the recommended remaining work.
6. No new dependencies, service layer, or policy layer are required.
7. The current Exercise functionality, public exercise API behavior, and existing tests must remain backward compatible.

## 15. Proposed File Inventory for Remaining Work

### Recommended Option A

Modified files:

- `resources/views/components/custom-routines/⚡custom-routine-form.blade.php` — add like state/count and shared like button.
- `tests/Feature/Livewire/CustomRoutineFormTest.php` — add like/unlike and independence tests.
- `docs/features/custom-routine-management.md` — refresh stale current-structure and implementation details.
- `docs/features/README.md` — ensure the routine feature records are accurately listed.

No database, API, route, model, policy, or permission changes are needed.

### Optional Option B

Modified files:

- `app/Http/Controllers/RoutineApiController.php`
- `routes/api.php`
- `tests/Feature/RoutineApiTest.php`
- `docs/API.md`, `docs/AUTHORIZATION.md`

No database or model changes are needed.
