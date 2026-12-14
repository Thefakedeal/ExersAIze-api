# Exercise Management

## Status

Completed

## Overview

Introduce a reusable, content-managed `Exercise` catalog with typed vocabulary — exercise type (`bodyweight` / `weighted` / `assisted`), a single category (`cardio` / `stretching` / `strength`), primary and secondary muscles, a many-to-many equipment catalog, and trackable metrics — exposed read-only over a public Sanctum API and managed through a Livewire 4 dashboard with granular, permission-gated CRUD.

## Motivation

The application has no exercise-domain feature yet: `app/Models` contains only `User`, and the dashboard is a skeleton. Workout routines, exercise sessions, and tracking features will all need a shared library of exercises to reference. Building that catalog now — as a standalone, reusable entity with strict validation and a consistent API — gives later features a stable foundation without re-deriving exercise vocabulary or management screens.

## Objectives

- Persist exercises with a name, optional description, exercise type, a single category, primary and secondary muscles, attached equipment, and tracking options.
- Enforce the supported vocabularies (type, category, muscles, tracking options) and the equipment catalog as the single source of truth.
- Provide full CRUD for authorized dashboard users through Livewire 4.
- Provide public, read-only API endpoints for mobile/API consumers.
- Keep the exercise model reusable by future workout, session, and tracking features.
- Follow existing conventions (enums, permission middleware, API resources, design tokens) with no new dependencies.

## Requirements

### Functional

- `Exercise` model with `name` (required, unique), `description` (optional), `exercise_type` (`bodyweight` | `weighted` | `assisted`), `category` (single value), `primary_muscle` (required), `secondary_muscles` (JSON array, may be empty), `track_options` (JSON array), and a many-to-many `equipment` relation.
- Supported categories: `cardio`, `stretching`, `strength`.
- Supported muscles: `chest`, `back`, `traps`, `shoulders`, `biceps`, `triceps`, `forearms`, `abs`, `obliques`, `lower_back`, `glutes`, `quads`, `hamstrings`, `calves`, `adductors`, `abductors`.
- Supported tracking options: `reps`, `time`, `distance`.
- `track_options` requires at least one value; `secondary_muscles` and `equipment` may be empty. Duplicate values within each array are rejected.
- Equipment is its own `equipment` table with a seeded catalog (dumbbells, barbell, cable machine, exercise bands, kettlebell, medicine ball, pull-up bar, bench, squat rack, machine) and an `equipment_exercise` pivot.
- Web dashboard: index table with pagination, search by name, filter by exercise type, and view/edit/delete actions; create and edit forms with a category select, muscle selects, equipment checkboxes, validation, and helpful errors; read-only show page; delete confirmation. Custom exercises have no web UI.
- API: `GET /api/exercises` (full list) and `GET /api/exercises/{exercise}` (detail), publicly accessible and read-only (no create/update/delete endpoints).

### Non-functional

- Validation rejects invalid types/categories/muscles/options, unknown equipment IDs, empty `track_options`, duplicate values within arrays, and duplicate names.
- Category and tracking options are stored as strings/arrays via model casts; `primary_muscle` is enum-cast and `secondary_muscles` is an array cast.
- Authorization is granular and enforced on the backend; frontend visibility only mirrors it.
- Reuse existing enums, permission middleware, API resource patterns, and Tailwind theme tokens; no new dependencies or unrelated refactoring.

## Expected Behaviour

- `GET /exercises` renders the index inside the dashboard layout; only users with `exercises.view` reach it.
- The index lists exercises in a table with name, type, category, and tracking options; supports search, type filtering, and pagination.
- Create, edit, and delete actions appear only for users with the corresponding permission (`exercises.create`, `exercises.update`, `exercises.delete`).
- Create and edit share one Livewire form; edit prepopulates the current values, including the selected category, muscles, and equipment.
- Submitting invalid data (duplicate name, invalid type/category/muscle/option/equipment, empty `track_options`, or duplicated array values) re-renders the form with field-level errors.
- Delete asks for confirmation before removing the record.
- `GET /api/exercises` and `GET /api/exercises/{exercise}` are public and return data without a bearer token; the API remains read-only.
- The API list returns every exercise in a single `data` array; the detail returns a single resource; missing records return `404`.

## Acceptance Criteria

