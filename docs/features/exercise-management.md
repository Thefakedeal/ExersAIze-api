# Exercise Management

## Status

Completed

## Overview

Introduce a reusable, content-managed `Exercise` catalog with typed vocabulary — exercise type (`strength` / `bodyweight`), targeted body-part categories, and trackable metrics — exposed read-only over the authenticated Sanctum API and managed through a Livewire 4 dashboard with granular, permission-gated CRUD.

## Motivation

The application has no exercise-domain feature yet: `app/Models` contains only `User`, and the dashboard is a skeleton. Workout routines, exercise sessions, and tracking features will all need a shared library of exercises to reference. Building that catalog now — as a standalone, reusable entity with strict validation and a consistent API — gives later features a stable foundation without re-deriving exercise vocabulary or management screens.

## Objectives

- Persist exercises with a name, optional description, exercise type, body-part categories, and tracking options.
- Enforce the supported vocabularies (type, categories, tracking options) as the single source of truth.
- Provide full CRUD for authorized dashboard users through Livewire 4.
- Provide authenticated, read-only API endpoints for mobile/API consumers.
- Keep the exercise model reusable by future workout, session, and tracking features.
- Follow existing conventions (enums, permission middleware, API resources, design tokens) with no new dependencies.

## Requirements

### Functional

- `Exercise` model with `name` (required, unique), `description` (optional), `exercise_type` (`strength` | `bodyweight`), `categories` (JSON array), and `track_options` (JSON array).
- Supported categories: `chest`, `upper_back`, `lats`, `delts`, `traps`, `lower_back`, `spinal_erector`, `biceps`, `forearms`, `triceps`, `glutes`, `quads`, `hamstrings`, `calves`, `adductors`, `abs`, `cardio`.
- Supported tracking options: `reps`, `time`, `distance`.
- `categories` and `track_options` support multiple selections and require at least one value.
- Web dashboard: index table with pagination, search by name, filter by exercise type, and view/edit/delete actions; create and edit forms with multi-select inputs, validation, and helpful errors; read-only show page; delete confirmation.
- API: `GET /api/exercises` (full list) and `GET /api/exercises/{exercise}` (detail), authenticated via Sanctum bearer tokens, read-only (no create/update/delete endpoints).

### Non-functional

- Validation rejects invalid types, unknown categories/options, empty arrays, duplicate values within arrays, and duplicate names.
- Categories and tracking options are stored and returned as arrays via model casts.
- Authorization is granular and enforced on the backend; frontend visibility only mirrors it.
- Reuse existing enums, permission middleware, API resource patterns, and Tailwind theme tokens; no new dependencies or unrelated refactoring.

## Expected Behaviour

- `GET /exercises` renders the index inside the dashboard layout; only users with `exercises.view` reach it.
- The index lists exercises in a table with name, type, categories, and tracking options; supports search, type filtering, and pagination.
- Create, edit, and delete actions appear only for users with the corresponding permission (`exercises.create`, `exercises.update`, `exercises.delete`).
- Create and edit share one Livewire form; edit prepopulates the current values.
- Submitting invalid data (duplicate name, invalid type/category/option, empty or duplicated arrays) re-renders the form with field-level errors.
- Delete asks for confirmation before removing the record.
- `GET /api/exercises` and `GET /api/exercises/{exercise}` require a valid bearer token; unauthenticated requests return `401`.
- The API list returns every exercise in a single `data` array; the detail returns a single resource; missing records return `404`.

## Acceptance Criteria

- The `exercises` table and `Exercise` model exist with the required fields and casts.
- All supported category and tracking-option values are representable and validatable; labels render in a humanized form.
- Web CRUD works end-to-end for the `admin` role (view/create/edit/delete) and view+edit for `moderator`, with `superuser` unrestricted via the gate bypass and role-less users denied.
- Name uniqueness is enforced with a friendly validation error (and a database backstop).
- API list and detail return the documented shape and status codes, and reject unauthenticated requests.
- Validation rules reject invalid, empty, and duplicated array values.
- Feature tests cover the changed behavior and its key failure modes; Pint and PHPStan pass.

## Dependencies

