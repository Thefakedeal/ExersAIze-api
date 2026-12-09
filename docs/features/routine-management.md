# Routine Management

## Status

Completed

## Overview

Routine Management provides reusable system routines that group exercises in a saved order. Anyone can browse system routines through a public, read-only API. Staff manage routines through permission-protected Livewire dashboard pages.

User-owned custom routines remain a separate feature. The public API never exposes them.

The routine exercise picker also supports user-specific exercise likes. Liking is independent from selecting an exercise for a routine.

## Motivation

Clients need a stable way to browse staff-managed routines without authenticating. Staff need dashboard CRUD for the same content. The feature also lets users keep track of preferred exercises while building or editing routines.

## Objectives

- Provide public, paginated routine list and detail endpoints.
- Keep system routine writes in the permission-protected web interface.
- Preserve user-owned custom routine isolation.
- Support ordered many-to-many exercise associations.
- Provide searchable, paginated staff management pages.
- Add reusable exercise liking without changing routine selections.
- Avoid unnecessary exercise queries and response payloads.

## Requirements

### Functional

- `GET /api/routines` is public and returns system routines only.
- `GET /api/routines/{uuid}` is public and returns one system routine with its ordered exercises.
- The API requires neither authentication nor a `routines.*` permission.
- The list is ordered by name and paginated at 15 routines per page.
- Public list and detail responses include `exercise_count`.
- List responses omit the full `exercises` payload.
- Unknown UUIDs and custom routine UUIDs return `404 Not Found`.
- System routine create, update, and delete routes are not exposed through the API.
- Staff manage system routines through the existing Livewire dashboard.
- `admin` has full routine CRUD; `moderator` has view and update; `superuser` retains the gate bypass.
- Authenticated users can like and unlike exercises in the routine form.
- Guests cannot like exercises.
- Selecting or removing an exercise does not change its like state.

### Non-functional

- Public API queries use `withCount('exercises')` instead of loading exercises for the list.
- Detail responses eager-load exercises and their count.
- Routine member routes use UUIDs rather than sequential IDs.
- Routine form saves use database transactions.
- Like counts and current-user like state are queried with aggregates rather than per-row queries.
- No new dependencies or service layer are introduced.

## Expected Behaviour

### Public API

- Anyone can request the routine index, with or without a bearer token.
- The index returns Laravel's paginated `data`, `links`, and `meta` envelope.
- Anyone can retrieve a system routine and its ordered exercise resources.
- Empty routines return `exercise_count: 0` and `exercises: []` on detail responses.
- `POST /api/routines`, `PUT/PATCH /api/routines/{uuid}`, and `DELETE /api/routines/{uuid}` return `405 Method Not Allowed` and do not change data.
- Authenticated users without staff permissions receive the same successful public read responses as guests.

### Staff web interface

- Authorized staff can search and paginate system routines.
- The index displays exercise counts without loading every related exercise.
- Create and edit forms preserve exercise order and synchronize changes transactionally.
- The exercise picker shows each exercise's like count and the current user's like state.
- The like button updates only the like relation, its local state, and its displayed count.

## Acceptance Criteria

- Only the two public GET routes exist under `/api/routines`.
- Pagination, ordering, counts, nested detail exercises, and empty routines match the documented contract.
- Public reads exclude custom routines and require no role or permission.
- API write attempts return `405` and leave routines and pivot rows unchanged.
- Staff web CRUD and custom routine behavior remain functional.
- Likes persist per user, cannot be duplicated by the database, and cascade when a user or exercise is deleted.
- Routine selection and exercise liking remain independent.
- Focused and full regression tests pass.

## Dependencies

- Laravel 13 API Resources, route-model binding, pagination, validation, and database transactions.
- Laravel Sanctum for the separate authenticated custom-routine API; public system routine reads do not use it.
- Livewire 4 single-file components for the dashboard and like button.
- Spatie Laravel Permission for staff web permissions.
- Existing `Exercise`, `Routine`, UUID, ownership, and ordering conventions.

## API Changes

| Method | Path | Authentication | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/routines` | None | List system routines, ordered by name, 15 per page |
| `GET` | `/api/routines/{uuid}` | None | Retrieve one system routine with ordered exercises |

There are deliberately no system routine API store, update, or destroy endpoints. Staff use the web interface for those actions. Authenticated custom routine CRUD remains under `/api/custom-routines`.

See [API Reference](../API.md#routines) for response examples.

## Database Changes

- `routines` stores system and custom routines. A `NULL user_id` identifies a system routine, and `uuid` identifies routines in member routes.
- `exercise_routine` links routines and exercises with cascading foreign keys, a unique `(routine_id, exercise_id)` index, and a `position` column for saved ordering.
- `exercise_likes` links users and exercises with cascading foreign keys and a unique `(user_id, exercise_id)` index. It has no timestamps or surrogate ID.
- `Exercise::likers()` and `User::likedExercises()` expose the like relationship.
- `Routine::exercises()` and `Exercise::routines()` expose the exercise association.

## Technical Decisions

- **Public read-only API:** Routine list and detail are available to everyone. Authentication and staff permissions apply only to other API surfaces and the staff web interface.
- **System-only scope:** Public queries use `system()` and detail rejects custom routines with `404`, preventing user content from leaking.
- **Web-only system writes:** No system write controller actions or Form Requests remain in the API. Existing `StoreRoutineRequest` and `UpdateRoutineRequest` continue to serve custom routines.
- **Conditional resource fields:** `RoutineResource` uses `whenCounted('exercises')` and `whenLoaded('exercises')` so list responses stay small while public detail responses contain ordered exercises.
- **Independent likes:** Likes use a separate pivot and Livewire component. The component never reads or writes the parent form's selected exercise IDs.
- **No like permission:** Liking is a personal preference and requires an authenticated user, not a staff permission.

## Implementation Summary

- `RoutineApiController` contains only `index` and `show` actions.
- `routes/api.php` registers only public routine index and detail routes.
- `RoutineResource` conditionally returns `exercise_count` and nested `ExerciseResource` objects.
- The dashboard index eager-loads and displays exercise counts.
- The shared routine form includes exercise metadata, aggregate like state, and a reusable `exercises.exercise-like-button` component.
- Routine form persistence runs in a transaction.
- Tests cover public access, pagination, ordering, response shape, hidden custom routines, unavailable writes, likes, authorization, and selection independence.

## Testing

Verification executed:

- `php artisan test --compact tests/Feature/RoutineApiTest.php tests/Feature/CustomRoutineApiTest.php`: **33 tests passed, 154 assertions**.
- `php artisan test --compact tests/Feature/Livewire/ExerciseLikeTest.php`: **7 tests passed, 20 assertions**.
- `php artisan test --compact`: **243 tests passed, 991 assertions**.
- `vendor/bin/pint --dirty --format agent`: passed.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G`: passed with zero errors.
- `npm run build`: completed successfully.
- `php artisan route:list --path=api/routines`: confirmed only the public index and detail routes.
- `php artisan migrate --force --no-interaction`: applied the `exercise_likes` migration successfully.

## Known Limitations

- System routine writes are intentionally unavailable through the API.
- The public routine index does not expose a configurable `per_page` parameter.
- Exercise likes are available through the Livewire component, not a standalone JSON API.
- Public API responses do not include individual like counts or current-user like state.

## Future Improvements

- Add public routine search or filtering if clients require it.
- Add like counts to API resources if a documented consumer needs them.