- The `exercises` table and `Exercise` model exist with the required fields and casts.
- All supported category and tracking-option values are representable and validatable; labels render in a humanized form.
- Web CRUD works end-to-end for the `admin` role (view/create/edit/delete) and view+edit for `moderator`, with `superuser` unrestricted via the gate bypass and role-less users denied.
- Name uniqueness is enforced with a friendly validation error (and a database backstop).
- API list and detail return the documented shape and status codes to unauthenticated requests.
- Validation rules reject invalid, empty, and duplicated array values.
- Feature tests cover the changed behavior and its key failure modes; Pint and PHPStan pass.

## Dependencies

- Livewire 4.4 (SFC component format; `make_command` defaults apply — SFC with the `⚡` prefix).
- Laravel Sanctum (`auth:sanctum`) for the authentication API endpoints.
- Spatie Laravel Permission 8.5 with the `permission_redirect` middleware and the `Gate::before` superuser bypass.
- `App\Enums` backed-string-enum convention (`RoleName`) for exercise vocabulary.
- Existing `ExerciseResource`/`JsonResource`, `FormRequest`, and `EnsureUserHasPermission` patterns.
- The dashboard Blade layout (`components/dashboard/layout.blade.php`) and Tailwind theme tokens.

## Implementation Plan

1. Add the exercise vocabulary enums: `ExerciseType`, `ExerciseCategory`, `ExerciseTrackOption`, and `Muscle`, each a backed string enum with a `label()` method (`Str::headline`).
2. Create the `exercises` migration: `id`, `name`, `description` (nullable text), `exercise_type` (string, indexed), `category` (string), `track_options` (json), `primary_muscle` (string), `secondary_muscles` (json, nullable), `uuid`, nullable `user_id`, timestamps.
3. Create the `Exercise` model with `#[Fillable(...)]` and casts (`exercise_type`/`category`/`primary_muscle` to enums, `track_options`/`secondary_muscles` to array), plus the `Equipment` model and `equipment_exercise` pivot for the many-to-many relation.
4. Add `ExerciseFactory`, an `EquipmentFactory`, and `ExerciseSeeder`/`EquipmentSeeder` wired into `DatabaseSeeder`.
5. Create `ExerciseResource` and `EquipmentResource` for the API.
6. Create `ExerciseApiController` (`index`, `show`) and register the two read-only routes outside the `auth:sanctum` group so they are public; the index returns all exercises at once.
7. Seed `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete` on the `web` guard: `admin` gets all four, `moderator` gets view + update, `superuser` is covered by the existing permission sync.
8. Add `ExerciseController` (page rendering only) and named web routes gated per action with `permission_redirect`.
9. Create the Livewire `Exercises/ExerciseIndex` SFC component (search, type filter, pagination, delete with confirmation, permission-gated actions).
10. Create the Livewire `Exercises/ExerciseForm` SFC component (shared create/edit form with validation including unique name, category enum check, required primary muscle, optional secondary muscles, equipment IDs, `min:1` on `track_options`, and duplicate-value rejection).
11. Add the thin wrapper pages (`index`, `create`, `edit`), the plain-Blade `show` page, and the dashboard nav link.
12. Add feature tests (API, Livewire index/form, web access control, model) and extend the seeder test.
13. Update documentation (`docs/API.md`, `docs/AUTHORIZATION.md`, `docs/ARCHITECTURE.md`, `docs/CHANGELOG.md`, `README.md`, this record).

## API Changes

Two new public, read-only endpoints:

| Method | Path | Purpose | Authentication |
| --- | --- | --- | --- |
| `GET` | `/api/exercises` | Full list of exercises | None |
| `GET` | `/api/exercises/{exercise}` | Exercise detail | None |

Proposed list response shape:

```json
{
  "data": [
    {
      "uuid": "018f2b5c-6a7f-7b12-9d6f-2f8a4e0c9c11",
      "is_custom": false,
      "name": "Bench Press",
      "description": "Barbell horizontal press.",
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

The detail endpoint returns a single resource object of the same shape as one `data` element. Status codes: `200` for success, `404` not found. No authentication is required and no write endpoints are exposed.

## Database Changes

The `exercises` table: `id`, `name` (string, unique per owner), `description` (text, nullable), `exercise_type` (string, indexed), `category` (string), `track_options` (json), `primary_muscle` (string), `secondary_muscles` (json, nullable), `uuid`, `user_id` (nullable), `created_at`, `updated_at`. Supporting tables: `equipment` (`id`, unique `name`, timestamps) and `equipment_exercise` (`exercise_id`, `equipment_id`, unique composite index, timestamps). Seeder additions: the four exercise permissions and their role assignments, the equipment catalog, and sample exercise data with muscles and equipment.

## Technical Decisions

- **Livewire 4 for the dashboard CRUD:** The user requested Livewire 4. The project has Livewire installed but no components, so the v4 defaults apply: single-file components (SFC) with the `⚡` filename prefix, created via `make:livewire`. Full-page components are embedded in thin Blade wrappers inside the existing `<x-dashboard.layout>` rather than `Route::livewire()` with the default `component_layout` (which points at a non-existent `layouts::app`).
- **Backed enums as the vocabulary source of truth:** `ExerciseType`, `ExerciseCategory`, `ExerciseTrackOption`, and `Muscle` mirror the existing `RoleName` enum and drive validation (`Rule::enum`), model casts, and form option rendering, so the supported values live in one place.
- **Single category, separate muscles:** A category (`cardio`/`stretching`/`strength`) classifies the exercise's training mode, while `primary_muscle` and `secondary_muscles` describe the muscles worked. They are deliberately separate vocabularies instead of overloading one list, and the old body-part `categories` array was migrated to the new `category` column plus muscle fields.
- **Equipment as a related table:** Equipment is modeled as `Equipment` with a many-to-many `equipment_exercise` pivot rather than a JSON column, so the catalog is normalized, seeded, and reusable by future features. Exercise resources include only loaded equipment, and writes sync the pivot.
- **Granular permissions:** `exercises.view`, `exercises.create`, `exercises.update`, `exercises.delete` — matching the granular naming already hinted at in `docs/AUTHORIZATION.md` — so future consumers can grant view-only access distinct from management.
- **Role mapping:** `superuser` gets everything (via the existing `syncPermissions` and gate bypass), `admin` gets full CRUD, `moderator` gets view + edit.
- **Authorization enforced twice:** page routes use `permission_redirect`, and Livewire action methods (`save`, `delete`) call `$this->authorize(...)` so a component cannot be driven past its page's permission and the superuser bypass always applies.
- **Validation lives in the Livewire form component:** Since the API is read-only and create/edit share a single form, rules live in the `exercise-form` component (one definition for create and edit).
- **Unique name with database backstop:** a unique index plus `Rule::unique('exercises', 'name')->ignore(id)` gives a friendly error while guaranteeing integrity.
- **Required, non-empty, non-duplicate arrays:** `required|array|min:1`, per-element `Rule::enum`, and closure validators that reject arrays with duplicate values enforce the multi-select integrity requirements.

## Implementation Summary

- Added `App\Enums\ExerciseType` (`bodyweight`, `weighted`, `assisted`), `App\Enums\ExerciseCategory` (`cardio`, `stretching`, `strength`), `App\Enums\ExerciseTrackOption`, and `App\Enums\Muscle` as backed string enums with `label()` methods.
- Added the `exercises` migration (`name`, indexed `exercise_type`, single `category`, `track_options`, `primary_muscle`, `secondary_muscles`, `uuid`, nullable `user_id`) and the `App\Models\Exercise` model with enum/array casts.
- Added the `Equipment` model, `equipment` table, `equipment_exercise` pivot, `EquipmentSeeder`, and the `Exercise::equipment()` / `syncEquipment()` relation helpers.
- Added `ExerciseFactory` and `ExerciseSeeder` with representative sample data (including muscles and equipment), wired into `DatabaseSeeder`.
- Added `ExerciseResource` and `EquipmentResource`; added `ExerciseApiController` with read-only `index` (returns all system exercises with equipment) and `show` as public routes.
- Updated `RolesAndPermissionsSeeder` to create `exercises.view`, `exercises.create`, `exercises.update`, and `exercises.delete`, granting full CRUD to `admin`, view + update to `moderator`, and syncing all permissions to `superuser`.
- Added `ExerciseController` for page rendering and gated web routes using `permission_redirect`.
- Created Livewire 4 SFC components `resources/views/components/exercises/⚡exercise-index.blade.php` (search, filter, pagination, delete) and `resources/views/components/exercises/⚡exercise-form.blade.php` (shared create/edit form with category select, muscle selects, and equipment checkboxes).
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

- `tests/Feature/ExerciseApiTest.php`: public list/detail access, authenticated access, ignored pagination params, 404/422, and absence of write routes.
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