- Livewire 4.4 (SFC component format; `make_command` defaults apply — SFC with the `⚡` prefix).
- Laravel Sanctum (`auth:sanctum`) for the read-only API.
- Spatie Laravel Permission 8.5 with the `permission_redirect` middleware and the `Gate::before` superuser bypass.
- `App\Enums` backed-string-enum convention (`RoleName`) for exercise vocabulary.
- Existing `ExerciseResource`/`JsonResource`, `FormRequest`, and `EnsureUserHasPermission` patterns.
- The dashboard Blade layout (`components/dashboard/layout.blade.php`) and Tailwind theme tokens.

## Implementation Plan

1. Add the exercise vocabulary enums: `ExerciseType`, `ExerciseCategory`, `ExerciseTrackOption`, each a backed string enum with a `label()` method (`Str::headline`).
2. Create the `exercises` migration: `id`, `name` (unique), `description` (nullable text), `exercise_type` (string, indexed), `categories` (json), `track_options` (json), timestamps.
3. Create the `Exercise` model with `#[Fillable(...)]` and casts (`exercise_type` to enum, `categories`/`track_options` to array).
4. Add `ExerciseFactory` and an `ExerciseSeeder` wired into `DatabaseSeeder`.
5. Create `ExerciseResource` for the API.
6. Create `ExerciseApiController` (`index`, `show`) and register the two read-only routes under `auth:sanctum`; the index returns all exercises at once.
7. Seed `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete` on the `web` guard: `admin` gets all four, `moderator` gets view + update, `superuser` is covered by the existing permission sync.
8. Add `ExerciseController` (page rendering only) and named web routes gated per action with `permission_redirect`.
9. Create the Livewire `Exercises/ExerciseIndex` SFC component (search, type filter, pagination, delete with confirmation, permission-gated actions).
10. Create the Livewire `Exercises/ExerciseForm` SFC component (shared create/edit form with validation including unique name, enum checks, `min:1`, and duplicate-value rejection).
11. Add the thin wrapper pages (`index`, `create`, `edit`), the plain-Blade `show` page, and the dashboard nav link.
12. Add feature tests (API, Livewire index/form, web access control, model) and extend the seeder test.
13. Update documentation (`docs/API.md`, `docs/AUTHORIZATION.md`, `docs/ARCHITECTURE.md`, `docs/CHANGELOG.md`, `README.md`, this record).

## API Changes

Two new authenticated, read-only endpoints under the existing `auth:sanctum` group:

| Method | Path | Purpose | Authentication |
| --- | --- | --- | --- |
| `GET` | `/api/exercises` | Full list of exercises | Bearer token |
| `GET` | `/api/exercises/{exercise}` | Exercise detail | Bearer token |

