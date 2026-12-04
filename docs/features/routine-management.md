# Routine Module — Step-by-Step Implementation Plan

## Status

Completed

## Purpose

This document gives the steps to build the Routine module.

The Routine module lets a user group many exercises.

A routine can contain many exercises. An exercise can belong to many routines.

## Current API behavior

The API provides public, read-only `GET /api/routines` and `GET /api/routines/{routine}` endpoints. Neither endpoint requires authentication or a permission. The API does not support creating, updating, or deleting routines; those actions are available through the permission-protected web interface. `StoreRoutineRequest` and `UpdateRoutineRequest` exist in the source but are not connected to API routes.

Use this plan after the team approves it.

Do not start the work before the team approves it.

## Language of this document

This document uses Simplified Technical English (STE).

Obey these rules:

- Write each step in the imperative.
- Write each sentence in the active voice.
- Use short sentences.
- Put one instruction in each step.

## Scope

Build these items:

- A `Routine` model.
- A many-to-many link between `Routine` and `Exercise`.
- A read-only REST API for routines.
- Livewire pages for routines.
- Tests for the new code.

A routine is global content. A routine has no owner.

Admin and moderator roles manage routines. This matches the Exercise module.

Do not build a like feature. The team removed it from this task.

## Decisions

The team made these decisions:

1. Do not build exercise likes.
2. Routines are global content. A routine has no `user_id` column.
3. Keep the routine API index and detail routes public. Do not expose API write routes.

## Assumptions

The team must confirm these assumptions before the work starts:

1. The routine name is unique.
2. A routine can have zero exercises.
3. An update replaces the full exercise list. The update uses `sync()`.

## Files to make (new)

- `database/migrations/<timestamp>_create_routines_table.php`
- `database/migrations/<timestamp>_create_exercise_routine_table.php`
- `app/Models/Routine.php`
- `database/factories/RoutineFactory.php`
- `database/seeders/RoutineSeeder.php`
- `app/Http/Resources/RoutineResource.php`
- `app/Http/Requests/StoreRoutineRequest.php`
- `app/Http/Requests/UpdateRoutineRequest.php`
- `app/Http/Controllers/RoutineApiController.php`
- `app/Http/Controllers/RoutineController.php`
- `resources/views/components/routines/⚡routine-index.blade.php`
- `resources/views/components/routines/⚡routine-form.blade.php`
- `resources/views/routines/index.blade.php`
- `resources/views/routines/create.blade.php`
- `resources/views/routines/edit.blade.php`
- `resources/views/routines/show.blade.php`
- `tests/Feature/RoutineApiTest.php`
- `tests/Feature/RoutineManagementTest.php`
- `tests/Feature/Livewire/RoutineIndexTest.php`
- `tests/Feature/Livewire/RoutineFormTest.php`
- `tests/Feature/Models/RoutineTest.php`

## Files to change

- `app/Models/Exercise.php`
- `database/seeders/RolesAndPermissionsSeeder.php`
- `database/seeders/DatabaseSeeder.php`
- `routes/api.php`
- `routes/web.php`
- `resources/views/components/dashboard/layout.blade.php`
- `tests/Feature/Seeders/RolesAndPermissionsSeederTest.php`
- `docs/API.md`
- `docs/ARCHITECTURE.md`
- `docs/AUTHORIZATION.md`
- `docs/CHANGELOG.md`

## Steps

### Phase A — Database

#### Step 1. Make the routines table.

1. Run this command:

   ```sh
   php artisan make:migration create_routines_table --no-interaction
   ```

2. Open the new migration file.
3. Add these columns to the `up()` method:
   - `id`
   - `name` (string, unique)
   - `description` (text, nullable)
   - `created_at` and `updated_at`
4. Make the `name` column unique.
5. Do not add a `user_id` column.

#### Step 2. Make the pivot table.

1. Run this command:

   ```sh
   php artisan make:migration create_exercise_routine_table --no-interaction
   ```

2. Open the new migration file.
3. Add these columns to the `up()` method:
   - `routine_id`
   - `exercise_id`
4. Add a foreign key for `routine_id`. Set `cascadeOnDelete`.
5. Add a foreign key for `exercise_id`. Set `cascadeOnDelete`.
6. Add a unique index on `(routine_id, exercise_id)`.
7. Do not add pivot timestamps.

The unique index stops duplicate exercise links in one routine.

### Phase B — Models

#### Step 3. Make the Routine model.

1. Run this command:

   ```sh
   php artisan make:model Routine --no-interaction
   ```

