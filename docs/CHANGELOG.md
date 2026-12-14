# Changelog

Notable project changes are recorded here. This document follows the Keep a Changelog style; it does not attempt to list every file change.

## [Unreleased]

### Added

- Added a short mobile-app authentication guide covering the register/login/logout flow, token storage, and the client request pattern.

### Changed

- Reworked the exercise vocabulary: `exercise_type` is now `bodyweight`, `weighted`, or `assisted` (replacing `strength`/`bodyweight`), and `category` is a single `cardio`/`stretching`/`strength` value (replacing the multi-select body-part `categories` array). Existing data was migrated.
- Added a simplified `Muscle` enum (chest, back, traps, shoulders, biceps, triceps, forearms, abs, obliques, lower back, glutes, quads, hamstrings, calves, adductors, abductors) driving a required `primary_muscle` and optional `secondary_muscles` on exercises.
- Added an `Equipment` model with a seeded catalog (dumbbells, barbell, cable machine, exercise bands, etc.) and a many-to-many `equipment_exercise` relationship; exercise resources now include an `equipment` array.
- Removed the custom exercise web UI. Custom exercises are now managed only through the authenticated `/api/custom-exercises` endpoints; the `CustomExerciseController`, `/custom-exercises` web routes, Livewire custom-exercise components, and the "My Exercises" navigation item were removed.

- Split routines into system records (`user_id` is `NULL`) and user-owned custom records. Staff routine screens and public routine API reads now include system records only, and staff routine forms accept system exercises only.
- Added unique UUIDs to routines and switched routine route-model binding and member API identifiers from sequential IDs to UUIDs. Routine resources now include `uuid` and `is_custom` without exposing `user_id`.
- Changed routine name uniqueness from global to per-owner for custom routines; staff validation still enforces unique system routine names.
- Split exercises into system records (`user_id` is `NULL`) and user-owned custom records. Staff exercise screens and public exercise API reads now include system records only.
- Added unique UUIDs to exercises and switched exercise route-model binding and API identifiers from sequential IDs to UUIDs. Exercise resources now include `uuid` and `is_custom`, and no longer expose numeric IDs or `user_id`.
- Changed exercise name uniqueness from global to per-owner for custom exercises; staff validation still enforces unique system exercise names.
- Made the read-only exercise API endpoints `GET /api/exercises` and `GET /api/exercises/{exercise}` public; they no longer require a Sanctum bearer token.

### Added

- Added Custom Routine Management: authenticated API CRUD under `/api/custom-routines`, owner-scoped Livewire index/form/detail pages under `/custom-routines`, drag-and-drop exercise ordering, a dashboard "My Routines" navigation item, per-owner and exercise-ownership validation, and `RoutinePolicy`.
- Added cascading routine ownership and UUID migrations, user/routine relationships, a custom routine factory state, and system/owner routine query scopes.
- Added API, model, policy, Livewire, web access, cross-owner isolation, mass-assignment, validation, escaping, and staff/custom separation tests for custom routines.
- Added Custom Exercise Management: authenticated API CRUD under `/api/custom-exercises`, owner-scoped Livewire index/form/detail pages under `/custom-exercises`, a dashboard "My Exercises" navigation item, per-owner validation, and `ExercisePolicy`.
- Added cascading user ownership and UUID migrations, user/exercise relationships, custom factory state, and system/owner query scopes.
- Added API, model, policy, Livewire, web access, cross-owner isolation, mass-assignment, validation, and escaping tests for custom exercises.
- Added the Routine Management feature: a `Routine` model with a unique name and optional description, an `exercise_routine` many-to-many pivot with cascading foreign keys and a unique composite index, a factory, a seeder, and the `routines.view`, `routines.create`, `routines.update`, and `routines.delete` permissions.
- Added public read-only routine API endpoints: paginated `GET /api/routines` and `GET /api/routines/{routine}` with linked exercises, using `RoutineResource`. Routine create, update, and delete are not available through the API.
- Added a Livewire 4 routine dashboard CRUD with a searchable, paginated index, delete confirmation, and a shared create/edit form with a paginated, searchable exercise picker and removable selections that sync exercises, gated by the routine permissions.
- Added user-specific exercise likes through an `exercise_likes` pivot, `Exercise::likers()` and `User::likedExercises()` relations, and a reusable Livewire like button in the routine exercise picker.
- Added eager-loaded exercise counts to public routine list/detail responses and the staff routine index.
- Added drag-and-drop exercise ordering for routines, persisted in a `position` pivot column and returned in the saved order by the API, detail page, and edit form.
- Added feature tests for the routine API, Livewire index and form, web access control, model relationships, and the permission seeder.
- Added the Exercise Management feature: a reusable exercise catalog with `ExerciseType`, `ExerciseCategory`, and `ExerciseTrackOption` enums; `Exercise` model; migration; factory; seeder; and granular permissions.
- Added a Livewire 4 dashboard CRUD for exercises (index with search/filter/pagination, shared create/edit form, detail view, and delete confirmation) gated by `exercises.view`, `exercises.create`, `exercises.update`, and `exercises.delete`.
- Added read-only API endpoints `GET /api/exercises` (full list) and `GET /api/exercises/{exercise}` (detail) with consistent resource serialization.
- Added feature tests for the exercise API, Livewire components, web access control, model casts, and permission seeder behavior.
- Added initial project documentation covering setup, the current API surface, architecture, development workflow, and feature-documentation guidance.
- Added Sanctum token-based API authentication endpoints for registration, login, logout, and the authenticated user, with token-only Sanctum configuration.
- Added feature tests for API registration, login, logout, validation, and token revocation.
- Added API authentication documentation with request parameters and example responses.
- Added Spatie Laravel Permission role-based access control, superuser gate bypass, and permission middleware aliases.
- Added the `users:create-superuser` Artisan command with argument and interactive prompt support.
- Added tests for role and permission checks and superuser creation behavior.
- Added roles and permissions documentation, including CLI usage examples.
- Added responsive web login and registration pages backed by the existing Sanctum token API, with shared client-side authentication, validation, loading, and error-handling logic.
- Added a home-page logout control that revokes the current token and clears the stored browser session.
- Replaced the web authentication mechanism with Laravel session-based authentication via `WebAuthController`, while preserving the Sanctum token API for mobile/API clients.
- Added rate limiting for web login and registration attempts.
- Added feature tests for session-based web authentication, validation, redirects, and logout.
- Added role-based home routing: a public welcome screen for guests, a personalized home screen for signed-in users, and a permission-gated dashboard at `/dashboard`.
- Added the `dashboard` permission, seeded idempotently and assigned to the `superuser`, `admin`, and `moderator` roles, with the superuser gate bypass preserved.
- Added the `permission_redirect` middleware for gate-checked web routes that redirect unauthorized users instead of returning a 403.
- Added dashboard, welcome, and user-home Blade views with an extensible dashboard layout.
- Added feature tests for home routing, dashboard access control, seeder behavior, and invalid API tokens.