Proposed list response shape:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Bench Press",
      "description": "Barbell horizontal press.",
      "exercise_type": "strength",
      "categories": ["chest", "triceps"],
      "track_options": ["reps"],
      "created_at": "2026-11-29T10:00:00.000000Z",
      "updated_at": "2026-11-29T10:00:00.000000Z"
    }
  ]
}
```

The detail endpoint returns a single resource object of the same shape as one `data` element. Status codes: `200` for success, `401` unauthenticated, `404` not found. No write endpoints are exposed.

## Database Changes

New `exercises` table (proposed): `id`, `name` (string, unique), `description` (text, nullable), `exercise_type` (string, indexed), `categories` (json), `track_options` (json), `created_at`, `updated_at`. Seeder additions: the four exercise permissions and their role assignments, plus optional sample exercise data.

## Technical Decisions

- **Livewire 4 for the dashboard CRUD:** The user requested Livewire 4. The project has Livewire installed but no components, so the v4 defaults apply: single-file components (SFC) with the `⚡` filename prefix, created via `make:livewire`. Full-page components are embedded in thin Blade wrappers inside the existing `<x-dashboard.layout>` rather than `Route::livewire()` with the default `component_layout` (which points at a non-existent `layouts::app`).
- **Backed enums as the vocabulary source of truth:** `ExerciseType`, `ExerciseCategory`, and `ExerciseTrackOption` mirror the existing `RoleName` enum and drive validation (`Rule::enum`), model casts, and form option rendering, so the supported values live in one place.
- **Granular permissions:** `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete` — matching the granular naming already hinted at in `docs/AUTHORIZATION.md` — so future consumers can grant view-only access distinct from management.
- **Role mapping:** `superuser` gets everything (via the existing `syncPermissions` and gate bypass), `admin` gets full CRUD, `moderator` gets view + edit.
- **Authorization enforced twice:** page routes use `permission_redirect`, and Livewire action methods (`save`, `delete`) call `$this->authorize(...)` so a component cannot be driven past its page's permission and the superuser bypass always applies.
- **Validation lives in the Livewire form component:** Since the API is read-only and create/edit share a single form, rules live in the `exercise-form` component (one definition for create and edit).
- **Unique name with database backstop:** a unique index plus `Rule::unique('exercises', 'name')->ignore(id)` gives a friendly error while guaranteeing integrity.
- **Required, non-empty, non-duplicate arrays:** `required|array|min:1`, per-element `Rule::enum`, and closure validators that reject arrays with duplicate values enforce the multi-select integrity requirements.

## Implementation Summary

- Added `App\Enums\ExerciseType`, `App\Enums\ExerciseCategory`, and `App\Enums\ExerciseTrackOption` as backed string enums with `label()` methods.
- Added the `exercises` migration (`name` unique, indexed `exercise_type`, JSON `categories` and `track_options`) and the `App\Models\Exercise` model with enum/array casts.
- Added `ExerciseFactory` and `ExerciseSeeder` with representative sample data, wired into `DatabaseSeeder`.
- Added `ExerciseResource`; added `ExerciseApiController` with read-only `index` (returns all exercises) and `show` under `auth:sanctum`.
- Updated `RolesAndPermissionsSeeder` to create `exercises.view`, `exercises.create`, `exercises.update`, and `exercises.delete`, granting full CRUD to `admin`, view + update to `moderator`, and syncing all permissions to `superuser`.
- Added `ExerciseController` for page rendering and gated web routes using `permission_redirect`.
- Created Livewire 4 SFC components `resources/views/components/exercises/⚡exercise-index.blade.php` (search, filter, pagination, delete) and `resources/views/components/exercises/⚡exercise-form.blade.php` (shared create/edit form).
- Added thin Blade wrapper pages and a plain-Blade show view under `resources/views/exercises/`.
- Added an "Exercises" nav item to the dashboard layout, gated by `exercises.view`, and included `@livewireStyles`/`@livewireScripts`.
- Added feature/unit tests covering the API, Livewire components, web access control, model casts, and seeder behavior.

## Testing

Verification executed:

- `php artisan test --compact`: **77 tests passing, 356 assertions**.
- `vendor/bin/pint --dirty --format agent`: no formatting issues.
- `vendor/bin/phpstan analyse`: no errors.
- `npm run build`: completed successfully.
- `php artisan db:seed --force`: roles, permissions, and sample exercises seeded idempotently.

Covered behavior:

- `tests/Feature/ExerciseApiTest.php`: full-list shape, ignored pagination params, 401/404/422, and absence of write routes.
- `tests/Feature/Livewire/ExerciseIndexTest.php`: search, type filter, pagination, delete confirmation, action visibility per permission.
- `tests/Feature/Livewire/ExerciseFormTest.php`: create/update, unique-name rejection, invalid/empty/duplicate array rejection, authorization in `save()`.
- `tests/Feature/ExerciseManagementTest.php`: per-route access/denial for `admin`, `moderator`, role-less users, and guests; dashboard nav visibility.
- `tests/Feature/Models/ExerciseTest.php`: casts and factory validity.
- `tests/Feature/Seeders/RolesAndPermissionsSeederTest.php`: new permissions, role grants, and idempotency.

## Known Limitations

- No role-assignment workflow exists; the `admin` and `moderator` exercise permissions only take effect once those roles are assigned to users (the seeded `superuser` is the only account with access out of the box).
- The API is read-only by design; create/update/delete endpoints are deliberately out of scope for now.

## Future Improvements

- Wire exercises into workout routines, exercise sessions, and tracking features as the shared library they are designed to support.
- Add API filtering/search parity with the dashboard index (e.g. `?search=` and `?type=`).
- Add write API endpoints when the product requires programmatic exercise management.
- Consider a Livewire Form Object or shared rules class if validation grows beyond the single form.