2. Open `app/Models/Routine.php`.
3. Add the `HasFactory` trait.
4. Add the `#[Fillable(['name', 'description'])]` attribute.
5. Add this relation:

   ```php
   public function exercises(): BelongsToMany
   {
       return $this->belongsToMany(Exercise::class);
   }
   ```

6. Add a PHPDoc block. The block must list `id`, `name`, `description`, and the timestamps.

#### Step 4. Change the Exercise model.

1. Open `app/Models/Exercise.php`.
2. Add this relation:

   ```php
   public function routines(): BelongsToMany
   {
       return $this->belongsToMany(Routine::class);
   }
   ```

3. Add the import for `BelongsToMany`.

### Phase C — Factory and seeder

#### Step 5. Make the Routine factory.

1. Run this command:

   ```sh
   php artisan make:factory RoutineFactory --no-interaction
   ```

2. Open `database/factories/RoutineFactory.php`.
3. Set the `name` value to `fake()->unique()->words(3, true)`.
4. Set the `description` value to `fake()->optional()->sentence()`.
5. Do not link exercises in the factory.

#### Step 6. Make the Routine seeder.

1. Make a file named `database/seeders/RoutineSeeder.php`.
2. Add sample routines with `firstOrCreate`.
3. Link sample exercises with the `sync()` method.

#### Step 7. Change the DatabaseSeeder.

1. Open `database/seeders/DatabaseSeeder.php`.
2. Call `RoutineSeeder` after `ExerciseSeeder`.

### Phase D — Permissions

#### Step 8. Change RolesAndPermissionsSeeder.

1. Open `database/seeders/RolesAndPermissionsSeeder.php`.
2. Add these permissions on the `web` guard:
   - `routines.view`
   - `routines.create`
   - `routines.update`
   - `routines.delete`
3. Give all four permissions to the `admin` role.
4. Give `routines.view` and `routines.update` to the `moderator` role.
5. Leave the `superuser` role as it is. It already syncs all permissions.

### Phase E — API

#### Step 9. Make the RoutineResource.

1. Make a file named `app/Http/Resources/RoutineResource.php`.
2. Return these fields:
   - `id`
   - `name`
   - `description`
   - `created_at`
   - `updated_at`
3. Return the `exercises` field only when it is loaded. Use `whenLoaded('exercises')`.

#### Step 10. Make the StoreRoutineRequest.

1. Make a file named `app/Http/Requests/StoreRoutineRequest.php`.
2. Add these rules:
   - `name`: required, string, max 255, unique.
   - `description`: nullable, string.
   - `exercises`: array.
   - `exercises.*`: integer, exists in `exercises.id`.
3. Add a check that stops duplicate exercise IDs in one request.

This request class exists in the source but is not connected to an API route.

#### Step 11. Make the UpdateRoutineRequest.

1. Make a file named `app/Http/Requests/UpdateRoutineRequest.php`.
2. Use the same rules as `StoreRoutineRequest`.
3. Ignore the current routine ID in the unique check for `name`.

This request class exists in the source but is not connected to an API route.

#### Step 12. Make the RoutineApiController.

1. Make a file named `app/Http/Controllers/RoutineApiController.php`.
2. Add these methods:
   - `index()` — paginate routines, order by name, do not load exercises.
   - `show(Routine $routine)` — load exercises, return the resource.
3. Use `RoutineResource` for both responses.

#### Step 13. Add the API routes.

1. Open `routes/api.php`.
2. Add the public read routes:
   - `GET /api/routines`
   - `GET /api/routines/{routine}`

### Phase F — Web

#### Step 14. Make the RoutineController.

1. Make a file named `app/Http/Controllers/RoutineController.php`.
2. Add these methods:
   - `index()` — show the index view.
   - `create()` — show the create view.
   - `show(Routine $routine)` — show the detail view.
   - `edit(Routine $routine)` — show the edit view.

#### Step 15. Add the web routes.

1. Open `routes/web.php`.
2. Add these routes with `auth` and `permission_redirect`:
   - `GET /routines` with `permission_redirect:routines.view`
   - `GET /routines/create` with `permission_redirect:routines.create`
   - `GET /routines/{routine}` with `permission_redirect:routines.view`
   - `GET /routines/{routine}/edit` with `permission_redirect:routines.update`

#### Step 16. Change the dashboard layout.

1. Open `resources/views/components/dashboard/layout.blade.php`.
2. Add a nav item for Routines.
3. Show the nav item only when the user can `routines.view`.

### Phase G — Livewire

#### Step 17. Make the routine index component.

1. Run this command:

   ```sh
   php artisan make:livewire Routines/RoutineIndex --no-interaction
   ```

   The component file is `resources/views/components/routines/⚡routine-index.blade.php`.

2. Add `WithPagination`.
3. Add a `search` property.
4. Paginate the routines. Order by name. Do not load exercises.
5. Add a `delete()` method. Authorize `routines.delete`. Delete the routine.
6. Use `wire:confirm` on the delete button.
7. Show the create, edit, and delete actions only when the user has the permission.

#### Step 18. Make the routine form component.

1. Run this command:

   ```sh
   php artisan make:livewire Routines/RoutineForm --no-interaction
   ```

   The component file is `resources/views/components/routines/⚡routine-form.blade.php`.

2. Add a `?Routine $routine = null` property.
3. Add a `name` and `description` property.
4. Add a `selectedExercises` array property.
5. In `mount()`, load the existing name, description, and selected exercise IDs in edit mode.
6. Add a `rules()` method. Use the same rules as the API request.
7. Add a `save()` method. Authorize create or update. Validate. Sync the exercises.
8. Show a checkbox list of all exercises. Bind the list to `selectedExercises`.

### Phase H — Blade pages

#### Step 19. Make the Blade pages.

1. Make `resources/views/routines/index.blade.php`. It must render `<livewire:routines.routine-index />`.
2. Make `resources/views/routines/create.blade.php`. It must render `<livewire:routines.routine-form />`.
3. Make `resources/views/routines/edit.blade.php`. It must render `<livewire:routines.routine-form :routine="$routine" />`.
4. Make `resources/views/routines/show.blade.php`. It must show the routine details and the linked exercises.
5. Add a link from each exercise in the show page to its exercise detail page.

### Phase I — Tests

#### Step 20. Make the API tests.

1. Make `tests/Feature/RoutineApiTest.php`.
2. Test the index. Check the pagination shape and that exercises are absent.
3. Test the show. Check that exercises are present.
4. Test both read routes without authentication.
5. Test that API create, update, and delete routes are not available.
6. Test a missing routine. Check for a `404` response.

#### Step 21. Make the model tests.

1. Make `tests/Feature/Models/RoutineTest.php`.
2. Test the factory output.
3. Test the `exercises()` and `routines()` relations.
4. Test that `sync()` stops duplicate links.

#### Step 22. Make the Livewire index tests.

1. Make `tests/Feature/Livewire/RoutineIndexTest.php`.
2. Test the listing and pagination.
3. Test the search.
4. Test the delete action.
5. Test action visibility for each permission.

#### Step 23. Make the Livewire form tests.

1. Make `tests/Feature/Livewire/RoutineFormTest.php`.
2. Test create and update.
3. Test exercise selection and `sync()`.
4. Test invalid and duplicate exercise IDs.
5. Test the authorization in `save()`.

#### Step 24. Make the management tests.

1. Make `tests/Feature/RoutineManagementTest.php`.
2. Test page access for admin, moderator, a user with no role, and a guest.
3. Test the nav item visibility.

#### Step 25. Change the seeder tests.

1. Open `tests/Feature/Seeders/RolesAndPermissionsSeederTest.php`.
2. Add checks for the four new permissions.
3. Add checks for the role grants.
4. Add a check that the seeder stays idempotent.

### Phase J — Checks and docs

#### Step 26. Run the checks.

1. Run `php artisan test --compact`.
2. Run `vendor/bin/pint --dirty --format agent`.
3. Run `vendor/bin/phpstan analyse`.
4. Run `npm run build`.

#### Step 27. Update the docs.

1. Update `docs/API.md`. Add the routine endpoints and examples.
2. Update `docs/ARCHITECTURE.md`. Add the routine model and components.
3. Update `docs/AUTHORIZATION.md`. Add the four routine permissions.
4. Update `docs/CHANGELOG.md`. Add the routine feature entry.
5. Update this file. Set the status to `Completed`.

## Verification

After all steps, check these results:

1. The routine API exposes unauthenticated index and detail reads only.
2. Routine CRUD works through the web.
3. A routine can contain many exercises.
4. An exercise can belong to many routines.
5. The routine detail page shows the linked exercises.
6. A user can select and remove exercises on the create and edit pages.
7. The web authorization checks work.
8. The tests pass.
9. The Exercise tests still pass.
10. The docs match the final code.

## Risks

- Duplicate exercise IDs in one request. The validation and the unique index stop this.
- Delete of a routine must remove its pivot rows. The `cascadeOnDelete` rule handles this.
- The index must not load exercises. The show must load exercises. Keep these queries separate.

## Approval gate

Stop here. Wait for the team to approve this plan before you start Phase 2.
